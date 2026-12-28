<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ListsPosts;
use App\Support\Lms\BlockData;
use App\Support\Lms\CatalogQuery;
use App\Support\Lms\PublicRoute;
use App\Support\PostPresenter;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Support\PageBlockRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Lms\Models\Course;

class HomeController extends FrontendController
{
    use ListsPosts;

    public function index(): View
    {
        $home = Page::home();

        if ($home !== null && $home->template !== null) {
            $template = PageTemplate::get($home->template);
            $blocks = app(PageBlockRenderer::class)->payload($home);

            if ($template !== null && $blocks !== []) {
                $translation = $home->translate(app()->getLocale(), false) ?? $home->translations()->first();

                return $this->render('frontend.pages.home', [
                    'heading' => $translation?->title ?: __('frontend.home_title_default'),
                    'subheading' => $translation?->description ?: __('frontend.home_meta_description_default'),
                    'template' => [
                        'key' => $template->key,
                        'label' => $template->get('label'),
                        'blocks' => $template->get('blocks') ?? [],
                    ],
                    'blocks' => $blocks,
                ]);
            }
        }

        return $this->render('frontend.pages.home', [
            'heading' => __('frontend.home_title_default'),
            'subheading' => __('frontend.home_meta_description_default'),
            'template' => [
                'key' => 'landing',
                'label' => __('frontend.page_template_landing'),
                'blocks' => ['content' => __('frontend.page_container_content')],
            ],
            'blocks' => ['content' => $this->fallbackBlocks()],
        ]);
    }

    /**
     * Built-in home block payload used when no CMS landing page is configured.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function fallbackBlocks(): array
    {
        $data = app(BlockData::class);

        return [
            [
                'key' => 'hero',
                'label' => __('frontend.page_block_hero'),
                'component' => 'Blocks/Hero',
                'view' => 'frontend.components.blocks.hero',
                'data' => $data->hero(),
            ],
            [
                'key' => 'featured_categories',
                'label' => __('frontend.page_block_featured_categories'),
                'component' => 'Blocks/FeaturedCategories',
                'view' => 'frontend.components.blocks.featured-categories',
                'data' => [
                    'title' => __('frontend.block_categories_title'),
                    'description' => __('frontend.block_categories_description'),
                    'categories' => $data->categories(8),
                ],
            ],
            [
                'key' => 'courses_bestselling',
                'label' => __('frontend.page_block_courses_bestselling'),
                'component' => 'Blocks/CoursesBestselling',
                'view' => 'frontend.components.blocks.courses-showcase',
                'data' => [
                    'title' => __('frontend.block_courses_bestselling_title'),
                    'description' => __('frontend.block_courses_bestselling_description'),
                    'courses' => $data->courses('bestselling', 8),
                    'url' => PublicRoute::url('courses.index', ['sort' => 'popular'], 'courses?sort=popular'),
                    'url_label' => __('frontend.block_view_all_courses'),
                ],
            ],
            [
                'key' => 'courses_top_rated',
                'label' => __('frontend.page_block_courses_top_rated'),
                'component' => 'Blocks/CoursesTopRated',
                'view' => 'frontend.components.blocks.courses-showcase',
                'data' => [
                    'title' => __('frontend.block_courses_top_rated_title'),
                    'description' => __('frontend.block_courses_top_rated_description'),
                    'courses' => $data->courses('top_rated', 8),
                    'url' => PublicRoute::url('courses.index', ['sort' => 'rating'], 'courses?sort=rating'),
                    'url_label' => __('frontend.block_view_all_courses'),
                ],
            ],
            [
                'key' => 'bundles',
                'label' => __('frontend.page_block_bundles'),
                'component' => 'Blocks/Bundles',
                'view' => 'frontend.components.blocks.bundles',
                'data' => [
                    'title' => __('frontend.block_bundles_title'),
                    'description' => __('frontend.block_bundles_description'),
                    'bundles' => $data->bundles(3),
                    'url' => PublicRoute::url('bundles.index', [], 'bundles'),
                    'url_label' => __('frontend.block_view_all_bundles'),
                ],
            ],
            [
                'key' => 'featured_instructors',
                'label' => __('frontend.page_block_featured_instructors'),
                'component' => 'Blocks/FeaturedInstructors',
                'view' => 'frontend.components.blocks.featured-instructors',
                'data' => array_merge([
                    'title' => __('frontend.block_instructors_title'),
                    'description' => __('frontend.block_instructors_description'),
                ], $data->instructors(4)),
            ],
            [
                'key' => 'benefits',
                'label' => __('frontend.page_block_benefits'),
                'component' => 'Blocks/Benefits',
                'view' => 'frontend.components.blocks.benefits',
                'data' => $data->featureList('benefits'),
            ],
            [
                'key' => 'newsletter',
                'label' => __('frontend.page_block_newsletter'),
                'component' => 'Blocks/Newsletter',
                'view' => 'frontend.components.blocks.newsletter',
                'data' => [
                    'title' => (string) theme_setting('newsletter_title', __('frontend.newsletter_title_default')),
                    'description' => (string) theme_setting('newsletter_description', __('frontend.newsletter_description_default')),
                ],
            ],
        ];
    }

    public function search(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $posts = $this->publishedPostsQuery()
            ->when($search !== '', fn (Builder $query) => $query->whereHas(
                'translations',
                fn (Builder $builder) => $builder
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
            ))
            ->latest()
            ->paginate((int) config('frontend.per_page', 9))
            ->withQueryString()
            ->through(fn ($post) => PostPresenter::post($post))
            ->toArray();

        $courses = collect();

        if ($search !== '') {
            $courses = app(CatalogQuery::class)
                ->query($request)
                ->orderByDesc('rating_avg')
                ->orderByDesc('enrollment_count')
                ->limit(8)
                ->get();
        }

        return $this->render('frontend.pages.search', [
            'search' => $search,
            'posts' => $posts,
            'courses' => $courses,
            'coursesTotal' => $search !== '' ? Course::query()
                ->published()
                ->whereHas('translations', fn (Builder $builder) => $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%"))
                ->count() : 0,
        ]);
    }
}
