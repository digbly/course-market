<?php

namespace App\Support;

use Digbly\Core\Blog\Models\Category;
use Digbly\Core\Blog\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Lms\Models\Category as LmsCategory;
use Modules\Lms\Models\Course;

class SidebarData
{
    /**
     * @return Collection<int, Category>
     */
    public function categories(int $limit = 100): Collection
    {
        return Category::query()
            ->with('translations')
            ->withCount(['posts' => fn (Builder $query) => $query->published()])
            ->orderBy('created_at')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Active course categories with their published course counts.
     *
     * @return Collection<int, LmsCategory>
     */
    public function courseCategories(int $limit = 8): Collection
    {
        return LmsCategory::query()
            ->active()
            ->with('translations')
            ->withCount(['courses as published_courses_count' => fn (Builder $query) => $query->published()])
            ->orderBy('position')
            ->orderBy('created_at')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Published featured courses for the sidebar widget.
     *
     * @return Collection<int, Course>
     */
    public function featuredCourses(int $limit = 4): Collection
    {
        return Course::query()
            ->published()
            ->with(['translations', 'category.translations', 'instructor', 'instructorProfile'])
            ->where(function (Builder $query): void {
                $query->where('is_featured', true)->orWhere('rating_avg', '>', 0);
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('rating_avg')
            ->orderByDesc('enrollment_count')
            ->orderByDesc('published_at')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * @return Collection<int, Post>
     */
    public function recent(int $limit = 5): Collection
    {
        return Post::query()
            ->published()
            ->with('translations')
            ->latest()
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * @return Collection<int, Post>
     */
    public function popular(int $limit = 5): Collection
    {
        return Post::query()
            ->published()
            ->with('translations')
            ->orderByDesc('views')
            ->latest()
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();
    }
}
