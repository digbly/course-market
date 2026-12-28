<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayoutRequest extends Model
{
    use HasUuids;

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PAID = 'paid';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_PROCESSING,
        self::STATUS_PAID,
        self::STATUS_REJECTED,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
    ];

    protected $table = 'lms_payout_requests';

    protected $fillable = [
        'user_id', 'wallet_id', 'amount', 'payout_details', 'status', 'admin_note',
        'requested_at', 'reviewed_at', 'processed_at', 'paid_at',
        'reviewed_by', 'processed_by',
    ];

    protected $casts = [
        'amount' => 'integer',
        'payout_details' => 'array',
        'requested_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'processed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'wallet_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PayoutHistory::class, 'payout_request_id')
            ->orderBy('created_at')
            ->orderBy('id');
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

    /**
     * Human-readable reference used in notifications and admin headings.
     */
    public function reference(): string
    {
        return 'PO-'.strtoupper(substr((string) $this->getKey(), 0, 8));
    }
}
