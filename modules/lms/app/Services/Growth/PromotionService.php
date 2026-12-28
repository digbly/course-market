<?php

namespace Modules\Lms\Services\Growth;

use Illuminate\Support\Collection;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Promotion;

/**
 * Promotion landing pages and promoted course resolution.
 */
class PromotionService
{
    public function findActiveBySlug(string $slug): ?Promotion
    {
        $promotion = Promotion::query()
            ->where('slug', $slug)
            ->with(['courses', 'categories'])
            ->first();

        if ($promotion === null || ! $promotion->isActive()) {
            return null;
        }

        return $promotion;
    }

    /**
     * Published courses covered by the promotion.
     *
     * @return Collection<int, Course>
     */
    public function coursesFor(Promotion $promotion): Collection
    {
        $query = Course::query()
            ->published()
            ->with(['translations', 'category.translations', 'instructor']);

        if ($promotion->applies_to === Promotion::APPLIES_TO_COURSES) {
            $ids = $promotion->courses()->pluck('lms_courses.id')->all();

            if ($ids === []) {
                return collect();
            }

            $query->whereIn('id', $ids);
        } elseif ($promotion->applies_to === Promotion::APPLIES_TO_CATEGORIES) {
            $ids = $promotion->categories()->pluck('lms_categories.id')->all();

            if ($ids === []) {
                return collect();
            }

            $query->whereIn('category_id', $ids);
        }

        return $query
            ->orderByDesc('is_featured')
            ->orderByDesc('enrollment_count')
            ->get();
    }

    public function registerView(Promotion $promotion): void
    {
        $promotion->increment('views_count');
        $promotion->refresh();
    }

    public function registerConversion(Promotion $promotion): void
    {
        $promotion->increment('conversions_count');
        $promotion->refresh();
    }
}
