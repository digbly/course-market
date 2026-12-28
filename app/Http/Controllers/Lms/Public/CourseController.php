<?php

namespace App\Http\Controllers\Lms\Public;

use App\Http\Controllers\FrontendController;
use App\Support\Lms\BlockData;
use App\Support\Lms\CatalogQuery;
use App\Support\Lms\PublicRoute;
use App\Support\ThemeMedia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Models\Chapter;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\Review;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;
use Throwable;

class CourseController extends FrontendController
{
    public function index(Request $request, CatalogQuery $catalog): View
    {
        $perPage = (int) config('frontend.courses_per_page', 12);
        $courses = $catalog->paginate($request, null, $perPage);
        $options = $catalog->filterOptions();

        return $this->render('frontend.pages.courses', [
            'courses' => $courses,
            'categories' => $options['categories'],
            'levels' => $options['levels'],
            'languages' => $options['languages'],
            'heading' => __('frontend.courses_title'),
            'subheading' => __('frontend.courses_subtitle'),
            'metaTitle' => __('frontend.courses_title'),
            'metaDescription' => __('frontend.courses_subtitle'),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        /** @var Course $course */
        $course = Course::query()
            ->published()
            ->with([
                'translations',
                'category.translations',
                'instructor',
                'instructorProfile',
                'coInstructors',
            ])
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        $user = $request->user('web');
        $hasAccess = $this->hasAccess($course, $user?->getKey());
        $progress = $this->courseProgress($course, $user?->getKey());

        $chapters = Chapter::query()
            ->where('course_id', $course->getKey())
            ->where('is_published', true)
            ->with([
                'translations',
                'lessons' => fn ($query) => $query
                    ->where('is_published', true)
                    ->with('translations')
                    ->orderBy('position'),
            ])
            ->orderBy('position')
            ->get();

        $lessonsCount = $chapters->sum(fn (Chapter $chapter) => $chapter->lessons->count());

        $coInstructorProfiles = InstructorProfile::query()
            ->approved()
            ->whereIn('user_id', $course->coInstructors->pluck('id')->all())
            ->get()
            ->keyBy('user_id');

        $reviewsQuery = Review::query()
            ->where('course_id', $course->getKey())
            ->approved()
            ->with('user');

        $ratingFilter = $request->query('review_rating');

        if (is_numeric($ratingFilter) && (int) $ratingFilter >= 1 && (int) $ratingFilter <= 5) {
            $reviewsQuery->where('rating', (int) $ratingFilter);
        }

        $reviewSort = (string) $request->query('review_sort', 'newest');

        match ($reviewSort) {
            'oldest' => $reviewsQuery->oldest(),
            'highest' => $reviewsQuery->orderByDesc('rating')->latest(),
            'lowest' => $reviewsQuery->orderBy('rating')->latest(),
            default => $reviewsQuery->latest(),
        };

        $reviews = $reviewsQuery
            ->paginate((int) config('frontend.reviews_per_page', 5), ['*'], 'reviews_page')
            ->withQueryString();

        $distribution = Review::query()
            ->where('course_id', $course->getKey())
            ->approved()
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating')
            ->all();

        $reviewTotal = array_sum(array_map('intval', $distribution));

        $questions = $this->questions($course);

        $relatedCourses = Course::query()
            ->published()
            ->with(['translations', 'category.translations', 'instructor', 'instructorProfile'])
            ->whereKeyNot($course->getKey())
            ->when($course->category_id !== null, fn (Builder $query) => $query->where('category_id', $course->category_id))
            ->orderByDesc('rating_avg')
            ->orderByDesc('enrollment_count')
            ->limit(4)
            ->get();

        if ($relatedCourses->isEmpty()) {
            $relatedCourses = app(BlockData::class)->courses('top_rated', 4)
                ->reject(fn (Course $item) => $item->getKey() === $course->getKey())
                ->take(4)
                ->values();
        }

        $translation = $course->translated();
        $metaTitle = $translation?->meta_title ?: ($translation?->name ?? '');
        $metaDescription = $translation?->meta_description ?: $course->displayShortDescription();
        $thumbnail = $course->thumbnailUrl(ThemeMedia::coursePlaceholder($course->displaySlug()));

        $video = $this->videoEmbed($course->intro_video_url);

        $refundPolicy = trim((string) setting('lms_refund_policy_text', ''));

        $schemaPrice = '0.00';
        $schemaCurrency = 'USD';

        try {
            $schemaCurrency = Currency::base();
            $schemaPrice = Money::toDecimal($course->effectivePrice(), $schemaCurrency);
        } catch (Throwable) {
            $schemaPrice = number_format($course->effectivePrice() / 100, 2, '.', '');
        }

        return $this->render('frontend.pages.course', [
            'course' => $course,
            'chapters' => $chapters,
            'lessonsCount' => $lessonsCount,
            'coInstructorProfiles' => $coInstructorProfiles,
            'hasAccess' => $hasAccess,
            'progress' => $progress,
            'reviews' => $reviews,
            'distribution' => $distribution,
            'reviewTotal' => $reviewTotal,
            'questions' => $questions,
            'relatedCourses' => $relatedCourses,
            'video' => $video,
            'refundPolicy' => $refundPolicy !== '' ? $refundPolicy : __('frontend.refund_policy_default'),
            'thumbnail' => $thumbnail,
            'cover' => $course->coverUrl($thumbnail),
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonical' => PublicRoute::url('courses.show', ['slug' => $course->displaySlug()], 'courses/'.$course->displaySlug()),
            'ogImage' => $thumbnail,
            'ogType' => 'product',
            'schemaPrice' => $schemaPrice,
            'schemaCurrency' => $schemaCurrency,
            'hasCartRoute' => PublicRoute::has('cart.items.store'),
            'hasWishlistRoute' => PublicRoute::has('student.wishlist.toggle'),
            'hasLearnRoute' => PublicRoute::has('student.learn'),
        ]);
    }

    protected function hasAccess(Course $course, ?string $userId): bool
    {
        if ($userId === null) {
            return false;
        }

        try {
            if (class_exists(EnrollmentAccess::class) && app()->bound(EnrollmentAccess::class)) {
                return (bool) app(EnrollmentAccess::class)->hasAccess($userId, (string) $course->getKey());
            }
        } catch (Throwable) {
            // Fall back to reading the enrollments table below.
        }

        try {
            if (class_exists(Enrollment::class)) {
                return Enrollment::query()
                    ->where('user_id', $userId)
                    ->where('course_id', $course->getKey())
                    ->whereIn('status', [Enrollment::STATUS_ACTIVE, Enrollment::STATUS_COMPLETED])
                    ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->exists();
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function courseProgress(Course $course, ?string $userId): ?array
    {
        if ($userId === null) {
            return null;
        }

        try {
            if (! class_exists(CourseProgress::class)) {
                return null;
            }

            $progress = CourseProgress::query()
                ->where('user_id', $userId)
                ->where('course_id', $course->getKey())
                ->first();

            if ($progress === null) {
                return null;
            }

            return [
                'percent' => round((float) $progress->progress_percent, 2),
                'completed' => $progress->isCompleted(),
                'last_lesson_id' => $progress->last_lesson_id,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Public questions and answers for the course.
     *
     * @return Collection<int, LessonQuestion>
     */
    protected function questions(Course $course)
    {
        try {
            if (! class_exists(LessonQuestion::class)) {
                return collect();
            }

            return LessonQuestion::query()
                ->where('course_id', $course->getKey())
                ->where('status', LessonQuestion::STATUS_PUBLISHED)
                ->with([
                    'user',
                    'answers' => function ($query) {
                        if (class_exists(LessonAnswer::class)) {
                            $query->where('status', LessonAnswer::STATUS_PUBLISHED);
                        }

                        $query->with('user');
                    },
                ])
                ->latest()
                ->limit(10)
                ->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /**
     * @return array{type: string, src: string|null}|null
     */
    protected function videoEmbed(?string $url): ?array
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/', $url, $match)) {
            return ['type' => 'iframe', 'src' => 'https://www.youtube.com/embed/'.$match[1]];
        }

        if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $url, $match)) {
            return ['type' => 'iframe', 'src' => 'https://player.vimeo.com/video/'.$match[1]];
        }

        if (preg_match('/\.(mp4|webm|ogg|ogv|mov)(\?.*)?$/i', $url)) {
            return ['type' => 'video', 'src' => $url];
        }

        if (str_starts_with($url, 'https://') || str_starts_with($url, 'http://')) {
            return ['type' => 'iframe', 'src' => $url];
        }

        return null;
    }
}
