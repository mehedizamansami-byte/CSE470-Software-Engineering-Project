<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Services\AuditLogger;
use App\Services\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CONTROLLER layer: coupon & discount codes CRUD, validation, usage and revenue tracking (Feature 20).
 */
class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $this->owner($request);

        $coupons = $owner->coupons()
            ->withCount(['orders as active_orders_count' => fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)])
            ->withSum(['orders as total_revenue' => fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)], 'total')
            ->withSum(['orders as total_discount' => fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)], 'discount_amount')
            ->latest('id')
            ->get();

        return view('coupons.index', [
            'coupons' => $coupons,
            'totalRedemptions' => (int) $coupons->sum('used_count'),
            'totalRevenue' => (int) $coupons->sum('total_revenue'),
            'totalDiscount' => (int) $coupons->sum('total_discount'),
        ]);
    }

    public function create(): View
    {
        return view('coupons.create', ['coupon' => new Coupon(['type' => Coupon::TYPE_PERCENTAGE, 'min_order_value' => 0, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $this->owner($request);
        $data = $this->validated($request, $owner->id);

        $coupon = $owner->coupons()->create($data);
        AuditLogger::log($owner, 'coupon.created', "Created coupon {$coupon->code} ({$coupon->valueLabel()})");

        return redirect()->route('coupons.index')->with('success', "Coupon {$coupon->code} created.");
    }

    public function edit(Request $request, Coupon $coupon): View
    {
        $this->ensureWorkspace($request, $coupon);

        return view('coupons.edit', ['coupon' => $coupon]);
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $this->ensureWorkspace($request, $coupon);
        $coupon->update($this->validated($request, $this->owner($request)->id, $coupon));

        AuditLogger::log($this->owner($request), 'coupon.updated', "Updated coupon {$coupon->code}");

        return redirect()->route('coupons.index')->with('success', "Coupon {$coupon->code} updated.");
    }

    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        $this->ensureWorkspace($request, $coupon);
        $code = $coupon->code;
        $coupon->delete();

        AuditLogger::log($this->owner($request), 'coupon.deleted', "Deleted coupon {$code}");

        return redirect()->route('coupons.index')->with('success', "Coupon {$code} deleted.");
    }

    /** Live JSON validation when applying a code on the order creation form. */
    public function validateCode(Request $request, CouponService $coupons): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'subtotal' => ['required', 'integer', 'min:0'],
        ]);

        $result = $coupons->validateForOrder($this->owner($request), $data['code'], (int) $data['subtotal']);

        if (! $result['valid']) {
            return response()->json(['valid' => false, 'message' => $result['error']], 422);
        }

        return response()->json([
            'valid' => true,
            'code' => $result['coupon']->code,
            'label' => $result['coupon']->valueLabel(),
            'discount' => $result['discount'],
        ]);
    }

    private function validated(Request $request, int $sellerId, ?Coupon $existing = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $type = (string) $request->input('type', Coupon::TYPE_PERCENTAGE);
        $maxVal = $type === Coupon::TYPE_PERCENTAGE ? 100 : 1000000;

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')
                    ->where('seller_id', $sellerId)
                    ->ignore($existing?->id),
            ],
            'type' => ['required', Rule::in([Coupon::TYPE_PERCENTAGE, Coupon::TYPE_FIXED])],
            'value' => ['required', 'integer', 'min:1', "max:{$maxVal}"],
            'min_order_value' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.regex' => 'Coupon codes may only contain letters, numbers, dashes and underscores.',
        ]);

        return [
            'code' => $data['code'],
            'type' => $data['type'],
            'value' => (int) $data['value'],
            'min_order_value' => (int) ($data['min_order_value'] ?? 0),
            'usage_limit' => filled($data['usage_limit'] ?? null) ? (int) $data['usage_limit'] : null,
            'expires_at' => filled($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at']) : null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ];
    }
}
