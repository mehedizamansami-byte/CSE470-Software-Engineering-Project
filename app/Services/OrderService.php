<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * SERVICE layer: creates orders from catalog products, validates coupons and adjusts stock (Features 18 & 20).
 */
class OrderService
{
    public function __construct(private CouponService $coupons) {}

    /**
     * @param  list<array{product_id: int, quantity: int}>  $lineItems
     */
    public function create(
        User $owner,
        User $actor,
        Customer $customer,
        array $lineItems,
        int $deliveryFee = 0,
        ?string $couponCode = null,
        ?string $notes = null,
    ): Order {
        return DB::transaction(function () use ($owner, $actor, $customer, $lineItems, $deliveryFee, $couponCode, $notes) {
            // Combine duplicate product rows so stock is checked against total requested quantity.
            $groupedQty = [];
            foreach ($lineItems as $line) {
                $pid = (int) $line['product_id'];
                $qty = max(1, (int) $line['quantity']);
                $groupedQty[$pid] = ($groupedQty[$pid] ?? 0) + $qty;
            }

            $prepared = [];
            $subtotal = 0;

            foreach ($groupedQty as $pid => $qty) {
                $product = $owner->products()->lockForUpdate()->find($pid);

                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'One of the selected products does not exist in your catalog.']);
                }

                if ($product->stock < $qty) {
                    throw ValidationException::withMessages(['items' => "Not enough stock for {$product->name} (only {$product->stock} left)."]);
                }

                $lineTotal = $product->price * $qty;
                $subtotal += $lineTotal;
                $prepared[] = ['product' => $product, 'quantity' => $qty, 'line_total' => $lineTotal];
            }

            $coupon = null;
            $discount = 0;

            if ($couponCode !== null && trim($couponCode) !== '') {
                $check = $this->coupons->validateForOrder($owner, $couponCode, $subtotal);
                if (! $check['valid']) {
                    throw ValidationException::withMessages(['coupon_code' => $check['error']]);
                }

                // Lock and re-verify usage limit atomically inside transaction.
                $coupon = Coupon::whereKey($check['coupon']->id)->lockForUpdate()->firstOrFail();
                if ($coupon->isExhausted()) {
                    throw ValidationException::withMessages(['coupon_code' => 'This coupon has reached its usage limit.']);
                }

                $discount = $coupon->discountFor($subtotal);
                $coupon->increment('used_count');
            }

            $total = max(0, $subtotal - $discount) + max(0, $deliveryFee);

            $order = $owner->orders()->create([
                'customer_id' => $customer->id,
                'coupon_id' => $coupon?->id,
                'created_by' => $actor->id,
                'order_no' => 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'status' => Order::STATUS_PENDING,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'delivery_fee' => max(0, $deliveryFee),
                'total' => $total,
                'notes' => $notes ?: null,
            ]);

            foreach ($prepared as $entry) {
                /** @var Product $product */
                $product = $entry['product'];
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $entry['quantity'],
                    'line_total' => $entry['line_total'],
                ]);
                $product->decrement('stock', $entry['quantity']);
            }

            return $order->load('customer', 'coupon', 'items', 'seller.shop');
        });
    }

    /** Transition order status and restore/deduct stock when moving to/from cancelled. */
    public function transitionStatus(Order $order, string $newStatus): Order
    {
        if ($order->status === $newStatus) {
            return $order;
        }

        return DB::transaction(function () use ($order, $newStatus) {
            $oldStatus = $order->status;
            $order->load('items.product');

            if ($oldStatus !== Order::STATUS_CANCELLED && $newStatus === Order::STATUS_CANCELLED) {
                foreach ($order->items as $item) {
                    $item->product?->increment('stock', $item->quantity);
                }
            } elseif ($oldStatus === Order::STATUS_CANCELLED && $newStatus !== Order::STATUS_CANCELLED) {
                foreach ($order->items as $item) {
                    if ($item->product && $item->product->stock >= $item->quantity) {
                        $item->product->decrement('stock', $item->quantity);
                    }
                }
            }

            $order->update(['status' => $newStatus]);

            return $order;
        });
    }
}
