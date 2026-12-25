<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MODEL layer: a customer belonging to a seller workspace (Feature 18).
 */
class Customer extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'address', 'city', 'notes'];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Normalized WhatsApp number with Bangladesh country code when applicable. */
    public function whatsappNumber(): string
    {
        $digits = preg_replace('/\D/', '', (string) $this->phone);
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '88'.$digits;
        }

        return $digits;
    }
}
