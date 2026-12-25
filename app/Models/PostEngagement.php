<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL layer: historical post engagement snapshot by day and hour (Feature 22).
 */
class PostEngagement extends Model
{
    public const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    public const FULL_DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    protected $fillable = [
        'post_id', 'platform', 'day_of_week', 'hour',
        'likes', 'comments', 'shares', 'reach', 'engagement_score', 'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'hour' => 'integer',
            'likes' => 'integer',
            'comments' => 'integer',
            'shares' => 'integer',
            'reach' => 'integer',
            'engagement_score' => 'integer',
            'recorded_at' => 'datetime',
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

    public static function scoreFromMetrics(int $likes, int $comments, int $shares): int
    {
        return $likes + ($comments * 3) + ($shares * 5);
    }
}
