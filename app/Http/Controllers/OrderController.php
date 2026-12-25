<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\AuditLogger;
use App\Services\OrderService;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: orders from catalog products, status tracking, PDF invoice and
 * Messenger/WhatsApp confirmation template (Feature 18).
 */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $this->owner($request);
        $status = array_key_exists((string) $request->query('status'), Order::STATUSES) ? $request->query('status') : null;
        $search = trim((string) $request->query('q', ''));

        $orders = $owner->orders()->with('customer', 'coupon')
            ->withCount('items')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('order_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            }))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $counts = ['all' => $owner->orders()->count()];
        foreach (array_keys(Order::STATUSES) as $s) {
            $counts[$s] = $owner->orders()->where('status', $s)->count();
        }

        return view('orders.index', [
            'orders' => $orders,
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
            'revenue' => (int) $owner->orders()->where('status', '!=', Order::STATUS_CANCELLED)->sum('total'),
        ]);
    }

    public function create(Request $request): View
    {
        $owner = $this->owner($request);

        return view('orders.create', [
            'products' => $owner->products()->where('is_active', true)->orderBy('name')->get(),
            'customers' => $owner->customers()->orderBy('name')->get(),
            'coupons' => $owner->coupons()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        $owner = $this->owner($request);

        $data = $request->validate([
            'customer_id' => ['nullable', 'integer'],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:120'],
            'customer_phone' => ['required_without:customer_id', 'nullable', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'customer_address' => ['nullable', 'string', 'max:400'],
            'customer_city' => ['nullable', 'string', 'max:80'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'delivery_fee' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:600'],
        ]);

        if (! empty($data['customer_id'])) {
            $customer = $owner->customers()->findOrFail((int) $data['customer_id']);
        } else {
            $customer = $owner->customers()->create([
                'name' => $data['customer_name'],
                'phone' => $data['customer_phone'],
                'email' => ($data['customer_email'] ?? null) ?: null,
                'address' => ($data['customer_address'] ?? null) ?: null,
                'city' => ($data['customer_city'] ?? null) ?: null,
            ]);
        }

        $order = $orders->create(
            owner: $owner,
            actor: $request->user(),
            customer: $customer,
            lineItems: $data['items'],
            deliveryFee: (int) ($data['delivery_fee'] ?? 0),
            couponCode: ($data['coupon_code'] ?? null) ?: null,
            notes: ($data['notes'] ?? null) ?: null,
        );

        AuditLogger::log($owner, 'order.created', "Created order {$order->order_no} for {$customer->name} (৳{$order->total})");

        return redirect()->route('orders.show', $order)->with('success', "Order {$order->order_no} created.");
    }

    public function show(Request $request, Order $order): View
    {
        $this->ensureWorkspace($request, $order);
        $order->load('customer', 'coupon', 'items', 'seller.shop', 'creator');

        $confirmMsg = $order->confirmationMessage();
        $waNumber = $order->customer->whatsappNumber();
        $waUrl = $waNumber !== '' ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode($confirmMsg) : null;

        return view('orders.show', [
            'order' => $order,
            'confirmMsg' => $confirmMsg,
            'waUrl' => $waUrl,
        ]);
    }

    public function updateStatus(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $this->ensureWorkspace($request, $order);

        $status = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
        ])['status'];

        $orders->transitionStatus($order, $status);
        AuditLogger::log($this->owner($request), 'order.status', "Updated order {$order->order_no} status to {$order->statusLabel()}");

        return back()->with('success', "Order status updated to {$order->statusLabel()}.");
    }

    public function invoice(Request $request, Order $order): View
    {
        $this->ensureWorkspace($request, $order);

        return view('orders.invoice', [
            'order' => $order->load('customer', 'coupon', 'items', 'seller.shop'),
        ]);
    }

    public function invoicePdf(Request $request, Order $order, PdfService $pdf): Response
    {
        $this->ensureWorkspace($request, $order);

        return $pdf->download('pdf.order-invoice', [
            'order' => $order->load('customer', 'coupon', 'items', 'seller.shop'),
        ], "order-invoice-{$order->order_no}.pdf");
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        $this->ensureWorkspace($request, $order);
        $no = $order->order_no;
        $order->delete();

        AuditLogger::log($this->owner($request), 'order.deleted', "Deleted order {$no}");

        return redirect()->route('orders.index')->with('success', "Order {$no} deleted.");
    }
}
