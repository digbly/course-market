<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_FAILED = 'failed';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROCESSING,
        self::STATUS_PAID,
        self::STATUS_CANCELLED,
        self::STATUS_PARTIALLY_REFUNDED,
        self::STATUS_REFUNDED,
        self::STATUS_FAILED,
    ];

    protected $table = 'lms_orders';

    protected $fillable = [
        'number', 'user_id', 'email', 'status', 'currency', 'exchange_rate',
        'subtotal', 'discount_total', 'total',
        'base_subtotal', 'base_discount_total', 'base_total',
        'coupon_id', 'coupon_code', 'payment_method_id', 'billing', 'notes',
        'affiliate_id', 'affiliate_code', 'paid_at', 'cancelled_at',
    ];

    protected $casts = [
        'exchange_rate' => 'decimal:8',
        'subtotal' => 'integer',
        'discount_total' => 'integer',
        'total' => 'integer',
        'base_subtotal' => 'integer',
        'base_discount_total' => 'integer',
        'base_total' => 'integer',
        'billing' => 'array',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isRefundable(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_PARTIALLY_REFUNDED], true);
    }

    /**
     * Net base-currency amount retained after completed refunds.
     */
    public function paidTotalBase(): int
    {
        if (! in_array($this->status, [self::STATUS_PAID, self::STATUS_PARTIALLY_REFUNDED, self::STATUS_REFUNDED], true)) {
            return 0;
        }

        $refunded = (int) $this->refunds()
            ->where('status', Refund::STATUS_COMPLETED)
            ->sum('base_amount');

        return max(0, (int) $this->base_total - $refunded);
    }

    /**
     * URL-safe representation of the order number.
     */
    public function urlNumber(): string
    {
        return rawurlencode((string) $this->number);
    }
}
