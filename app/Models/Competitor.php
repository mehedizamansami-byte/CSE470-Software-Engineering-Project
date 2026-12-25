<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL layer: tracked competitor page for benchmarking (Feature 15).
 */
class Competitor extends Model
{
    public const PRICE_TIERS = ['Budget', 'Mid-range', 'Premium', 'Luxury'];

    protected $fillable = [
        'name', 'page_url', 'category', 'followers',
        'avg_engagement_rate', 'posts_per_week', 'price_tier', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'followers' => 'integer',
            'avg_engagement_rate' => 'float',
            'posts_per_week' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}
