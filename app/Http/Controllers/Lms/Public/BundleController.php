<?php

namespace App\Http\Controllers\Lms\Public;

use App\Http\Controllers\FrontendController;
use App\Support\Lms\PublicRoute;
use App\Support\ThemeMedia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;
use Throwable;

class BundleController extends FrontendController
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $query = Bundle::query()
            ->published()
            ->with([
                'translations',
                'courses' => fn (BelongsToMany $relation) => $relation
                    ->published()
                    ->with('translations'),
            ])
            ->withCount(['courses as published_courses_count' => fn (Builder $query) => $query->published()]);

        if ($search !== '') {
            $query->whereHas('translations', fn (Builder $builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));
        }

        $bundles = $query
            ->orderBy('position')
            ->orderByDesc('created_at')
            ->paginate((int) config('frontend.bundles_per_page', 9))
            ->withQueryString();

        return $this->render('frontend.pages.bundles', [
            'bundles' => $bundles,
            'search' => $search,
            'heading' => __('frontend.bundles_title'),
            'subheading' => __('frontend.bundles_subtitle'),
            'metaTitle' => __('frontend.bundles_title'),
            'metaDescription' => __('frontend.bundles_subtitle'),
            'canonical' => PublicRoute::url('bundles.index', [], 'bundles'),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        /** @var Bundle $bundle */
        $bundle = Bundle::query()
            ->published()
            ->with([
                'translations',
                'courses' => fn (BelongsToMany $relation) => $relation
                    ->published()
                    ->with(['translations', 'category.translations', 'instructor', 'instructorProfile']),
            ])
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        /** @var Collection<int, Course> $includedCourses */
        $includedCourses = $bundle->courses;
        $courseIds = $includedCourses->pluck('id')->filter()->values()->all();

        $lessonsCount = 0;

        if ($courseIds !== []) {
            $lessonsCount = Lesson::query()
                ->whereIn('course_id', $courseIds)
                ->where('is_published', true)
                ->count();
        }

        $durationMinutes = (int) $includedCourses->sum(fn (Course $course) => (int) $course->duration_minutes);

        $price = max(0, (int) $bundle->price);
        $compareAt = (int) ($bundle->compare_at_price ?? 0);
        $savingsAmount = $compareAt > $price ? $compareAt - $price : 0;
        $savingsPercent = $bundle->savingsPercent();

        $relatedBundles = Bundle::query()
            ->published()
            ->with([
                'translations',
                'courses' => fn (BelongsToMany $relation) => $relation
                    ->published()
                    ->with('translations'),
            ])
            ->withCount(['courses as published_courses_count' => fn (Builder $query) => $query->published()])
            ->whereKeyNot($bundle->getKey())
            ->orderBy('position')
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        $translation = $bundle->translations->firstWhere('locale', app()->getLocale())
            ?? $bundle->translations->first();

        $thumbnail = $bundle->thumbnailUrl(ThemeMedia::asset('bundle-placeholder.svg'));

        $metaTitle = $translation?->meta_title ?: $bundle->displayName();
        $metaDescription = $translation?->meta_description ?: $bundle->displayDescription();

        $schemaPrice = '0.00';
        $schemaCurrency = 'USD';

        try {
            $schemaCurrency = Currency::base();
            $schemaPrice = Money::toDecimal($price, $schemaCurrency);
        } catch (Throwable) {
            $schemaPrice = number_format($price / 100, 2, '.', '');
        }

        return $this->render('frontend.pages.bundle', [
            'bundle' => $bundle,
            'includedCourses' => $includedCourses,
            'coursesCount' => $includedCourses->count(),
            'lessonsCount' => $lessonsCount,
            'durationMinutes' => $durationMinutes,
            'price' => $price,
            'compareAt' => $compareAt,
            'savingsAmount' => $savingsAmount,
            'savingsPercent' => $savingsPercent,
            'relatedBundles' => $relatedBundles,
            'thumbnail' => $thumbnail,
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonical' => PublicRoute::url('bundles.show', ['slug' => $bundle->displaySlug()], 'bundles/'.$bundle->displaySlug()),
            'ogImage' => $thumbnail,
            'ogType' => 'product',
            'schemaPrice' => $schemaPrice,
            'schemaCurrency' => $schemaCurrency,
            'hasCartRoute' => PublicRoute::has('cart.items.store'),
        ]);
    }
}
