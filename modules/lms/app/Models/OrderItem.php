<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasUuids;

    public const TYPE_COURSE = 'course';

    public const TYPE_BUNDLE = 'bundle';

    public const TYPE_SUBSCRIPTION_PLAN = 'subscription_plan';

    public const TYPES = [
        self::TYPE_COURSE,
        self::TYPE_BUNDLE,
        self::TYPE_SUBSCRIPTION_PLAN,
    ];

    protected $table = 'lms_order_items';

    protected $fillable = [
        'order_id', 'item_type', 'item_id', 'name',
        'price', 'base_price', 'discount_amount', 'total',
        'instructor_id', 'commission_rate', 'commission_fixed',
        'commission_amount', 'instructor_earnings', 'platform_earnings',
        'commission_policy',
    ];

    protected $casts = [
        'price' => 'integer',
        'base_price' => 'integer',
        'discount_amount' => 'integer',
        'total' => 'integer',
        'commission_rate' => 'decimal:2',
        'commission_fixed' => 'integer',
        'commission_amount' => 'integer',
        'instructor_earnings' => 'integer',
        'platform_earnings' => 'integer',
        'commission_policy' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'instructor_id');
    }

    /**
     * Resolve the purchased model (course, bundle or subscription plan).
     */
    public function itemModel(): ?Model
    {
        $class = match ($this->item_type) {
            self::TYPE_COURSE => Course::class,
            self::TYPE_BUNDLE => Bundle::class,
            self::TYPE_SUBSCRIPTION_PLAN => SubscriptionPlan::class,
            default => null,
        };

        if ($class === null || ! class_exists($class)) {
            return null;
        }

        return $class::query()->find($this->item_id);
    }

    public function netBase(): int
    {
        return (int) $this->base_price - (int) $this->discount_amount;
    }
}
