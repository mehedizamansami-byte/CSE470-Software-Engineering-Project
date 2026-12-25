<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MODEL layer: Frequently Asked Question entry managed by admins (Feature 16).
 */
class Faq extends Model
{
    public const CATEGORIES = ['General', 'AI & Credits', 'Billing & Payments', 'Orders & Catalog', 'Marketplace', 'Account & Security'];

    protected $fillable = ['question', 'answer', 'category', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
