<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL layer: saved hashtag and SEO template (Feature 11).
 */
class HashtagTemplate extends Model
{
    protected $fillable = [
        'created_by', 'name', 'category', 'language',
        'hashtags', 'seo_title', 'seo_description', 'seo_keywords',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
