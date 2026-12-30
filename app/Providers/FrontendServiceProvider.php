<?php

namespace App\Providers;

use App\Support\BrandData;
use App\Support\Lms\BlockData;
use App\Support\Lms\Cart;
use App\Support\Lms\MenuSources\CategoryMenuSource;
use App\Support\Lms\MenuSources\CourseMenuSource;
use App\Support\Lms\MenuSources\InstructorMenuSource;
use App\Support\Lms\PublicRoute;
use App\Support\LocaleUrl;
use App\Support\NavigationData;
use App\Support\PostPresenter;
use App\Support\SidebarData;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Facades\Customize;
use Digbly\Core\Facades\MenuBox;
use Digbly\Core\Facades\NavMenu;
use Digbly\Core\Facades\PageBlock;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Facades\Sidebar;
use Digbly\Core\Facades\ThemeSetting;
use Digbly\Core\Facades\Widget;
use Digbly\Core\Models\Pages\PageBlock as PageBlockModel;
use Digbly\Core\Models\ThemeSidebar;
use Digbly\Core\Support\Customizes\Customize as CustomizeBuilder;
use Digbly\Core\Support\Customizes\CustomizeControl;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class FrontendServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerSidebars();
        $this->registerWidgets();
        $this->registerNavLocations();
        $this->registerMenuBoxes();
        $this->registerPageTemplates();
        $this->registerPageBlocks();
        $this->registerThemeSettings();
        $this->registerCustomizePanels();
        $this->registerViewComposer();
        $this->configureLocaleAuthUrls();
    }

    /**
     * Keep password-reset and email-verification links on the active locale.
     */
    protected function configureLocaleAuthUrls(): void
    {
        ResetPassword::createUrlUsing(static function (object $notifiable, string $token): string {
            return LocaleUrl::auth('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });

        VerifyEmail::createUrlUsing(static function (object $notifiable): string {
            $params = [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ];

            if (LocaleUrl::isPrefixMode()
                && LocaleUrl::activeLocale() !== LocaleUrl::defaultLocale()
                && Route::has('frontend.locale.verification.verify.web')) {
                return URL::temporarySignedRoute(
                    'frontend.locale.verification.verify.web',
                    now()->addMinutes(60),
                    ['locale' => LocaleUrl::activeLocale()] + $params
                );
            }

            return URL::temporarySignedRoute('verification.verify.web', now()->addMinutes(60), $params);
        });
    }

    /**
     * Register the sidebars widgets can be assigned to.
     */
    protected function registerSidebars(): void
    {
        Sidebar::make('sidebar', fn () => [
            'label' => __('frontend.sidebar_main'),
            'description' => __('frontend.sidebar_main_description'),
        ]);
    }

    /**
     * Register the widgets of the public site.
     */
    protected function registerWidgets(): void
    {
        Widget::make('categories', fn () => [
            'label' => __('frontend.widget_categories'),
            'description' => __('frontend.widget_categories_description'),
            'view' => 'frontend.components.widgets.categories',
            'component' => 'Widgets/Categories',
            'only' => ['sidebar'],
            'defaults' => ['limit' => (int) config('frontend.sidebar.categories', 8)],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'categories' => app(SidebarData::class)
                    ->courseCategories((int) ($data['limit'] ?? 8))
                    ->map(fn ($category) => [
                        'name' => $category->displayName(),
                        'url' => PublicRoute::url('categories.show', ['slug' => ($category->translated()?->slug ?? '')], 'categories/'.($category->translated()?->slug ?? '')),
                        'posts_count' => (int) ($category->published_courses_count ?? 0),
                    ])
                    ->values()
                    ->all(),
            ],
        ]);

        Widget::make('featured-courses', fn () => [
            'label' => __('frontend.widget_featured_courses'),
            'description' => __('frontend.widget_featured_courses_description'),
            'view' => 'frontend.components.widgets.featured-courses',
            'component' => 'Widgets/FeaturedCourses',
            'only' => ['sidebar'],
            'defaults' => ['limit' => (int) config('frontend.sidebar.featured_courses', 4)],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'courses' => app(SidebarData::class)->featuredCourses((int) ($data['limit'] ?? 4))->all(),
            ],
        ]);

        Widget::make('recent-posts', fn () => [
            'label' => __('frontend.widget_recent_posts'),
            'description' => __('frontend.widget_recent_posts_description'),
            'view' => 'frontend.components.widgets.recent-posts',
            'component' => 'Widgets/RecentPosts',
            'only' => ['sidebar'],
            'defaults' => ['limit' => (int) config('frontend.sidebar.recent', 5)],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'posts' => $this->presentPosts(
                    app(SidebarData::class)->recent((int) ($data['limit'] ?? 5))
                ),
            ],
        ]);

        Widget::make('popular-posts', fn () => [
            'label' => __('frontend.widget_popular_posts'),
            'description' => __('frontend.widget_popular_posts_description'),
            'view' => 'frontend.components.widgets.popular-posts',
            'component' => 'Widgets/PopularPosts',
            'only' => ['sidebar'],
            'defaults' => ['limit' => (int) config('frontend.sidebar.popular', 5)],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'posts' => $this->presentPosts(
                    app(SidebarData::class)->popular((int) ($data['limit'] ?? 5))
                ),
            ],
        ]);
    }

    /**
     * Editable navigation locations exposed in the admin menu builder.
     */
    protected function registerNavLocations(): void
    {
        foreach (['primary', 'secondary', 'footer_company', 'footer_student', 'footer_instructor', 'footer_policy'] as $location) {
            NavMenu::make($location, fn () => [
                'label' => __('frontend.nav_'.$location),
                'description' => __('frontend.nav_'.$location.'_description'),
            ]);
        }
    }

    /**
     * Content sources the menu builder can pull LMS items from.
     */
    protected function registerMenuBoxes(): void
    {
        MenuBox::make('lms-categories', CategoryMenuSource::class, fn () => [
            'label' => __('frontend.menu_box_categories'),
            'icon' => 'folder-tree',
            'field' => 'name',
            'priority' => 30,
        ]);

        MenuBox::make('lms-courses', CourseMenuSource::class, fn () => [
            'label' => __('frontend.menu_box_courses'),
            'icon' => 'book-open',
            'field' => 'name',
            'priority' => 40,
        ]);

        MenuBox::make('lms-instructors', InstructorMenuSource::class, fn () => [
            'label' => __('frontend.menu_box_instructors'),
            'icon' => 'user-round',
            'field' => 'display_name',
            'priority' => 50,
        ]);
    }

    /**
     * Register the page templates the homepage builder can assign to a page.
     */
    protected function registerPageTemplates(): void
    {
        PageTemplate::make('landing', fn () => [
            'label' => __('frontend.page_template_landing'),
            'blocks' => [
                'content' => __('frontend.page_container_content'),
            ],
        ]);
    }

    /**
     * Register the LMS blocks available to landing page templates.
     */
    protected function registerPageBlocks(): void
    {
        PageBlock::make('hero', fn () => [
            'label' => __('frontend.page_block_hero'),
            'view' => 'frontend.components.blocks.hero',
            'component' => 'Blocks/Hero',
            'translatable' => ['title', 'description'],
            'data' => fn (PageBlockModel $block, array $data): array => app(BlockData::class)->hero($data),
        ]);

        PageBlock::make('featured_categories', fn () => [
            'label' => __('frontend.page_block_featured_categories'),
            'view' => 'frontend.components.blocks.featured-categories',
            'component' => 'Blocks/FeaturedCategories',
            'translatable' => ['title', 'description'],
            'data' => fn (PageBlockModel $block, array $data): array => [
                'title' => filled($data['title'] ?? null) ? (string) $data['title'] : __('frontend.block_categories_title'),
                'description' => filled($data['description'] ?? null) ? (string) $data['description'] : __('frontend.block_categories_description'),
                'categories' => app(BlockData::class)->categories((int) ($data['limit'] ?? 8)),
            ],
        ]);

        foreach ([
            'courses_featured' => ['featured', 'courses_featured', 'Blocks/CoursesFeatured', 'featured'],
            'courses_bestselling' => ['bestselling', 'courses_bestselling', 'Blocks/CoursesBestselling', 'bestselling'],
            'courses_new' => ['new', 'courses_new', 'Blocks/CoursesNew', 'new'],
            'courses_top_rated' => ['top_rated', 'courses_top_rated', 'Blocks/CoursesTopRated', 'top_rated'],
            'courses_on_sale' => ['on_sale', 'courses_on_sale', 'Blocks/CoursesOnSale', 'on_sale'],
        ] as $blockKey => [$source, $langKey, $component, $sort]) {
            PageBlock::make($blockKey, function () use ($source, $langKey, $component, $sort): array {
                return [
                    'label' => __('frontend.page_block_'.$langKey),
                    'view' => 'frontend.components.blocks.courses-showcase',
                    'component' => $component,
                    'translatable' => ['title', 'description'],
                    'data' => fn (PageBlockModel $block, array $data): array => $this->courseShowcaseData($source, $sort, $data),
                ];
            });
        }

        PageBlock::make('bundles', fn () => [
            'label' => __('frontend.page_block_bundles'),
            'view' => 'frontend.components.blocks.bundles',
            'component' => 'Blocks/Bundles',
            'translatable' => ['title', 'description'],
            'data' => fn (PageBlockModel $block, array $data): array => [
                'title' => filled($data['title'] ?? null) ? (string) $data['title'] : __('frontend.block_bundles_title'),
                'description' => filled($data['description'] ?? null) ? (string) $data['description'] : __('frontend.block_bundles_description'),
                'bundles' => app(BlockData::class)->bundles((int) ($data['limit'] ?? 3)),
                'url' => PublicRoute::url('bundles.index', [], 'bundles'),
                'url_label' => __('frontend.block_view_all_bundles'),
            ],
        ]);

        PageBlock::make('featured_instructors', fn () => [
            'label' => __('frontend.page_block_featured_instructors'),
            'view' => 'frontend.components.blocks.featured-instructors',
            'component' => 'Blocks/FeaturedInstructors',
            'translatable' => ['title', 'description'],
            'data' => function (PageBlockModel $block, array $data): array {
                $resolved = app(BlockData::class)->instructors((int) ($data['limit'] ?? 4));

                return [
                    'title' => filled($data['title'] ?? null) ? (string) $data['title'] : __('frontend.block_instructors_title'),
                    'description' => filled($data['description'] ?? null) ? (string) $data['description'] : __('frontend.block_instructors_description'),
                    'instructors' => $resolved['instructors'],
                    'stats' => $resolved['stats'],
                ];
            },
        ]);

        PageBlock::make('benefits', fn () => [
            'label' => __('frontend.page_block_benefits'),
            'view' => 'frontend.components.blocks.benefits',
            'component' => 'Blocks/Benefits',
            'translatable' => ['title', 'description'],
            'data' => fn (PageBlockModel $block, array $data): array => app(BlockData::class)->featureList('benefits', $data),
        ]);

        PageBlock::make('testimonials', fn () => [
            'label' => __('frontend.page_block_testimonials'),
            'view' => 'frontend.components.blocks.testimonials',
            'component' => 'Blocks/Testimonials',
            'translatable' => ['title', 'description'],
            'data' => fn (PageBlockModel $block, array $data): array => app(BlockData::class)->testimonials($data),
        ]);

        PageBlock::make('instructor_cta', fn () => [
            'label' => __('frontend.page_block_instructor_cta'),
            'view' => 'frontend.components.blocks.instructor-cta',
            'component' => 'Blocks/InstructorCta',
            'translatable' => ['title', 'description'],
            'data' => fn (PageBlockModel $block, array $data): array => app(BlockData::class)->instructorCta($data),
        ]);

        PageBlock::make('newsletter', fn () => [
            'label' => __('frontend.page_block_newsletter'),
            'view' => 'frontend.components.blocks.newsletter',
            'component' => 'Blocks/Newsletter',
            'translatable' => ['title', 'description'],
            'data' => fn (PageBlockModel $block, array $data): array => [
                'title' => filled($data['title'] ?? null)
                    ? (string) $data['title']
                    : (string) theme_setting('newsletter_title', __('frontend.newsletter_title_default')),
                'description' => filled($data['description'] ?? null)
                    ? (string) $data['description']
                    : (string) theme_setting('newsletter_description', __('frontend.newsletter_description_default')),
            ],
        ]);

        PageBlock::make('posts', fn () => [
            'label' => __('frontend.page_block_posts'),
            'view' => 'frontend.components.blocks.posts',
            'component' => 'Blocks/Posts',
            'translatable' => ['title', 'description'],
            'data' => fn (PageBlockModel $block, array $data): array => [
                'title' => filled($data['title'] ?? null) ? (string) $data['title'] : __('frontend.block_posts_title'),
                'description' => filled($data['description'] ?? null) ? (string) $data['description'] : __('frontend.block_posts_description'),
                'posts' => $this->presentPosts($this->postsForBlock($data)),
                'url' => PublicRoute::url('blog.index', [], 'blog'),
                'url_label' => __('frontend.block_view_all_posts'),
            ],
        ]);

        PageBlock::make('features', fn () => [
            'label' => __('frontend.page_block_features'),
            'view' => 'frontend.components.blocks.features',
            'component' => 'Blocks/Features',
            'translatable' => ['title', 'description'],
            'data' => fn (PageBlockModel $block, array $data): array => app(BlockData::class)->featureList('features', $data),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function courseShowcaseData(string $source, string $sort, array $data): array
    {
        $limit = (int) ($data['limit'] ?? 8);
        $sortQuery = match ($sort) {
            'bestselling' => ['sort' => 'popular'],
            'top_rated' => ['sort' => 'rating'],
            default => [],
        };

        return [
            'title' => filled($data['title'] ?? null)
                ? (string) $data['title']
                : __('frontend.block_courses_'.$source.'_title'),
            'description' => filled($data['description'] ?? null)
                ? (string) $data['description']
                : __('frontend.block_courses_'.$source.'_description'),
            'courses' => app(BlockData::class)->courses($source, $limit),
            'url' => PublicRoute::url('courses.index', $sortQuery, 'courses'.($sortQuery ? '?'.http_build_query($sortQuery) : '')),
            'url_label' => __('frontend.block_view_all_courses'),
        ];
    }

    /**
     * @param  Collection<int, Post>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function presentPosts(Collection $posts): array
    {
        return $posts
            ->map(fn (Post $post) => PostPresenter::post($post))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Post>
     */
    protected function postsForBlock(array $data): Collection
    {
        $limit = (int) ($data['limit'] ?? 6);

        return Post::query()
            ->published()
            ->with(['translations', 'categories.translations', 'author'])
            ->latest()
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Register the theme settings the customizer exposes.
     */
    protected function registerThemeSettings(): void
    {
        $settings = [
            'home_page' => ['type' => 'string', 'default' => null],
            'announcement' => ['type' => 'string', 'default' => null],
            'email' => ['type' => 'string', 'default' => ''],
            'phone' => ['type' => 'string', 'default' => ''],
            'address' => ['type' => 'string', 'default' => ''],
            'hero_image' => ['type' => 'string', 'default' => null],
            'hero_eyebrow' => ['type' => 'string', 'default' => null],
            'hero_title' => ['type' => 'string', 'default' => null],
            'hero_subtitle' => ['type' => 'string', 'default' => null],
            'hero_cta_label' => ['type' => 'string', 'default' => null],
            'hero_cta_url' => ['type' => 'string', 'default' => null],
            'hero_secondary_cta_label' => ['type' => 'string', 'default' => null],
            'hero_secondary_cta_url' => ['type' => 'string', 'default' => null],
            'hero_stat_courses' => ['type' => 'string', 'default' => null],
            'hero_stat_instructors' => ['type' => 'string', 'default' => null],
            'hero_stat_students' => ['type' => 'string', 'default' => null],
            'footer_text' => ['type' => 'string', 'default' => null],
            'footer_note' => ['type' => 'string', 'default' => null],
            'newsletter_title' => ['type' => 'string', 'default' => null],
            'newsletter_description' => ['type' => 'string', 'default' => null],
            'social_facebook' => ['type' => 'string', 'default' => ''],
            'social_youtube' => ['type' => 'string', 'default' => ''],
            'social_instagram' => ['type' => 'string', 'default' => ''],
            'social_tiktok' => ['type' => 'string', 'default' => ''],
            'social_linkedin' => ['type' => 'string', 'default' => ''],
        ];

        foreach ($settings as $key => $definition) {
            ThemeSetting::make($key)
                ->label(__('frontend.customize_'.$key))
                ->type($definition['type'])
                ->default($definition['default'])
                ->add();
        }
    }

    /**
     * Register the customizer panels of the public site.
     */
    protected function registerCustomizePanels(): void
    {
        Customize::register(function (CustomizeBuilder $customize): void {
            $customize->addSection('home_page_settings', [
                'title' => __('frontend.customize_home_page_section'),
                'priority' => 1,
            ]);

            $customize->addControl(new CustomizeControl('home_page', [
                'label' => __('frontend.customize_home_page'),
                'section' => 'home_page_settings',
                'settings' => 'home_page',
                'type' => 'homepage',
                'is_theme' => true,
            ]));

            $customize->addSection('widgets', [
                'title' => __('frontend.customize_widgets_section'),
                'priority' => 3,
            ]);

            $customize->addControl(new CustomizeControl('widgets', [
                'label' => __('frontend.customize_widgets'),
                'section' => 'widgets',
                'settings' => 'widgets',
                'type' => 'widgets',
                'is_theme' => true,
            ]));

            $sections = [
                'lms_contact' => [
                    'title' => __('frontend.customize_contact_section'),
                    'priority' => 10,
                    'controls' => [
                        'announcement' => 'text',
                        'email' => 'text',
                        'phone' => 'text',
                        'address' => 'textarea',
                    ],
                ],
                'lms_hero' => [
                    'title' => __('frontend.customize_hero_section'),
                    'priority' => 12,
                    'controls' => [
                        'hero_image' => 'image',
                        'hero_eyebrow' => 'text',
                        'hero_title' => 'text',
                        'hero_subtitle' => 'textarea',
                        'hero_cta_label' => 'text',
                        'hero_cta_url' => 'text',
                        'hero_secondary_cta_label' => 'text',
                        'hero_secondary_cta_url' => 'text',
                        'hero_stat_courses' => 'text',
                        'hero_stat_instructors' => 'text',
                        'hero_stat_students' => 'text',
                    ],
                ],
                'lms_footer' => [
                    'title' => __('frontend.customize_footer_section'),
                    'priority' => 16,
                    'controls' => [
                        'footer_text' => 'textarea',
                        'footer_note' => 'text',
                        'newsletter_title' => 'text',
                        'newsletter_description' => 'textarea',
                        'social_facebook' => 'text',
                        'social_youtube' => 'text',
                        'social_instagram' => 'text',
                        'social_tiktok' => 'text',
                        'social_linkedin' => 'text',
                    ],
                ],
            ];

            foreach ($sections as $sectionKey => $section) {
                $customize->addSection($sectionKey, [
                    'title' => $section['title'],
                    'priority' => $section['priority'],
                ]);

                foreach ($section['controls'] as $controlKey => $type) {
                    $customize->addControl(new CustomizeControl($controlKey, [
                        'label' => __('frontend.customize_'.$controlKey),
                        'section' => $sectionKey,
                        'settings' => $controlKey,
                        'type' => $type,
                        'is_theme' => true,
                    ]));
                }
            }
        });
    }

    /**
     * Share the storefront shell data with every public layout render,
     * including error pages and portal pages.
     */
    protected function registerViewComposer(): void
    {
        view()->composer(['frontend.layout', 'frontend.portal-layout', 'errors.404'], function ($view): void {
            $data = $view->getData();

            if (! isset($data['siteName'])) {
                $view->with('siteName', app(BrandData::class)->name());
            }

            if (! array_key_exists('siteLogo', $data)) {
                $view->with('siteLogo', app(BrandData::class)->logoUrl());
            }

            if (! isset($data['messages'])) {
                $view->with('messages', trans('frontend'));
            }

            $navigation = app(NavigationData::class);

            if (! isset($data['navMenu'])) {
                $view->with('navMenu', $navigation->menu('primary'));
            }

            if (! isset($data['secondaryNav'])) {
                $view->with('secondaryNav', $navigation->menu('secondary'));
            }

            foreach ([
                'footerCompanyNav' => 'footer_company',
                'footerStudentNav' => 'footer_student',
                'footerInstructorNav' => 'footer_instructor',
                'footerPolicyNav' => 'footer_policy',
            ] as $var => $location) {
                if (! isset($data[$var])) {
                    $view->with($var, $navigation->menu($location));
                }
            }

            if (! isset($data['sidebarWidgets'])) {
                $view->with('sidebarWidgets', []);
            }

            if (! isset($data['flash'])) {
                $view->with('flash', [
                    'success' => session('success'),
                    'error' => session('error'),
                    'warning' => session('warning'),
                ]);
            }

            if (! isset($data['cart'])) {
                $view->with('cart', ['count' => Cart::count()]);
            }

            if (! array_key_exists('authUser', $data) || ($data['authUser'] ?? null) instanceof \Closure) {
                $view->with('authUser', auth('web')->user());
            }

            if (! array_key_exists('authInstructorProfile', $data)) {
                $profile = null;
                $user = auth('web')->user();

                if ($user !== null) {
                    try {
                        $profileClass = 'Modules\\Lms\\Models\\InstructorProfile';

                        if (class_exists($profileClass)) {
                            $profile = $profileClass::query()
                                ->where('user_id', $user->getKey())
                                ->where('status', 'approved')
                                ->first();
                        }
                    } catch (\Throwable) {
                        $profile = null;
                    }
                }

                $view->with('authInstructorProfile', $profile);
            }

            if (! isset($data['currentLocale'])) {
                $view->with('currentLocale', app()->getLocale());
            }

            if ($view->getName() === 'frontend.portal-layout' || isset($data['portalArea'])) {
                $area = $data['portalArea'] ?? null;

                if (! is_string($area) || ! in_array($area, ['student', 'instructor'], true)) {
                    $path = trim((string) request()->path(), '/');
                    $area = str_starts_with($path, 'instructor') ? 'instructor' : 'student';
                }

                $view->with('portalArea', $area);
            }
        });
    }
}
