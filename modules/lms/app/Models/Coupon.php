<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasUuids;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    public const APPLIES_TO_ALL = 'all';

    public const APPLIES_TO_COURSES = 'courses';

    public const APPLIES_TO_CATEGORIES = 'categories';

    public const APPLIES_TO_INSTRUCTOR = 'instructor';

    public const BEARER_PLATFORM = 'platform';

    public const BEARER_INSTRUCTOR = 'instructor';

    protected $table = 'lms_coupons';

    protected $fillable = [
        'code', 'type', 'value', 'min_subtotal', 'max_discount', 'usage_limit',
        'per_user_limit', 'used_count', 'starts_at', 'expires_at', 'is_active',
        'applies_to', 'instructor_id', 'discount_bearer', 'first_order_only', 'created_by',
    ];

    protected $casts = [
        'value' => 'integer',
        'min_subtotal' => 'integer',
        'max_discount' => 'integer',
        'usage_limit' => 'integer',
        'per_user_limit' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'first_order_only' => 'boolean',
    ];

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'lms_coupon_courses', 'coupon_id', 'course_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'lms_coupon_categories', 'coupon_id', 'category_id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class, 'coupon_id');
    }

    public function isActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Discount for a base-currency minor-unit subtotal.
     */
    public function discountFor(int $baseAmount): int
    {
        if ($baseAmount <= 0) {
            return 0;
        }

        if ($this->min_subtotal !== null && $this->min_subtotal > 0 && $baseAmount < $this->min_subtotal) {
            return 0;
        }

        $value = max(0, (int) $this->value);
        $discount = $this->type === self::TYPE_PERCENT
            ? (int) round($baseAmount * $value / 100)
            : min($value, $baseAmount);

        if ($this->max_discount !== null && $this->max_discount >= 0) {
            $discount = min($discount, (int) $this->max_discount);
        }

        return max(0, $discount);
    }
}
