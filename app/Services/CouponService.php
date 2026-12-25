<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\User;

/**
 * SERVICE layer: validates and applies coupon discount codes to orders (Feature 20).
 */
class CouponService
{
    /**
     * Validate a coupon code against an order subtotal.
     *
     * @return array{valid: bool, error: ?string, coupon: ?Coupon, discount: int}
     */
    public function validateForOrder(User $owner, string $rawCode, int $subtotal): array
    {
        $code = strtoupper(trim($rawCode));

        if ($code === '') {
            return ['valid' => false, 'error' => 'Enter a coupon code.', 'coupon' => null, 'discount' => 0];
        }

        $coupon = $owner->coupons()->where('code', $code)->first();

        if (! $coupon) {
            return ['valid' => false, 'error' => 'Coupon code not found.', 'coupon' => null, 'discount' => 0];
        }

        if (! $coupon->is_active) {
            return ['valid' => false, 'error' => 'This coupon is currently inactive.', 'coupon' => $coupon, 'discount' => 0];
        }

        if ($coupon->isExpired()) {
            return ['valid' => false, 'error' => 'This coupon has expired.', 'coupon' => $coupon, 'discount' => 0];
        }

        if ($coupon->isExhausted()) {
            return ['valid' => false, 'error' => 'This coupon has reached its usage limit.', 'coupon' => $coupon, 'discount' => 0];
        }

        if ($subtotal < $coupon->min_order_value) {
            return [
                'valid' => false,
                'error' => 'Minimum order value for this coupon is BDT '.number_format($coupon->min_order_value).'.',
                'coupon' => $coupon,
                'discount' => 0,
            ];
        }

        return [
            'valid' => true,
            'error' => null,
            'coupon' => $coupon,
            'discount' => $coupon->discountFor($subtotal),
        ];
    }
}
