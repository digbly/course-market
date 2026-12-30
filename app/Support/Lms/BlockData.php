<?php

namespace App\Support\Lms;

use App\Support\PostPresenter;
use App\Support\ThemeMedia;
use Digbly\Core\Blog\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;

/**
 * Resolves data for the CMS home page blocks and the built-in home fallback.
 */
class BlockData
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function hero(array $data = []): array
    {
        $title = filled($data['title'] ?? null)
            ? (string) $data['title']
            : (string) theme_setting('hero_title', __('frontend.hero_title_default'));
        $description = filled($data['description'] ?? null)
            ? (string) $data['description']
            : (string) theme_setting('hero_subtitle', __('frontend.hero_subtitle_default'));

        $primaryUrl = (string) (theme_setting('hero_cta_url') ?: PublicRoute::url('courses.index', [], 'courses'));
        $secondaryUrl = (string) (theme_setting('hero_secondary_cta_url') ?: PublicRoute::url('instructor.apply', [], 'instructor/apply'));

        return [
            'eyebrow' => (string) theme_setting('hero_eyebrow', __('frontend.hero_eyebrow_default')),
            'title' => $title,
            'description' => $description,
            'primary_label' => (string) theme_setting('hero_cta_label', __('frontend.hero_cta_default')),
            'primary_url' => $primaryUrl,
            'secondary_label' => (string) theme_setting('hero_secondary_cta_label', __('frontend.hero_secondary_cta_default')),
            'secondary_url' => $secondaryUrl,
            'image' => ThemeMedia::setting('hero_image', ThemeMedia::asset('hero-illustration.svg')),
            'image_alt' => __('frontend.hero_image_alt'),
            'stats' => [
                [
                    'value' => (string) theme_setting('hero_stat_courses', __('frontend.hero_stat_courses_default')),
                    'label' => __('frontend.hero_stat_courses'),
                ],
                [
                    'value' => (string) theme_setting('hero_stat_instructors', __('frontend.hero_stat_instructors_default')),
                    'label' => __('frontend.hero_stat_instructors'),
                ],
                [
                    'value' => (string) theme_setting('hero_stat_students', __('frontend.hero_stat_students_default')),
                    'label' => __('frontend.hero_stat_students'),
                ],
            ],
        ];
    }

    /**
     * @return Collection<int, Category>
     */
    public function categories(int $limit = 8): Collection
    {
        $limit = max(1, min(24, $limit));

        return Category::query()
            ->active()
            ->with('translations')
            ->whereNull('parent_id')
            ->withCount(['courses as published_courses_count' => fn (Builder $query) => $query->published()])
            ->orderBy('position')
            ->orderBy('created_at')
            ->limit($limit)
            ->get()
            ->whenEmpty(function () use ($limit) {
                return Category::query()
                    ->active()
                    ->with('translations')
                    ->withCount(['courses as published_courses_count' => fn (Builder $query) => $query->published()])
                    ->orderBy('position')
                    ->orderBy('created_at')
                    ->limit($limit)
                    ->get();
            });
    }

    /**
     * @return Collection<int, Course>
     */
    public function courses(string $source, int $limit = 8): Collection
    {
        $limit = max(1, min(48, $limit));

        $query = Course::query()
            ->published()
            ->with(['translations', 'category.translations', 'instructor', 'instructorProfile']);

        switch ($source) {
            case 'featured':
                $query->where('is_featured', true)
                    ->orderByDesc('rating_avg')
                    ->orderByDesc('published_at');
                break;

            case 'bestselling':
                $query->orderByDesc('enrollment_count')
                    ->orderByDesc('rating_avg')
                    ->orderByDesc('published_at');
                break;

            case 'new':
                $query->orderByDesc('published_at')->orderByDesc('created_at');
                break;

            case 'top_rated':
                $query->orderByDesc('rating_avg')
                    ->orderByDesc('rating_count')
                    ->orderByDesc('published_at');
                break;

            case 'on_sale':
                return $query
                    ->orderByDesc('published_at')
                    ->limit(120)
                    ->get()
                    ->filter(fn (Course $course) => $course->effectivePrice() < $course->listPrice())
                    ->take($limit)
                    ->values();

            default:
                $query->orderByDesc('published_at');
        }

        return $query->limit($limit)->get();
    }

    /**
     * @return array{instructors: Collection<int, InstructorProfile>, stats: array<string, array<string, mixed>>}
     */
    public function instructors(int $limit = 8): array
    {
        $limit = max(1, min(24, $limit));

        $instructors = InstructorProfile::query()
            ->approved()
            ->with('user')
            ->orderByDesc('rating_avg')
            ->orderByDesc('rating_count')
            ->orderByDesc('approved_at')
            ->limit($limit)
            ->get();

        return [
            'instructors' => $instructors,
            'stats' => $this->instructorStats($instructors->pluck('user_id')->filter()->values()->all()),
        ];
    }

    /**
     * Aggregate published course stats per instructor user id.
     *
     * @param  list<string>  $userIds
     * @return array<string, array<string, mixed>>
     */
    public function instructorStats(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $rows = Course::query()
            ->published()
            ->whereIn('instructor_id', $userIds)
            ->selectRaw('instructor_id, COUNT(*) as courses_count, COALESCE(SUM(enrollment_count), 0) as students_count, COALESCE(SUM(rating_avg * rating_count), 0) as rating_weighted_sum, COALESCE(SUM(rating_count), 0) as rating_count')
            ->groupBy('instructor_id')
            ->get();

        $stats = [];

        foreach ($rows as $row) {
            $ratingCount = (int) $row->rating_count;
            $weightedSum = (float) $row->rating_weighted_sum;

            $stats[(string) $row->instructor_id] = [
                'courses' => (int) $row->courses_count,
                'students' => (int) $row->students_count,
                'rating' => $ratingCount > 0 ? round($weightedSum / $ratingCount, 2) : 0.0,
                'rating_count' => $ratingCount,
            ];
        }

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function featureList(string $type, array $data = []): array
    {
        $items = match ($type) {
            'benefits' => __('frontend.benefits_items'),
            default => __('frontend.features_items'),
        };

        if (! is_array($items)) {
            $items = [];
        }

        return [
            'title' => filled($data['title'] ?? null)
                ? (string) $data['title']
                : __('frontend.block_'.$type.'_title'),
            'description' => filled($data['description'] ?? null)
                ? (string) $data['description']
                : __('frontend.block_'.$type.'_description'),
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function testimonials(array $data = []): array
    {
        $items = __('frontend.testimonials_items');

        if (! is_array($items)) {
            $items = [];
        }

        $limit = max(1, (int) ($data['limit'] ?? 3));

        return [
            'title' => filled($data['title'] ?? null)
                ? (string) $data['title']
                : __('frontend.block_testimonials_title'),
            'description' => filled($data['description'] ?? null)
                ? (string) $data['description']
                : __('frontend.block_testimonials_description'),
            'items' => array_slice($items, 0, $limit),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function instructorCta(array $data = []): array
    {
        return [
            'title' => filled($data['title'] ?? null)
                ? (string) $data['title']
                : __('frontend.block_instructor_cta_title'),
            'description' => filled($data['description'] ?? null)
                ? (string) $data['description']
                : __('frontend.block_instructor_cta_description'),
            'cta_label' => __('frontend.instructor_apply_cta'),
            'cta_url' => PublicRoute::url('instructor.apply', [], 'instructor/apply'),
            'image' => ThemeMedia::asset('instructor-cta.svg'),
        ];
    }

    /**
     * Published course bundles for the home page block and bundle listings.
     *
     * @return Collection<int, Bundle>
     */
    public function bundles(int $limit = 3): Collection
    {
        return Bundle::query()
            ->published()
            ->with([
                'translations',
                'courses' => fn ($relation) => $relation->published()->with('translations'),
            ])
            ->withCount(['courses as published_courses_count' => fn (Builder $query) => $query->published()])
            ->orderBy('position')
            ->orderByDesc('created_at')
            ->limit(max(1, min(12, $limit)))
            ->get();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function posts(int $limit = 6): array
    {
        return Post::query()
            ->published()
            ->with(['translations', 'categories.translations', 'author'])
            ->latest()
            ->limit(max(1, min(24, $limit)))
            ->get()
            ->map(fn (Post $post) => PostPresenter::post($post))
            ->values()
            ->all();
    }
}
