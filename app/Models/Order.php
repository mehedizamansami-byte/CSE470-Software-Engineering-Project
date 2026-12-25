<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MODEL layer: a customer order created from catalog products (Feature 18).
 */
class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_PACKED = 'packed';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_CONFIRMED => 'Confirmed',
        self::STATUS_PACKED => 'Packed',
        self::STATUS_SHIPPED => 'Shipped',
        self::STATUS_DELIVERED => 'Delivered',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    protected $fillable = [
        'customer_id', 'coupon_id', 'created_by', 'order_no', 'status',
        'subtotal', 'discount_amount', 'delivery_fee', 'total', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'delivery_fee' => 'integer',
            'total' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_DELIVERED => 'green',
            self::STATUS_CONFIRMED, self::STATUS_PACKED, self::STATUS_SHIPPED => 'blue',
            self::STATUS_CANCELLED => 'red',
            default => 'amber',
        };
    }

    /** Ready-to-send confirmation message for Messenger or WhatsApp (Feature 18). */
    public function confirmationMessage(): string
    {
        $shopName = $this->seller?->shop?->name ?? $this->seller?->name ?? 'BrandBondhu Shop';
        $lines = [
            "Assalamu Alaikum {$this->customer->name}!",
            "Thank you for ordering from {$shopName}.",
            "Order #{$this->order_no} — Status: {$this->statusLabel()}",
            '',
            'Items:',
        ];

        foreach ($this->items as $item) {
            $lines[] = "- {$item->product_name} × {$item->quantity} = BDT ".number_format($item->line_total);
        }

        $lines[] = '';
        if ($this->discount_amount > 0) {
            $code = $this->coupon ? " ({$this->coupon->code})" : '';
            $lines[] = "Discount{$code}: -BDT ".number_format($this->discount_amount);
        }
        if ($this->delivery_fee > 0) {
            $lines[] = 'Delivery fee: BDT '.number_format($this->delivery_fee);
        }
        $lines[] = 'Total Payable: BDT '.number_format($this->total);
        if ($this->customer->address) {
            $lines[] = "Delivery Address: {$this->customer->address}".($this->customer->city ? ", {$this->customer->city}" : '');
        }
        $lines[] = '';
        $lines[] = 'Please reply YES to confirm your order. Thank you!';

        return implode("\n", $lines);
    }
}
