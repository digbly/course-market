<?php

namespace App\Support\Lms;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Course;
use Modules\Lms\Support\Money;
use Throwable;

/**
 * Filtering, sorting and pagination for the public course catalogue.
 */
class CatalogQuery
{
    /** @var list<string> */
    public const LEVELS = ['beginner', 'intermediate', 'advanced', 'all'];

    /** @var list<string> */
    public const SORTS = ['relevance', 'newest', 'popular', 'price_asc', 'price_desc', 'rating'];

    /** @var list<string> */
    public const DURATIONS = ['short', 'medium', 'long', 'extended'];

    /**
     * @param  list<string>|null  $forcedCategoryIds
     * @return Builder<Course>
     */
    public function query(Request $request, ?array $forcedCategoryIds = null): Builder
    {
        $query = Course::query()
            ->published()
            ->with(['translations', 'category.translations', 'instructor', 'instructorProfile']);

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->whereHas('translations', function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categoryIds = $forcedCategoryIds;

        if ($categoryIds === null) {
            $category = trim((string) $request->query('category', ''));

            if ($category !== '') {
                $categoryIds = $this->categoryIds($category);
            }
        }

        if ($categoryIds !== null) {
            $query->whereIn('category_id', $categoryIds === [] ? ['__none__'] : $categoryIds);
        }

        $level = trim((string) $request->query('level', ''));

        if ($level !== '' && in_array($level, self::LEVELS, true)) {
            $query->where('level', $level);
        }

        $language = trim((string) $request->query('language', ''));

        if ($language !== '' && strlen($language) <= 5) {
            $query->where('language', $language);
        }

        $price = trim((string) $request->query('price', ''));

        if ($price === 'free') {
            $query->where('price', 0);
        } elseif ($price === 'paid') {
            $query->where('price', '>', 0);
        }

        $min = $this->minorAmount($request->query('min_price'));

        if ($min !== null && $min > 0) {
            $query->where('price', '>=', $min);
        }

        $max = $this->minorAmount($request->query('max_price'));

        if ($max !== null && $max > 0) {
            $query->where('price', '<=', $max);
        }

        $duration = trim((string) $request->query('duration', ''));

        $duration = match ($duration) {
            'under_1h' => 'short',
            '1_3h' => 'medium',
            '3_6h' => 'long',
            'over_6h' => 'extended',
            default => $duration,
        };

        if (in_array($duration, self::DURATIONS, true)) {
            match ($duration) {
                'short' => $query->where('duration_minutes', '>', 0)->where('duration_minutes', '<=', 60),
                'medium' => $query->where('duration_minutes', '>', 60)->where('duration_minutes', '<=', 180),
                'long' => $query->where('duration_minutes', '>', 180)->where('duration_minutes', '<=', 360),
                'extended' => $query->where('duration_minutes', '>', 360),
            };
        }

        $rating = $request->query('rating', $request->query('min_rating'));

        if (is_numeric($rating) && (float) $rating > 0) {
            $query->where('rating_avg', '>=', min(5, (float) $rating));
        }

        $this->applySort($query, (string) $request->query('sort', ''), $search !== '');

        return $query;
    }

    /**
     * @param  list<string>|null  $forcedCategoryIds
     */
    public function paginate(Request $request, ?array $forcedCategoryIds = null, int $perPage = 12): LengthAwarePaginator
    {
        return $this->query($request, $forcedCategoryIds)
            ->paginate(max(1, $perPage))
            ->withQueryString();
    }

    /**
     * Resolve a category slug or id into the category and all descendants.
     *
     * @return list<string>
     */
    public function categoryIds(Category|string $category): array
    {
        if (is_string($category)) {
            $value = trim($category);

            if ($value === '') {
                return [];
            }

            $category = Category::query()
                ->with('translations')
                ->where(function (Builder $query) use ($value): void {
                    $query->whereKey($value)
                        ->orWhereHas('translations', fn (Builder $builder) => $builder->where('slug', $value));
                })
                ->first();
        }

        if (! $category instanceof Category) {
            return [];
        }

        $ids = [(string) $category->getKey()];
        $pending = $ids;

        while ($pending !== []) {
            $children = Category::query()
                ->whereIn('parent_id', $pending)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();

            $pending = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $pending);
        }

        return array_values(array_unique($ids));
    }

    /**
     * Filter values used to populate the catalogue forms.
     *
     * @return array{categories: Collection<int, Category>, levels: list<string>, languages: list<string>}
     */
    public function filterOptions(): array
    {
        $categories = Category::query()
            ->active()
            ->with('translations')
            ->withCount(['courses as published_courses_count' => fn (Builder $builder) => $builder->published()])
            ->orderBy('position')
            ->orderBy('created_at')
            ->get();

        $languages = Course::query()
            ->published()
            ->whereNotNull('language')
            ->where('language', '!=', '')
            ->distinct()
            ->pluck('language')
            ->map(fn ($code) => strtolower((string) $code))
            ->merge(['en', 'vi'])
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'categories' => $categories,
            'levels' => self::LEVELS,
            'languages' => $languages,
        ];
    }

    /**
     * @param  Builder<Course>  $query
     */
    protected function applySort(Builder $query, string $sort, bool $hasSearch): void
    {
        $sort = match ($sort) {
            'top_rated' => 'rating',
            'best_selling', 'bestselling' => 'popular',
            default => $sort,
        };

        if (! in_array($sort, self::SORTS, true)) {
            $sort = $hasSearch ? 'relevance' : 'newest';
        }

        match ($sort) {
            'price_asc' => $query->orderBy('price')->orderByDesc('published_at'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('published_at'),
            'popular' => $query->orderByDesc('enrollment_count')->orderByDesc('rating_avg')->orderByDesc('published_at'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count')->orderByDesc('published_at'),
            'relevance' => $query->orderByDesc('rating_avg')->orderByDesc('enrollment_count')->orderByDesc('published_at'),
            default => $query->orderByDesc('published_at')->orderByDesc('created_at'),
        };
    }

    protected function minorAmount(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_scalar($value)) {
            return null;
        }

        try {
            return Money::toMinor((string) $value);
        } catch (Throwable) {
            return null;
        }
    }
}
