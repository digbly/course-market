<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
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

    protected $table = 'lms_cart_items';

    protected $fillable = ['cart_id', 'item_type', 'item_id'];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class, 'cart_id');
    }

    /**
     * Resolve the purchasable model (course, bundle or subscription plan)
     * referenced by the cart item.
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
}
