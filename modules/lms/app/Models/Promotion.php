<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Promotion extends Model
{
    use HasUuids;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    public const APPLIES_TO_ALL = 'all';

    public const APPLIES_TO_COURSES = 'courses';

    public const APPLIES_TO_CATEGORIES = 'categories';

    protected $table = 'lms_promotions';

    protected $fillable = [
        'name', 'slug', 'description', 'type', 'value', 'starts_at', 'ends_at',
        'is_active', 'banner_media_id', 'content', 'applies_to', 'priority',
        'views_count', 'conversions_count',
    ];

    protected $casts = [
        'value' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
        'priority' => 'integer',
        'views_count' => 'integer',
        'conversions_count' => 'integer',
    ];

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'lms_promotion_courses', 'promotion_id', 'course_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'lms_promotion_categories', 'promotion_id', 'category_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function isActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->isPast()) {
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

        $value = max(0, (int) $this->value);
        $discount = $this->type === self::TYPE_PERCENT
            ? (int) round($baseAmount * $value / 100)
            : min($value, $baseAmount);

        return max(0, $discount);
    }
}
