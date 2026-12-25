<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL layer: synced social media comment with sentiment score (Feature 15).
 */
class SocialComment extends Model
{
    public const SENTIMENT_POSITIVE = 'positive';

    public const SENTIMENT_NEUTRAL = 'neutral';

    public const SENTIMENT_NEGATIVE = 'negative';

    protected $fillable = ['post_id', 'author_name', 'platform', 'body', 'sentiment', 'confidence', 'commented_at'];

    protected function casts(): array
    {
        return [
            'confidence' => 'integer',
            'commented_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function sentimentColor(): string
    {
        return match ($this->sentiment) {
            self::SENTIMENT_POSITIVE => 'green',
            self::SENTIMENT_NEGATIVE => 'red',
            default => 'amber',
        };
    }
}
