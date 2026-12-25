<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODEL layer: one deliverable submission by a designer on a marketplace job (Feature 14).
 */
class JobDelivery extends Model
{
    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REVISION = 'revision_requested';

    protected $fillable = ['job_id', 'designer_id', 'message', 'file_path', 'revision_note', 'status'];

    public function job(): BelongsTo
    {
        return $this->belongsTo(MarketplaceJob::class, 'job_id');
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'designer_id');
    }

    public function fileUrl(): ?string
    {
        return $this->file_path ? asset('uploads/'.$this->file_path) : null;
    }
}
