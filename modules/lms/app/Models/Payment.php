<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROCESSING,
        self::STATUS_SUCCEEDED,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
        self::STATUS_PARTIALLY_REFUNDED,
    ];

    protected $table = 'lms_payments';

    protected $fillable = [
        'order_id', 'subscription_id', 'user_id', 'payment_method_id',
        'gateway', 'reference', 'amount', 'currency', 'base_amount', 'exchange_rate',
        'status', 'redirect_url', 'expires_at', 'paid_at', 'failed_at', 'metadata',
    ];

    protected $casts = [
        'amount' => 'integer',
        'base_amount' => 'integer',
        'exchange_rate' => 'decimal:8',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'failed_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isSucceeded(): bool
    {
        return $this->status === self::STATUS_SUCCEEDED;
    }

    public function isPaid(): bool
    {
        return $this->isSucceeded();
    }

    public function markPaid(array $metadata = []): void
    {
        $this->update([
            'status' => self::STATUS_SUCCEEDED,
            'paid_at' => $this->paid_at ?? now(),
            'metadata' => $metadata === []
                ? $this->metadata
                : array_merge($this->metadata ?? [], $metadata),
        ]);
    }

    public function markFailed(?string $error = null): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'failed_at' => now(),
            'metadata' => $error === null
                ? $this->metadata
                : array_merge($this->metadata ?? [], ['error' => $error]),
        ]);
    }

    public function markExpired(): void
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'expires_at' => $this->expires_at ?? now(),
        ]);
    }

    public function markRefunded(?int $amount = null): void
    {
        $alreadyRefunded = (int) ($this->metadata['refunded_amount'] ?? 0);
        $refunded = $alreadyRefunded + max(0, $amount ?? ((int) $this->amount - $alreadyRefunded));

        $this->update([
            'status' => $amount === null || $refunded >= (int) $this->amount
                ? self::STATUS_REFUNDED
                : self::STATUS_PARTIALLY_REFUNDED,
            'metadata' => array_merge($this->metadata ?? [], ['refunded_amount' => $refunded]),
        ]);
    }
}
