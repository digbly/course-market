<?php

namespace Tests\Feature\Frontend;

use App\Support\Lms\BlockData;
use App\Support\Lms\PublicRoute;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Blog\Enums\PostStatus;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Facades\PageBlock;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\Chapter;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\Review;
use Modules\Lms\Models\SubscriptionPlan;
use Tests\TestCase;

class PublicLmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Setting::set('multiple_language', 'none');
        Setting::set('language', 'en');
        app()->setLocale('en');
    }

    protected function makeUser(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    protected function makeInstructor(array $attributes = [], array $profile = []): InstructorProfile
    {
        $user = $this->makeUser($attributes);

        $defaults = [
            'display_name' => 'Jane Doe',
            'slug' => 'jane-doe',
            'headline' => 'Senior product designer',
            'bio' => 'Jane teaches product design with a decade of experience.',
            'expertise' => 'Design systems, UX research',
            'status' => InstructorProfile::STATUS_APPROVED,
            'approved_at' => now(),
            'rating_avg' => 4.8,
            'rating_count' => 12,
        ];

        if (! array_key_exists('slug', $profile)) {
            $defaults['slug'] = 'jane-'.uniqid();
        }

        $profile = array_merge($defaults, $profile);

        $model = new InstructorProfile;
        $model->fill($profile);
        $model->user_id = $user->getKey();
        $model->save();

        return $model->load('user');
    }

    protected function makeCategory(string $name, string $slug, array $attributes = []): Category
    {
        $category = Category::query()->create(array_merge([
            'position' => 0,
            'is_active' => true,
        ], $attributes));

        $category->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => $slug,
            'description' => $name.' courses',
        ]);

        return $category->load('translations');
    }

    protected function makeCourse(InstructorProfile $instructor, ?Category $category, string $name, string $slug, array $attributes = [], array $translation = []): Course
    {
        $course = Course::query()->create(array_merge([
            'instructor_id' => $instructor->user_id,
            'category_id' => $category?->getKey(),
            'status' => Course::STATUS_PUBLISHED,
            'published_at' => now(),
            'level' => Course::LEVEL_BEGINNER,
            'language' => 'en',
            'price' => 1999,
            'compare_at_price' => 2999,
            'duration_minutes' => 90,
            'rating_avg' => 4.5,
            'rating_count' => 2,
            'enrollment_count' => 42,
        ], $attributes));

        $course->translations()->create(array_merge([
            'locale' => 'en',
            'name' => $name,
            'slug' => $slug,
            'short_description' => 'Short description for '.$name,
            'description' => '<p>Full description for '.$name.'</p>',
            'meta_title' => $name.' meta',
            'meta_description' => 'Meta description for '.$name,
        ], $translation));

        return $course->load('translations');
    }

    protected function makeChapter(Course $course, string $title, int $position = 0): Chapter
    {
        $chapter = Chapter::query()->create([
            'course_id' => $course->getKey(),
            'position' => $position,
            'is_published' => true,
        ]);

        $chapter->translations()->create(['locale' => 'en', 'title' => $title]);

        return $chapter->load('translations');
    }

    protected function makeLesson(Course $course, Chapter $chapter, string $title, int $position = 0, bool $preview = false, string $type = 'video'): Lesson
    {
        $lesson = Lesson::query()->create([
            'course_id' => $course->getKey(),
            'chapter_id' => $chapter->getKey(),
            'type' => $type,
            'position' => $position,
            'is_published' => true,
            'is_free_preview' => $preview,
            'duration_seconds' => 600,
        ]);

        $lesson->translations()->create([
            'locale' => 'en',
            'title' => $title,
            'description' => 'Lesson description',
        ]);

        return $lesson->load('translations');
    }

    public function test_home_fallback_renders_default_course_market_blocks(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Jane Doe'], ['display_name' => 'Jane Doe', 'slug' => 'jane-doe']);
        $category = $this->makeCategory('Programming', 'programming');
        $course = $this->makeCourse($instructor, $category, 'Laravel Basics', 'laravel-basics', ['is_featured' => true]);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertViewHas('template.key', 'landing')
            ->assertViewHas('blocks.content', function (array $blocks): bool {
                $keys = collect($blocks)->pluck('key')->all();

                return count($blocks) >= 7
                    && in_array('hero', $keys, true)
                    && in_array('featured_categories', $keys, true)
                    && in_array('courses_bestselling', $keys, true)
                    && in_array('courses_top_rated', $keys, true)
                    && in_array('featured_instructors', $keys, true)
                    && in_array('benefits', $keys, true)
                    && in_array('newsletter', $keys, true);
            })
            ->assertSee(__('frontend.hero_title_default'))
            ->assertSee('Laravel Basics')
            ->assertSee('Programming')
            ->assertSee('Jane Doe')
            ->assertSee(__('frontend.hero_cta_default'));
    }

    public function test_home_renders_configured_landing_blocks_with_resolvers(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Jane Doe'], ['slug' => 'jane-doe']);
        $category = $this->makeCategory('Design', 'design');
        $published = $this->makeCourse($instructor, $category, 'Design 101', 'design-101', ['rating_avg' => 4.9]);
        $this->makeCourse($instructor, $category, 'Draft Design', 'draft-design', [
            'status' => Course::STATUS_DRAFT,
            'published_at' => null,
        ]);

        $page = Page::query()->create(['status' => 'published', 'template' => 'landing']);
        $page->translations()->create([
            'locale' => 'en',
            'title' => 'Home',
            'slug' => 'home',
            'description' => 'Course Market home',
        ]);

        $hero = $page->blocks()->create([
            'block' => 'hero',
            'container' => 'content',
            'display_order' => 1,
            'data' => ['title' => 'Custom hero title', 'description' => 'Custom hero description'],
        ]);
        $hero->translations()->create(['locale' => 'en', 'label' => 'Hero']);

        $topRated = $page->blocks()->create([
            'block' => 'courses_top_rated',
            'container' => 'content',
            'display_order' => 2,
            'data' => ['limit' => 3],
        ]);
        $topRated->translations()->create(['locale' => 'en', 'label' => 'Top rated']);

        theme_setting()->set('home_page', $page->getKey());

        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertSee('Custom hero title')
            ->assertSee('Custom hero description')
            ->assertSee('Design 101')
            ->assertDontSee('Draft Design')
            ->assertViewHas('template.key', 'landing')
            ->assertViewHas('blocks.content', fn (array $blocks) => count($blocks) === 2)
            ->assertViewHas('blocks.content.0.key', 'hero')
            ->assertViewHas('blocks.content.0.data.title', 'Custom hero title')
            ->assertViewHas('blocks.content.1.key', 'courses_top_rated')
            ->assertViewHas('blocks.content.1.data.courses', fn ($courses) => count($courses) === 1 && $courses->first()->is($published));
    }

    public function test_home_blocks_include_view_backed_custom_block_and_widget_payload(): void
    {
        $page = Page::query()->create(['status' => 'published', 'template' => 'landing']);
        $page->translations()->create(['locale' => 'en', 'title' => 'Home', 'slug' => 'home']);

        $block = $page->blocks()->create([
            'block' => 'promo',
            'container' => 'content',
            'display_order' => 1,
            'data' => ['title' => 'Custom view block'],
        ]);
        $block->translations()->create(['locale' => 'en', 'label' => 'Promo']);

        PageBlock::make('promo', fn () => [
            'label' => 'Promo block',
            'view' => 'frontend.components.blocks.hero',
        ]);

        theme_setting()->set('home_page', $page->getKey());

        $this->get('/')
            ->assertOk()
            ->assertSee('Custom view block')
            ->assertViewIs('frontend.pages.home')
            ->assertViewHas('sidebarWidgets', fn (array $widgets) => collect($widgets)->pluck('key')->contains('featured-courses'));
    }

    public function test_course_catalogue_lists_only_published_and_supports_filters(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Jane Doe'], ['slug' => 'jane-doe']);
        $programming = $this->makeCategory('Programming', 'programming');
        $design = $this->makeCategory('Design', 'design');

        $laravel = $this->makeCourse($instructor, $programming, 'Laravel Basics', 'laravel-basics', [
            'price' => 2000,
            'compare_at_price' => 3000,
            'duration_minutes' => 90,
            'rating_avg' => 4.8,
            'rating_count' => 10,
            'enrollment_count' => 100,
            'level' => Course::LEVEL_BEGINNER,
        ]);
        $designCourse = $this->makeCourse($instructor, $design, 'Design 101', 'design-101', [
            'price' => 0,
            'compare_at_price' => null,
            'duration_minutes' => 40,
            'rating_avg' => 3.2,
            'rating_count' => 3,
            'enrollment_count' => 5,
            'level' => Course::LEVEL_ADVANCED,
        ]);
        $this->makeCourse($instructor, $programming, 'Hidden Draft', 'hidden-draft', [
            'status' => Course::STATUS_DRAFT,
            'published_at' => null,
        ]);

        $this->get('/courses')
            ->assertOk()
            ->assertViewIs('frontend.pages.courses')
            ->assertSee('Laravel Basics')
            ->assertSee('Design 101')
            ->assertDontSee('Hidden Draft')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 2);

        $this->get('/courses?q=Laravel')
            ->assertOk()
            ->assertSee('Laravel Basics')
            ->assertDontSee('Design 101')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1);

        $this->get('/courses?category=programming')
            ->assertOk()
            ->assertSee('Laravel Basics')
            ->assertDontSee('Design 101')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1 && $courses->first()->is($laravel));

        $this->get('/courses?level=advanced')
            ->assertOk()
            ->assertSee('Design 101')
            ->assertDontSee('Laravel Basics')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1 && $courses->first()->is($designCourse));

        $this->get('/courses?price=free')
            ->assertOk()
            ->assertSee('Design 101')
            ->assertDontSee('Laravel Basics')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1);

        $this->get('/courses?price=paid')
            ->assertOk()
            ->assertSee('Laravel Basics')
            ->assertDontSee('Design 101')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1);

        $this->get('/courses?rating=4')
            ->assertOk()
            ->assertSee('Laravel Basics')
            ->assertDontSee('Design 101')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1);

        $this->get('/courses?duration=short')
            ->assertOk()
            ->assertSee('Design 101')
            ->assertDontSee('Laravel Basics')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1);

        $this->get('/courses?sort=price_asc')
            ->assertOk()
            ->assertViewHas('courses', fn ($courses) => $courses->first()->is($designCourse));

        $this->get('/courses?sort=price_desc')
            ->assertOk()
            ->assertViewHas('courses', fn ($courses) => $courses->first()->is($laravel));

        $this->get('/courses?sort=rating')
            ->assertOk()
            ->assertViewHas('courses', fn ($courses) => $courses->first()->is($laravel));
    }

    public function test_course_catalogue_includes_child_category_courses_and_shows_empty_state(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Jane Doe'], ['slug' => 'jane-doe']);
        $programming = $this->makeCategory('Programming', 'programming');
        $child = $this->makeCategory('Laravel', 'laravel', ['parent_id' => $programming->getKey()]);
        $other = $this->makeCategory('Design', 'design');

        $parentCourse = $this->makeCourse($instructor, $programming, 'PHP Basics', 'php-basics');
        $childCourse = $this->makeCourse($instructor, $child, 'Laravel Deep Dive', 'laravel-deep-dive');
        $otherCourse = $this->makeCourse($instructor, $other, 'Design 101', 'design-101');

        $this->get('/categories/programming')
            ->assertOk()
            ->assertViewIs('frontend.pages.category')
            ->assertSee('Programming')
            ->assertSee('PHP Basics')
            ->assertSee('Laravel Deep Dive')
            ->assertDontSee('Design 101')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 2);

        $this->get('/categories/laravel')
            ->assertOk()
            ->assertSee('Laravel Deep Dive')
            ->assertDontSee('PHP Basics')
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1 && $courses->first()->is($childCourse));

        $inactive = $this->makeCategory('Hidden', 'hidden', ['is_active' => false]);
        $this->makeCourse($instructor, $inactive, 'Secret Course', 'secret-course');

        $this->get('/categories/hidden')->assertNotFound();

        $this->get('/courses?q=zzz-nothing')
            ->assertOk()
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 0)
            ->assertSee(__('frontend.empty_courses_title'))
            ->assertSee('Programming');
    }

    public function test_course_detail_shows_curriculum_reviews_qa_and_structured_data(): void
    {
        Setting::set('lms_refund_policy_text', 'Custom refund policy text for testing.');

        $instructor = $this->makeInstructor(['name' => 'Jane Doe'], [
            'display_name' => 'Jane Doe',
            'slug' => 'jane-doe',
            'headline' => 'Senior product designer',
        ]);
        $student = $this->makeUser(['name' => 'Alex Student']);
        $category = $this->makeCategory('Programming', 'programming');

        $course = $this->makeCourse($instructor, $category, 'Laravel Basics', 'laravel-basics', [
            'price' => 1999,
            'compare_at_price' => 2999,
            'requirements' => 'Basic HTML helps',
            'audience' => 'Developers and makers',
            'objectives' => ['Build web apps', 'Deploy to production'],
            'intro_video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'rating_avg' => 4.5,
            'rating_count' => 2,
            'enrollment_count' => 42,
        ], [
            'description' => '<p>Full description for Laravel Basics</p>',
            'meta_title' => 'Laravel Basics meta',
            'meta_description' => 'Meta description for Laravel Basics',
        ]);

        $related = $this->makeCourse($instructor, $category, 'Laravel Advanced', 'laravel-advanced');

        $chapter = $this->makeChapter($course, 'Getting started');
        $this->makeLesson($course, $chapter, 'Welcome lesson', 0, true);
        $this->makeLesson($course, $chapter, 'Locked lesson', 1, false);

        Review::query()->create([
            'course_id' => $course->getKey(),
            'user_id' => $student->getKey(),
            'rating' => 5,
            'title' => 'Great course',
            'comment' => 'Great course comment',
            'status' => Review::STATUS_APPROVED,
            'is_verified' => true,
        ]);

        Review::query()->create([
            'course_id' => $course->getKey(),
            'user_id' => $this->makeUser()->getKey(),
            'rating' => 1,
            'title' => 'Hidden pending review',
            'comment' => 'Hidden pending comment',
            'status' => Review::STATUS_PENDING,
        ]);

        $question = LessonQuestion::query()->create([
            'course_id' => $course->getKey(),
            'lesson_id' => $chapter->lessons()->first()->getKey(),
            'user_id' => $student->getKey(),
            'title' => 'How do I start?',
            'body' => 'Where should I begin?',
            'status' => LessonQuestion::STATUS_PUBLISHED,
        ]);

        LessonAnswer::query()->create([
            'question_id' => $question->getKey(),
            'user_id' => $instructor->user_id,
            'body' => 'Start with the welcome lesson.',
            'is_accepted' => true,
            'status' => LessonAnswer::STATUS_PUBLISHED,
        ]);

        $response = $this->get('/courses/laravel-basics')
            ->assertOk()
            ->assertViewIs('frontend.pages.course')
            ->assertSee('Laravel Basics')
            ->assertSee('Short description for Laravel Basics')
            ->assertSee('Full description for Laravel Basics', false)
            ->assertSee('Getting started')
            ->assertSee('Welcome lesson')
            ->assertSee('Locked lesson')
            ->assertSee(__('frontend.free_preview'))
            ->assertSee(__('frontend.locked'))
            ->assertSee('data-course-tabs', false)
            ->assertSee('data-course-tablist', false)
            ->assertSee('data-course-tabs-prev', false)
            ->assertSee('data-course-tabs-next', false)
            ->assertSee('course-tab-fade-right', false)
            ->assertSee('aria-label="'.__('frontend.course_tabs_scroll_right').'"', false)
            ->assertSee(__('frontend.what_you_will_learn'))
            ->assertSee('Build web apps')
            ->assertSee('Developers and makers')
            ->assertSee('Jane Doe')
            ->assertSee('Great course')
            ->assertSee('Great course comment')
            ->assertDontSee('Hidden pending review')
            ->assertDontSee('Hidden pending comment')
            ->assertSee('How do I start?')
            ->assertSee('Start with the welcome lesson.')
            ->assertSee('Laravel Advanced')
            ->assertSee('Custom refund policy text for testing.')
            ->assertSee(__('frontend.related_courses'))
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Course"', false)
            ->assertSee('youtube.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('rel="canonical"', false)
            ->assertViewHas('course', fn ($c) => $c->is($course))
            ->assertViewHas('hasAccess', false);

        if (Route::has('frontend.cart.items.store')) {
            $response->assertSee('action="'.lms_route('cart.items.store').'"', false)
                ->assertSee('name="item_type" value="course"', false)
                ->assertSee('name="item_id" value="'.$course->getKey().'"', false);
        }
    }

    public function test_course_detail_renders_for_instructor_without_profile(): void
    {
        $user = $this->makeUser(['name' => 'Solo Instructor']);
        $category = $this->makeCategory('Business', 'business');

        $course = Course::query()->create([
            'instructor_id' => $user->getKey(),
            'category_id' => $category->getKey(),
            'status' => Course::STATUS_PUBLISHED,
            'published_at' => now(),
            'price' => 0,
            'level' => Course::LEVEL_ALL,
            'language' => 'en',
            'duration_minutes' => 30,
        ]);
        $course->translations()->create([
            'locale' => 'en',
            'name' => 'Free Intro',
            'slug' => 'free-intro',
            'short_description' => 'A short free intro',
        ]);

        $this->get('/courses/free-intro')
            ->assertOk()
            ->assertViewIs('frontend.pages.course')
            ->assertSee('Free Intro')
            ->assertSee('Solo Instructor')
            ->assertSee(__('frontend.free'));
    }

    public function test_enrolled_student_sees_unlocked_lessons_and_progress(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Jane Doe'], ['slug' => 'jane-doe']);
        $student = $this->makeUser(['name' => 'Alex Student']);

        $course = $this->makeCourse($instructor, null, 'Enrolled Course', 'enrolled-course');
        $chapter = $this->makeChapter($course, 'Chapter one');
        $lesson = $this->makeLesson($course, $chapter, 'First lesson', 0, false);
        $this->makeLesson($course, $chapter, 'Second lesson', 1, false);

        $enrollment = new Enrollment;
        $enrollment->fill([
            'course_id' => $course->getKey(),
            'source' => Enrollment::SOURCE_ADMIN,
            'status' => Enrollment::STATUS_ACTIVE,
            'granted_at' => now(),
        ]);
        $enrollment->user_id = $student->getKey();
        $enrollment->save();

        $progress = new CourseProgress;
        $progress->fill([
            'course_id' => $course->getKey(),
            'progress_percent' => 40,
            'last_lesson_id' => $lesson->getKey(),
        ]);
        $progress->user_id = $student->getKey();
        $progress->save();

        $this->actingAs($student, 'web')
            ->get('/courses/enrolled-course')
            ->assertOk()
            ->assertSee(__('frontend.enrolled'))
            ->assertSee(__('frontend.progress'))
            ->assertSee('40%')
            ->assertSee(__('frontend.unlocked'))
            ->assertViewHas('hasAccess', true);
    }

    public function test_draft_or_future_course_is_not_publicly_visible(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Jane Doe'], ['slug' => 'jane-doe']);

        $this->makeCourse($instructor, null, 'Draft Course', 'draft-course', [
            'status' => Course::STATUS_DRAFT,
            'published_at' => null,
        ]);
        $this->makeCourse($instructor, null, 'Future Course', 'future-course', [
            'status' => Course::STATUS_PUBLISHED,
            'published_at' => now()->addDay(),
        ]);

        $this->get('/courses/draft-course')->assertNotFound();
        $this->get('/courses/future-course')->assertNotFound();
    }

    public function test_instructors_index_and_profile_pages_show_only_approved_instructors(): void
    {
        $jane = $this->makeInstructor(['name' => 'Jane Doe'], [
            'display_name' => 'Jane Doe',
            'slug' => 'jane-doe',
            'headline' => 'Senior product designer',
        ]);
        $this->makeInstructor(['name' => 'John Hidden'], [
            'display_name' => 'John Hidden',
            'slug' => 'john-hidden',
            'status' => InstructorProfile::STATUS_REJECTED,
        ]);

        $category = $this->makeCategory('Design', 'design');
        $course = $this->makeCourse($jane, $category, 'Product Design Pro', 'product-design-pro', [
            'enrollment_count' => 150,
            'rating_avg' => 4.9,
            'rating_count' => 30,
        ]);

        $this->get('/instructors')
            ->assertOk()
            ->assertViewIs('frontend.pages.instructors')
            ->assertSee('Jane Doe')
            ->assertDontSee('John Hidden')
            ->assertViewHas('instructors', fn ($instructors) => $instructors->total() === 1 && $instructors->first()->is($jane));

        $this->get('/instructors/jane-doe')
            ->assertOk()
            ->assertViewIs('frontend.pages.instructor')
            ->assertSee('Jane Doe')
            ->assertSee('Senior product designer')
            ->assertSee('Product Design Pro')
            ->assertSee(__('frontend.instructor_verified'))
            ->assertViewHas('instructor', fn ($profile) => $profile->is($jane))
            ->assertViewHas('courses', fn ($courses) => $courses->total() === 1 && $courses->first()->is($course));

        $this->get('/instructors/john-hidden')->assertNotFound();
        $this->get('/instructors/does-not-exist')->assertNotFound();
    }

    public function test_instructor_stats_weight_ratings_by_review_count(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Alex Morgan'], [
            'display_name' => 'Alex Morgan',
            'slug' => 'alex-morgan',
        ]);

        $category = $this->makeCategory('Development', 'development');

        $this->makeCourse($instructor, $category, 'Rated Course', 'rated-course', [
            'rating_avg' => 4.5,
            'rating_count' => 2,
        ]);
        $this->makeCourse($instructor, $category, 'Unrated Course', 'unrated-course', [
            'rating_avg' => 0,
            'rating_count' => 0,
        ]);
        $this->makeCourse($instructor, $category, 'Perfect Course', 'perfect-course', [
            'rating_avg' => 5,
            'rating_count' => 1,
        ]);

        $stats = app(BlockData::class)->instructorStats([(string) $instructor->user_id]);

        $this->assertSame(3, $stats[(string) $instructor->user_id]['courses']);
        $this->assertSame(4.67, $stats[(string) $instructor->user_id]['rating']);
        $this->assertSame(3, $stats[(string) $instructor->user_id]['rating_count']);

        $this->get('/instructors')
            ->assertOk()
            ->assertSee('4.7')
            ->assertSee('(3)');

        $this->get('/instructors/alex-morgan')
            ->assertOk()
            ->assertSee('4.7')
            ->assertSee('(3)');
    }

    public function test_pricing_shows_active_subscription_plans(): void
    {
        $active = SubscriptionPlan::query()->create([
            'is_active' => true,
            'price' => 999,
            'billing_interval' => SubscriptionPlan::INTERVAL_MONTH,
            'interval_count' => 1,
            'is_all_courses' => true,
            'community_access' => true,
            'features' => ['HD streaming', 'Study guides'],
            'position' => 0,
        ]);
        $active->translations()->create([
            'locale' => 'en',
            'name' => 'Monthly All Access',
            'slug' => 'monthly-all-access',
            'description' => 'Everything unlocked monthly.',
        ]);

        $inactive = SubscriptionPlan::query()->create([
            'is_active' => false,
            'price' => 499,
            'billing_interval' => SubscriptionPlan::INTERVAL_YEAR,
            'interval_count' => 1,
            'is_all_courses' => false,
            'community_access' => false,
            'position' => 1,
        ]);
        $inactive->translations()->create([
            'locale' => 'en',
            'name' => 'Hidden Plan',
            'slug' => 'hidden-plan',
            'description' => 'Should not appear.',
        ]);

        $this->get('/pricing')
            ->assertOk()
            ->assertViewIs('frontend.pages.pricing')
            ->assertSee('Monthly All Access')
            ->assertSee('Everything unlocked monthly.')
            ->assertSee(lms_money(999))
            ->assertSee('HD streaming')
            ->assertSee(__('frontend.pricing_all_courses'))
            ->assertDontSee('Hidden Plan')
            ->assertSee(__('frontend.pricing_faq_title'))
            ->assertViewHas('plans', fn ($plans) => $plans->count() === 1 && $plans->first()->is($active));
    }

    public function test_pricing_shows_fallback_when_no_plans_exist(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertViewIs('frontend.pages.pricing')
            ->assertSee(__('frontend.pricing_no_plans_title'))
            ->assertSee(__('frontend.pricing_no_plans_description'))
            ->assertSee(__('frontend.pricing_browse_courses'));
    }

    public function test_certificate_verification_shows_valid_revoked_and_not_found_states(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Jane Doe'], ['display_name' => 'Jane Doe', 'slug' => 'jane-doe']);
        $student = $this->makeUser(['name' => 'Alex Student']);
        $category = $this->makeCategory('Programming', 'programming');
        $course = $this->makeCourse($instructor, $category, 'Laravel Basics', 'laravel-basics');

        $validCertificate = Certificate::query()->create([
            'user_id' => $student->getKey(),
            'course_id' => $course->getKey(),
            'certificate_number' => 'CERT-2026-0001',
            'issued_at' => now()->subDay(),
        ]);

        $revokedUser = $this->makeUser(['name' => 'Revoked Holder']);
        $revokedCourse = $this->makeCourse($instructor, $category, 'Removed Course', 'removed-course');

        $revokedCertificate = Certificate::query()->create([
            'user_id' => $revokedUser->getKey(),
            'course_id' => $revokedCourse->getKey(),
            'certificate_number' => 'CERT-REVOKED',
            'issued_at' => now()->subMonth(),
            'revoked_at' => now(),
            'revoked_reason' => 'Issued in error',
        ]);

        $this->get('/certificates/verify')
            ->assertOk()
            ->assertViewIs('frontend.pages.certificate-verify')
            ->assertSee(__('frontend.certificate_code_label'))
            ->assertSee('name="code"', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get('/certificates/verify?code=CERT-2026-0001')
            ->assertOk()
            ->assertSee(__('frontend.certificate_valid'))
            ->assertSee('CERT-2026-0001')
            ->assertViewHas('valid', true);

        $this->get('/certificates/verify/CERT-2026-0001')
            ->assertOk()
            ->assertSee(__('frontend.certificate_valid'))
            ->assertSee('CERT-2026-0001')
            ->assertSee('Alex Student')
            ->assertSee('Laravel Basics')
            ->assertSee('Jane Doe')
            ->assertSee($validCertificate->issued_at->format('M j, Y'))
            ->assertViewHas('valid', true);

        $this->get('/certificates/verify/CERT-REVOKED')
            ->assertOk()
            ->assertSee(__('frontend.certificate_revoked'))
            ->assertSee('Issued in error')
            ->assertSee('CERT-REVOKED')
            ->assertSee($revokedCertificate->revoked_at->format('M j, Y'))
            ->assertViewHas('valid', false);

        $this->get('/certificates/verify/CERT-UNKNOWN')
            ->assertOk()
            ->assertSee(__('frontend.certificate_not_found'))
            ->assertSee(__('frontend.certificate_not_found_description'))
            ->assertViewHas('found', false);
    }

    public function test_blog_index_and_blog_category_pages_list_published_posts(): void
    {
        $post = Post::factory()->create();
        $post->translations()->updateOrCreate(
            ['locale' => 'en'],
            [
                'locale' => 'en',
                'title' => 'Learning with focus',
                'slug' => 'learning-with-focus',
                'description' => 'How to stay consistent.',
                'content' => '<p>Blog body</p>',
            ]
        );

        $category = \Digbly\Core\Blog\Models\Category::factory()->create();
        $category->translations()->updateOrCreate(
            ['locale' => 'en'],
            [
                'locale' => 'en',
                'name' => 'Study tips',
                'slug' => 'study-tips',
                'description' => 'Tips for learners',
            ]
        );
        $post->categories()->sync([$category->getKey()]);

        $draft = Post::factory()->create(['status' => PostStatus::Draft]);
        $draft->translations()->updateOrCreate(
            ['locale' => 'en'],
            [
                'locale' => 'en',
                'title' => 'Draft article',
                'slug' => 'draft-article',
                'content' => '<p>Hidden</p>',
            ]
        );

        $this->get('/blog')
            ->assertOk()
            ->assertViewIs('frontend.pages.blog-index')
            ->assertSee('Learning with focus')
            ->assertSee('Study tips')
            ->assertDontSee('Draft article')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 1);

        $this->get('/blog/categories/study-tips')
            ->assertOk()
            ->assertViewIs('frontend.pages.category-blog')
            ->assertSee('Study tips')
            ->assertSee('Learning with focus')
            ->assertDontSee('Draft article')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 1);
    }

    public function test_auth_pages_use_course_market_layout_and_core_actions(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('action="'.route('login.attempt').'"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee(__('frontend.auth_login_submit'))
            ->assertSee(route('register'));

        $this->get('/register')
            ->assertOk()
            ->assertSee('action="'.route('register').'"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee(__('frontend.auth_register_submit'));

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('action="'.route('password.email').'"', false)
            ->assertSee(__('frontend.auth_forgot_submit'));

        $this->get('/reset-password/sample-token')
            ->assertOk()
            ->assertSee('action="'.route('password.update').'"', false)
            ->assertSee('name="token"', false)
            ->assertSee(__('frontend.auth_reset_submit'));
    }

    public function test_home_renders_a_single_newsletter_form_and_a_distinct_learning_cta(): void
    {
        $response = $this->get('/')->assertOk();
        $html = $response->getContent();

        $response
            ->assertSee('id="newsletter-email"', false)
            ->assertDontSee('id="block-newsletter-email"', false)
            ->assertSee(__('frontend.block_newsletter_title'))
            ->assertSee(__('frontend.block_newsletter_cta_blog'))
            ->assertSee(__('frontend.block_newsletter_cta_courses'));

        $this->assertSame(1, substr_count($html, 'name="email"'));
        $this->assertSame(1, substr_count($html, 'action="'.route('frontend.newsletter.subscribe').'"'));
    }

    public function test_demo_seed_command_is_idempotent(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->artisan('demo:seed')->assertSuccessful();
        $this->artisan('demo:seed')->assertSuccessful();

        $this->get('/')
            ->assertOk()
            ->assertSee('Course Market')
            ->assertSee('Learn new skills with courses you will actually finish')
            ->assertSee('href="'.home_url('courses').'"', false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('About us')
            ->assertSee('Practical learning for real careers')
            ->assertSee('For instructors');

        $this->get('/contact')
            ->assertOk()
            ->assertSee('How can we help?')
            ->assertSee(__('frontend.contact_details_title'))
            ->assertSee('hello@coursemarket.test')
            ->assertSee('+1 (555) 010-2030')
            ->assertSee('123 Learning Way, Suite 400, San Francisco, CA')
            ->assertSee('mailto:hello@coursemarket.test', false)
            ->assertSee('tel:+15550102030', false);

        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');

        $this->get('/vi')
            ->assertOk()
            ->assertSee('Học kỹ năng mới');

        $this->get('/vi/about')
            ->assertOk()
            ->assertSee('Học thực tế cho công việc thực tế');

        $this->get('/vi/contact')
            ->assertOk()
            ->assertSee('Chúng tôi có thể giúp gì cho bạn?')
            ->assertSee(__('frontend.contact_details_title', [], 'vi'));
    }

    public function test_portal_layout_renders_area_sidebar_and_user_chip(): void
    {
        $student = $this->makeUser(['name' => 'Alex Student', 'email' => 'alex@example.com']);

        $this->actingAs($student, 'web')
            ->view('frontend.portal-layout', ['portalArea' => 'student'])
            ->assertSee(__('frontend.portal_student_area'))
            ->assertSee('Alex Student')
            ->assertSee('alex@example.com')
            ->assertSee(__('frontend.sidebar_my_courses'))
            ->assertSee(__('frontend.sidebar_ai_tutor'));
    }

    public function test_portal_sidebars_render_links_for_student_and_instructor_areas(): void
    {
        $student = $this->makeUser(['name' => 'Alex Student']);

        $this->view('frontend.student.partials.sidebar', [
            'messages' => trans('frontend'),
            'authUser' => $student,
        ])
            ->assertSee(__('frontend.sidebar_my_courses'))
            ->assertSee(__('frontend.sidebar_certificates'))
            ->assertSee(__('frontend.sidebar_ai_tutor'))
            ->assertSee(PublicRoute::url('student.courses.index', [], 'student/courses'), false);

        $this->view('frontend.instructor.partials.sidebar', [
            'messages' => trans('frontend'),
            'authUser' => $student,
            'authInstructorProfile' => null,
        ])
            ->assertSee(__('frontend.sidebar_courses'))
            ->assertSee(__('frontend.sidebar_payouts'))
            ->assertSee(__('frontend.sidebar_ai_assistant'))
            ->assertSee(__('frontend.sidebar_become_instructor'))
            ->assertSee(PublicRoute::url('instructor.courses.index', [], 'instructor/courses'), false)
            ->assertSee(PublicRoute::url('instructor.apply', [], 'instructor/apply'), false);
    }

    public function test_search_title_escapes_quotes_once(): void
    {
        $this->get('/search?q=laravel')
            ->assertOk()
            ->assertSee('<title>Search results for &quot;laravel&quot;</title>', false)
            ->assertDontSee('&amp;quot;', false);
    }

    public function test_instructors_and_counts_use_grammatically_correct_labels(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Jane Doe'], [
            'display_name' => 'Jane Doe',
            'slug' => 'jane-doe',
        ]);
        $category = $this->makeCategory('Design', 'design');
        $this->makeCourse($instructor, $category, 'Product Design Pro', 'product-design-pro');

        $this->get('/instructors')
            ->assertOk()
            ->assertSee('1 instructor found')
            ->assertDontSee('1 courses found');

        $this->get('/search?q=Product')
            ->assertOk()
            ->assertSee('1 course')
            ->assertDontSee('1 courses');

        $this->get('/courses')
            ->assertOk()
            ->assertSee('1 course found')
            ->assertDontSee('1 courses found');
    }

    public function test_pricing_plan_features_skip_bullets_already_generated_from_plan_flags(): void
    {
        $plan = SubscriptionPlan::query()->create([
            'is_active' => true,
            'price' => 999,
            'billing_interval' => SubscriptionPlan::INTERVAL_MONTH,
            'interval_count' => 1,
            'is_all_courses' => true,
            'community_access' => true,
            'features' => ['Unlimited access to every course', 'Member community', 'HD streaming', 'Cancel anytime'],
            'position' => 0,
        ]);
        $plan->translations()->create([
            'locale' => 'en',
            'name' => 'Monthly All Access',
            'slug' => 'monthly-all-access',
            'description' => 'Everything unlocked monthly.',
        ]);

        $this->get('/pricing')
            ->assertOk()
            ->assertSee('HD streaming')
            ->assertSee('Cancel anytime')
            ->assertViewHas('planFeatures', fn (array $features): bool => $features[(string) $plan->getKey()] === ['HD streaming', 'Cancel anytime']);
    }
}
