<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * MODEL layer: a design job posted by a seller in the designer marketplace (Feature 14).
 */
class MarketplaceJob extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_REVISION = 'revision_requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_DISPUTED = 'disputed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_OPEN => 'Open',
        self::STATUS_IN_PROGRESS => 'In progress',
        self::STATUS_DELIVERED => 'Delivered',
        self::STATUS_REVISION => 'Revision requested',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_DISPUTED => 'Disputed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    public const CATEGORIES = [
        'Logo & Identity',
        'Social Media Banners',
        'Product Packaging',
        'Brand Guidelines',
        'Catalog & Flyer Design',
        'Photo Retouching',
    ];

    protected $fillable = [
        'created_by', 'designer_id', 'title', 'category', 'description',
        'budget', 'deadline', 'reference_path', 'status', 'accepted_at', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'integer',
            'deadline' => 'date',
            'accepted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function designer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'designer_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(JobDelivery::class, 'job_id')->latest('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(JobMessage::class, 'job_id')->oldest('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(DesignerReview::class, 'job_id');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class, 'job_id')->latest('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'green',
            self::STATUS_IN_PROGRESS, self::STATUS_DELIVERED => 'blue',
            self::STATUS_REVISION => 'amber',
            self::STATUS_DISPUTED, self::STATUS_CANCELLED => 'red',
            default => 'gray',
        };
    }

    public function referenceUrl(): ?string
    {
        return $this->reference_path ? asset('uploads/'.$this->reference_path) : null;
    }

    public function belongsToClientWorkspace(User $user): bool
    {
        $owner = $user->workspaceOwner();

        return $owner !== null && (int) $this->seller_id === (int) $owner->id;
    }

    public function isAssignedDesigner(User $user): bool
    {
        return $user->hasRole(User::ROLE_DESIGNER) && (int) $this->designer_id === (int) $user->id;
    }

    public function canAccess(User $user): bool
    {
        if ($user->hasRole(User::ROLE_ADMIN)) {
            return true;
        }
        if ($this->belongsToClientWorkspace($user) || $this->isAssignedDesigner($user)) {
            return true;
        }
        // Designers can browse open unassigned jobs.
        if ($user->hasRole(User::ROLE_DESIGNER) && $this->status === self::STATUS_OPEN && $this->designer_id === null) {
            return true;
        }

        return false;
    }
}
