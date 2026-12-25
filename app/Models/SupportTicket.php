<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MODEL layer: user support ticket with replies, status lifecycle, and satisfaction rating (Feature 16).
 */
class SupportTicket extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_OPEN => 'Open',
        self::STATUS_IN_PROGRESS => 'In progress',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_CLOSED => 'Closed',
    ];

    public const CATEGORIES = [
        'general' => 'General question',
        'billing' => 'Billing & credits',
        'technical' => 'Technical issue',
        'marketplace' => 'Designer marketplace',
        'account' => 'Account & security',
    ];

    public const PRIORITIES = [
        'low' => 'Low',
        'normal' => 'Normal',
        'high' => 'High',
    ];

    protected $fillable = ['user_id', 'subject', 'category', 'priority', 'status', 'rating', 'rating_feedback', 'resolved_at'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class, 'ticket_id')->oldest('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_RESOLVED => 'green',
            self::STATUS_IN_PROGRESS => 'blue',
            self::STATUS_CLOSED => 'gray',
            default => 'amber',
        };
    }
}
