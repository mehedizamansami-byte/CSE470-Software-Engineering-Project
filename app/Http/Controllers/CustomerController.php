<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CONTROLLER layer: customer directory and order history per seller workspace (Feature 18).
 */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $owner = $this->owner($request);
        $search = trim((string) $request->query('q', ''));

        $customers = $owner->customers()
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)], 'total')
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $this->owner($request);
        $customer = $owner->customers()->create($this->validated($request));

        AuditLogger::log($owner, 'customer.created', "Added customer \"{$customer->name}\"");

        return redirect()->route('customers.index')->with('success', "Customer \"{$customer->name}\" added.");
    }

    public function show(Request $request, Customer $customer): View
    {
        $this->ensureWorkspace($request, $customer);

        $orders = $customer->orders()->withCount('items')->latest('id')->get();

        return view('customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'totalSpent' => (int) $orders->where('status', '!=', Order::STATUS_CANCELLED)->sum('total'),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->ensureWorkspace($request, $customer);
        $customer->update($this->validated($request));

        AuditLogger::log($this->owner($request), 'customer.updated', "Updated customer \"{$customer->name}\"");

        return back()->with('success', 'Customer details updated.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $this->ensureWorkspace($request, $customer);

        if ($customer->orders()->exists()) {
            return back()->with('error', 'Cannot delete a customer who already has orders.');
        }

        $name = $customer->name;
        $customer->delete();

        AuditLogger::log($this->owner($request), 'customer.deleted', "Deleted customer \"{$name}\"");

        return redirect()->route('customers.index')->with('success', "Customer \"{$name}\" deleted.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:400'],
            'city' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:600'],
        ]);

        return [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => ($data['email'] ?? null) ?: null,
            'address' => ($data['address'] ?? null) ?: null,
            'city' => ($data['city'] ?? null) ?: null,
            'notes' => ($data['notes'] ?? null) ?: null,
        ];
    }
}
