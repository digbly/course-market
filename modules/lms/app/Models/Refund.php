<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Refund extends Model
{
    use HasUuids;

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_FAILED = 'failed';

    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_PROCESSING,
        self::STATUS_COMPLETED,
        self::STATUS_REJECTED,
        self::STATUS_FAILED,
    ];

    protected $table = 'lms_refunds';

    protected $fillable = [
        'order_id', 'user_id', 'amount', 'base_amount', 'currency', 'reason', 'status',
        'gateway_refund_id', 'notes', 'reviewed_by', 'processed_by',
        'requested_at', 'reviewed_at', 'processed_at', 'completed_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'base_amount' => 'integer',
        'requested_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'processed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RefundItem::class, 'refund_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(RefundHistory::class, 'refund_id')->orderBy('created_at')->orderBy('id');
    }

    public function isPending(): bool
    {
        return in_array($this->status, [
            self::STATUS_REQUESTED,
            self::STATUS_UNDER_REVIEW,
            self::STATUS_APPROVED,
            self::STATUS_PROCESSING,
        ], true);
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Human-readable reference used in notifications and admin headings.
     */
    public function reference(): string
    {
        return 'RF-'.strtoupper(substr((string) $this->getKey(), 0, 8));
    }
}
