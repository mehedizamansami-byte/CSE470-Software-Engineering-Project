<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL layer: a chat message inside a marketplace job thread (Feature 14).
 */
class JobMessage extends Model
{
    protected $fillable = ['job_id', 'sender_id', 'body', 'attachment_path'];

    public function job(): BelongsTo
    {
        return $this->belongsTo(MarketplaceJob::class, 'job_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function attachmentUrl(): ?string
    {
        return $this->attachment_path ? asset('uploads/'.$this->attachment_path) : null;
    }
}
