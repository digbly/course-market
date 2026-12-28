<?php

namespace Modules\Lms\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Course extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_CHANGES_REQUESTED = 'changes_requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_ARCHIVED = 'archived';

    public const LEVEL_BEGINNER = 'beginner';

    public const LEVEL_INTERMEDIATE = 'intermediate';

    public const LEVEL_ADVANCED = 'advanced';

    public const LEVEL_ALL = 'all';

    protected $table = 'lms_courses';

    protected $translationForeignKey = 'course_id';

    protected $fillable = [
        'instructor_id', 'category_id', 'status', 'level', 'language',
        'thumbnail_media_id', 'cover_media_id', 'intro_video_url',
        'price', 'compare_at_price', 'sale_price', 'sale_starts_at', 'sale_ends_at',
        'duration_minutes', 'requirements', 'audience', 'objectives',
        'completion_conditions', 'access_duration_days', 'is_featured',
        'rating_avg', 'rating_count', 'enrollment_count',
        'submitted_at', 'approved_at', 'published_at', 'review_notes', 'commission_rate',
    ];

    public array $translatedAttributes = [
        'name', 'slug', 'short_description', 'description', 'meta_title', 'meta_description',
    ];

    protected $casts = [
        'price' => 'integer',
        'compare_at_price' => 'integer',
        'sale_price' => 'integer',
        'sale_starts_at' => 'datetime',
        'sale_ends_at' => 'datetime',
        'duration_minutes' => 'integer',
        'objectives' => 'array',
        'completion_conditions' => 'array',
        'access_duration_days' => 'integer',
        'is_featured' => 'boolean',
        'rating_avg' => 'float',
        'rating_count' => 'integer',
        'enrollment_count' => 'integer',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'published_at' => 'datetime',
        'commission_rate' => 'decimal:2',
    ];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function instructorProfile(): HasOne
    {
        return $this->hasOne(InstructorProfile::class, 'user_id', 'instructor_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'lms_course_tag', 'course_id', 'tag_id');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class, 'course_id')->orderBy('position');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'course_id')->orderBy('position');
    }

    public function coInstructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lms_course_instructors', 'course_id', 'user_id')
            ->withPivot(['role', 'revenue_share']);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'course_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(CourseStatusHistory::class, 'course_id')->latest();
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(CourseRevision::class, 'course_id')->latest();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function translated(?string $locale = null): ?Model
    {
        $locale ??= app('translator')->getLocale();

        return $this->getTranslation($locale, false)
            ?? $this->getTranslation((string) (config('translatable.fallback_locale') ?: config('app.fallback_locale', 'en')), false)
            ?? $this->translations->first();
    }

    public function displayName(): string
    {
        return (string) ($this->translated()?->name ?? '');
    }

    public function displayShortDescription(): ?string
    {
        return $this->translated()?->short_description;
    }

    public function displayDescription(): ?string
    {
        return $this->translated()?->description;
    }

    public function displaySlug(): string
    {
        return (string) ($this->translated()?->slug ?? '');
    }

    public function thumbnailUrl(?string $fallback = null): ?string
    {
        return lms_media_url($this->thumbnail_media_id, $fallback);
    }

    public function coverUrl(?string $fallback = null): ?string
    {
        return lms_media_url($this->cover_media_id, $fallback);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isPublic(): bool
    {
        return $this->isPublished()
            && $this->published_at !== null
            && ! $this->published_at->isFuture();
    }

    public function basePrice(): int
    {
        return max(0, (int) $this->price);
    }

    public function listPrice(): int
    {
        $price = $this->basePrice();
        $compareAt = $this->compare_at_price !== null ? max(0, (int) $this->compare_at_price) : 0;

        return $compareAt > $price ? $compareAt : $price;
    }

    public function effectivePrice(): int
    {
        $base = $this->basePrice();

        if ($base <= 0) {
            return 0;
        }

        $effective = $base;

        if ($this->sale_price !== null) {
            $now = now();
            $starts = $this->sale_starts_at;
            $ends = $this->sale_ends_at;
            $active = ($starts === null || $starts->lte($now))
                && ($ends === null || $ends->gte($now));

            if ($active) {
                $effective = min($effective, max(0, (int) $this->sale_price));
            }
        }

        $promotionDiscount = $this->promotionDiscountFor($base);

        if ($promotionDiscount > 0) {
            $effective = min($effective, max(0, $base - $promotionDiscount));
        }

        return max(0, $effective);
    }

    public function isFree(): bool
    {
        return $this->effectivePrice() === 0;
    }

    public function discountPercent(): int
    {
        $list = $this->listPrice();
        $effective = $this->effectivePrice();

        if ($list <= 0 || $effective >= $list) {
            return 0;
        }

        return (int) round((($list - $effective) / $list) * 100);
    }

    public function isOnSale(): bool
    {
        return $this->discountPercent() > 0;
    }

    /**
     * The best active promotion discount (in base minor units) for this course.
     */
    public function promotionDiscountFor(int $baseAmount): int
    {
        if ($baseAmount <= 0 || ! class_exists(Promotion::class)) {
            return 0;
        }

        try {
            if (! Schema::hasTable('lms_promotions')) {
                return 0;
            }

            $now = now();

            $coursePromotionIds = [];

            if (Schema::hasTable('lms_promotion_courses')) {
                $coursePromotionIds = DB::table('lms_promotion_courses')
                    ->where('course_id', $this->getKey())
                    ->pluck('promotion_id')
                    ->all();
            }

            $categoryPromotionIds = [];

            if ($this->category_id && Schema::hasTable('lms_promotion_categories')) {
                $categoryPromotionIds = DB::table('lms_promotion_categories')
                    ->where('category_id', $this->category_id)
                    ->pluck('promotion_id')
                    ->all();
            }

            $promotions = Promotion::query()
                ->where('is_active', true)
                ->where(function (Builder $query) use ($now): void {
                    $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                })
                ->where(function (Builder $query) use ($now): void {
                    $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                })
                ->where(function (Builder $query) use ($coursePromotionIds, $categoryPromotionIds): void {
                    $query->where('applies_to', 'all');

                    if ($coursePromotionIds !== []) {
                        $query->orWhere(function (Builder $query) use ($coursePromotionIds): void {
                            $query->where('applies_to', 'courses')->whereIn('id', $coursePromotionIds);
                        });
                    }

                    if ($categoryPromotionIds !== []) {
                        $query->orWhere(function (Builder $query) use ($categoryPromotionIds): void {
                            $query->where('applies_to', 'categories')->whereIn('id', $categoryPromotionIds);
                        });
                    }
                })
                ->orderByDesc('priority')
                ->get();

            $discount = 0;

            foreach ($promotions as $promotion) {
                $value = (float) ($promotion->value ?? 0);

                $amount = match ($promotion->type) {
                    'percent' => (int) round($baseAmount * $value / 100),
                    'fixed' => (int) round($value),
                    default => 0,
                };

                $discount = max($discount, $amount);
            }

            return max(0, min($baseAmount, $discount));
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function completionConditions(): array
    {
        $defaults = [
            'complete_lessons' => true,
            'pass_quizzes' => true,
            'submit_assignments' => true,
        ];

        $conditions = is_array($this->completion_conditions) ? $this->completion_conditions : [];

        return array_replace($defaults, $conditions);
    }
}
