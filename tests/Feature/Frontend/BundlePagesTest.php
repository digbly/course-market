<?php

namespace Tests\Feature\Frontend;

use App\Support\Lms\PublicRoute;
use App\Support\NavigationData;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Lesson;
use Tests\TestCase;

class BundlePagesTest extends TestCase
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

    protected function makeInstructor(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['name' => 'Jane Doe'], $attributes));
    }

    protected function makeCourse(User $instructor, string $name, string $slug, array $attributes = []): Course
    {
        $course = Course::query()->create(array_merge([
            'instructor_id' => $instructor->getKey(),
            'status' => Course::STATUS_PUBLISHED,
            'published_at' => now(),
            'level' => Course::LEVEL_BEGINNER,
            'language' => 'en',
            'price' => 2999,
            'compare_at_price' => 3999,
            'duration_minutes' => 90,
            'rating_avg' => 4.6,
            'rating_count' => 12,
            'enrollment_count' => 80,
        ], $attributes));

        $course->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => $slug,
            'short_description' => 'Short description for '.$name,
            'description' => '<p>Full description for '.$name.'</p>',
        ]);

        return $course->load('translations');
    }

    protected function makeLesson(Course $course, string $title = 'First lesson'): Lesson
    {
        $lesson = Lesson::query()->create([
            'course_id' => $course->getKey(),
            'chapter_id' => null,
            'type' => 'video',
            'position' => 0,
            'is_published' => true,
            'is_free_preview' => false,
            'duration_seconds' => 900,
        ]);

        $lesson->translations()->create(['locale' => 'en', 'title' => $title]);

        return $lesson;
    }

    protected function makeBundle(string $name, string $slug, array $attributes = [], array $translation = []): Bundle
    {
        $bundle = Bundle::query()->create(array_merge([
            'status' => Bundle::STATUS_PUBLISHED,
            'price' => 6000,
            'compare_at_price' => 8000,
            'position' => 0,
        ], $attributes));

        $bundle->translations()->create(array_merge([
            'locale' => 'en',
            'name' => $name,
            'slug' => $slug,
            'description' => '<p>Description for '.$name.'</p>',
            'meta_title' => $name.' meta',
            'meta_description' => 'Meta description for '.$name,
        ], $translation));

        return $bundle->load('translations');
    }

    public function test_bundles_index_lists_only_published_bundles_and_supports_search(): void
    {
        $instructor = $this->makeInstructor();
        $courseA = $this->makeCourse($instructor, 'Laravel Foundations', 'laravel-foundations');
        $courseB = $this->makeCourse($instructor, 'Vue Essentials', 'vue-essentials');

        $webBundle = $this->makeBundle('Web Development Bundle', 'web-development-bundle', ['position' => 1]);
        $webBundle->courses()->attach([$courseA->getKey(), $courseB->getKey()]);

        $designBundle = $this->makeBundle('Design Bundle', 'design-bundle', [
            'price' => 4000,
            'compare_at_price' => 5000,
            'position' => 2,
        ]);

        $this->makeBundle('Draft Bundle', 'draft-bundle', [
            'status' => Bundle::STATUS_DRAFT,
            'position' => 3,
        ]);

        $this->get('/bundles')
            ->assertOk()
            ->assertViewIs('frontend.pages.bundles')
            ->assertSee('Web Development Bundle')
            ->assertSee('Design Bundle')
            ->assertSee('Laravel Foundations')
            ->assertDontSee('Draft Bundle')
            ->assertViewHas('bundles', fn ($bundles) => $bundles->total() === 2)
            ->assertViewHas('canonical', PublicRoute::url('bundles.index', [], 'bundles'));

        $this->get('/bundles?q=Web')
            ->assertOk()
            ->assertSee('Web Development Bundle')
            ->assertDontSee('Design Bundle')
            ->assertViewHas('bundles', fn ($bundles) => $bundles->total() === 1 && $bundles->first()->is($webBundle));

        $this->get('/bundles?q=nothing-matches')
            ->assertOk()
            ->assertSee(__('frontend.search_empty_title', ['query' => 'nothing-matches']))
            ->assertViewHas('bundles', fn ($bundles) => $bundles->total() === 0);

        $this->assertSame(2, Bundle::query()->published()->count());
        $this->assertNotNull($designBundle->getKey());
    }

    public function test_bundles_index_shows_empty_state_when_no_bundles_exist(): void
    {
        $this->get('/bundles')
            ->assertOk()
            ->assertViewIs('frontend.pages.bundles')
            ->assertSee(__('frontend.bundles_empty_title'))
            ->assertSee(__('frontend.bundles_empty_description'))
            ->assertSee(__('frontend.bundles_browse_courses'))
            ->assertViewHas('bundles', fn ($bundles) => $bundles->total() === 0);
    }

    public function test_bundle_detail_shows_included_courses_price_savings_cart_form_and_schema(): void
    {
        $instructor = $this->makeInstructor(['name' => 'Jane Doe']);
        $publishedCourse = $this->makeCourse($instructor, 'Laravel Foundations', 'laravel-foundations', [
            'duration_minutes' => 90,
        ]);
        $this->makeLesson($publishedCourse, 'Welcome to Laravel');
        $this->makeLesson($publishedCourse, 'Routing basics');

        $draftCourse = $this->makeCourse($instructor, 'Draft Included Course', 'draft-included-course', [
            'status' => Course::STATUS_DRAFT,
            'published_at' => null,
        ]);

        $bundle = $this->makeBundle('Web Development Bundle', 'web-development-bundle', [
            'price' => 6000,
            'compare_at_price' => 8000,
            'position' => 1,
        ], [
            'description' => '<p>Learn web development from scratch.</p>',
            'meta_title' => 'Web Development Bundle meta',
            'meta_description' => 'Web Development Bundle meta description',
        ]);
        $bundle->courses()->attach([$publishedCourse->getKey(), $draftCourse->getKey()]);

        $this->makeBundle('Design Bundle', 'design-bundle', ['price' => 4000, 'compare_at_price' => 5000, 'position' => 2]);

        $response = $this->get('/bundles/web-development-bundle')
            ->assertOk()
            ->assertViewIs('frontend.pages.bundle')
            ->assertSee('Web Development Bundle')
            ->assertSee('Learn web development from scratch.')
            ->assertSee('Laravel Foundations')
            ->assertDontSee('Draft Included Course')
            ->assertSee(lms_money(6000))
            ->assertSee(lms_money(8000))
            ->assertSee(lms_money(2000))
            ->assertSee('25%')
            ->assertSee(__('frontend.bundles_add_to_cart'))
            ->assertSee('Design Bundle')
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"price":"60.00"', false)
            ->assertSee('<title>Web Development Bundle meta</title>', false)
            ->assertSee('<meta name="description" content="Web Development Bundle meta description">', false)
            ->assertSee('rel="canonical"', false)
            ->assertViewHas('bundle', fn ($model) => $model->is($bundle))
            ->assertViewHas('includedCourses', fn ($courses) => $courses->count() === 1 && $courses->first()->is($publishedCourse))
            ->assertViewHas('coursesCount', 1)
            ->assertViewHas('lessonsCount', 2)
            ->assertViewHas('durationMinutes', 90)
            ->assertViewHas('price', 6000)
            ->assertViewHas('compareAt', 8000)
            ->assertViewHas('savingsAmount', 2000)
            ->assertViewHas('savingsPercent', 25);

        $response->assertSee('action="'.lms_route('cart.items.store').'"', false)
            ->assertSee('name="item_type" value="bundle"', false)
            ->assertSee('name="item_id" value="'.$bundle->getKey().'"', false);
    }

    public function test_draft_or_unknown_bundle_is_not_publicly_visible(): void
    {
        $this->makeBundle('Draft Bundle', 'draft-bundle', ['status' => Bundle::STATUS_DRAFT]);

        $this->get('/bundles/draft-bundle')->assertNotFound();
        $this->get('/bundles/does-not-exist')->assertNotFound();
    }

    public function test_bundle_detail_handles_no_included_courses_empty_state(): void
    {
        $bundle = $this->makeBundle('Empty Bundle', 'empty-bundle', [
            'price' => 0,
            'compare_at_price' => null,
        ]);

        $this->get('/bundles/empty-bundle')
            ->assertOk()
            ->assertViewIs('frontend.pages.bundle')
            ->assertSee('Empty Bundle')
            ->assertSee(__('frontend.free'))
            ->assertSee(__('frontend.bundles_empty_courses_title'))
            ->assertViewHas('includedCourses', fn ($courses) => $courses->isEmpty())
            ->assertViewHas('savingsAmount', 0)
            ->assertViewHas('savingsPercent', 0)
            ->assertViewHas('bundle', fn ($model) => $model->is($bundle));
    }

    public function test_home_fallback_includes_bundles_block(): void
    {
        $instructor = $this->makeInstructor();
        $course = $this->makeCourse($instructor, 'Bundle Course', 'bundle-course');
        $bundle = $this->makeBundle('Starter Bundle', 'starter-bundle');
        $bundle->courses()->attach([$course->getKey()]);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertViewHas('blocks.content', fn (array $blocks) => collect($blocks)->pluck('key')->contains('bundles'))
            ->assertSee(__('frontend.block_bundles_title'))
            ->assertSee('Starter Bundle')
            ->assertSee(__('frontend.bundles_savings_badge', ['percent' => 25]));
    }

    public function test_home_bundles_block_can_be_configured_with_limit_resolver(): void
    {
        $instructor = $this->makeInstructor();
        $course = $this->makeCourse($instructor, 'Bundle Course', 'bundle-course');

        $first = $this->makeBundle('First Bundle', 'first-bundle', ['position' => 1]);
        $second = $this->makeBundle('Second Bundle', 'second-bundle', ['position' => 2]);
        $third = $this->makeBundle('Third Bundle', 'third-bundle', ['position' => 3]);
        $first->courses()->attach([$course->getKey()]);

        $page = Page::query()->create(['status' => 'published', 'template' => 'landing']);
        $page->translations()->create(['locale' => 'en', 'title' => 'Home', 'slug' => 'home']);

        $block = $page->blocks()->create([
            'block' => 'bundles',
            'container' => 'content',
            'display_order' => 1,
            'data' => ['title' => 'Featured bundles', 'description' => 'Save with bundles', 'limit' => 2],
        ]);
        $block->translations()->create(['locale' => 'en', 'label' => 'Bundles']);

        theme_setting()->set('home_page', $page->getKey());

        $this->get('/')
            ->assertOk()
            ->assertSee('Featured bundles')
            ->assertSee('Save with bundles')
            ->assertSee('First Bundle')
            ->assertSee('Second Bundle')
            ->assertDontSee('Third Bundle')
            ->assertViewHas('blocks.content.0.key', 'bundles')
            ->assertViewHas('blocks.content.0.data.bundles', fn ($bundles) => $bundles->count() === 2 && $bundles->pluck('id')->contains($first->getKey()) && $bundles->pluck('id')->contains($second->getKey()) && ! $bundles->pluck('id')->contains($third->getKey()));
    }

    public function test_home_bundles_block_shows_fallback_when_no_bundles_exist(): void
    {
        $page = Page::query()->create(['status' => 'published', 'template' => 'landing']);
        $page->translations()->create(['locale' => 'en', 'title' => 'Home', 'slug' => 'home']);

        $block = $page->blocks()->create([
            'block' => 'bundles',
            'container' => 'content',
            'display_order' => 1,
            'data' => ['limit' => 3],
        ]);
        $block->translations()->create(['locale' => 'en', 'label' => 'Bundles']);

        theme_setting()->set('home_page', $page->getKey());

        $this->get('/')
            ->assertOk()
            ->assertSee(__('frontend.block_bundles_title'))
            ->assertSee(__('frontend.block_empty_bundles_title'))
            ->assertSee(__('frontend.bundles_browse_courses'));
    }

    public function test_demo_seed_command_adds_bundles_block_and_menus_idempotently(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $instructor = $this->makeInstructor();
        $course = $this->makeCourse($instructor, 'Seeded Bundle Course', 'seeded-bundle-course');
        $bundle = $this->makeBundle('Seeded Bundle', 'seeded-bundle');
        $bundle->courses()->attach([$course->getKey()]);

        $this->artisan('demo:seed')->assertSuccessful();
        $this->artisan('demo:seed')->assertSuccessful();

        $page = Page::home();
        $this->assertNotNull($page);
        $this->assertSame(1, $page->blocks()->where('block', 'bundles')->count());

        $bundlesBlock = $page->blocks()->where('block', 'bundles')->first();
        $this->assertSame(3, (int) ($bundlesBlock->data['limit'] ?? 0));
        $this->assertSame('Bundles', $bundlesBlock->translate('en')?->label);
        $this->assertSame('Gói khóa học', $bundlesBlock->translate('vi')?->label);
        $this->assertSame('Học từ những người giỏi nhất', $page->blocks()->where('block', 'featured_instructors')->first()?->translate('vi')?->fields['title'] ?? null);

        $mainMenu = Menu::query()->where('name', 'Main Menu')->first();
        $this->assertNotNull($mainMenu);

        $bundleItems = $mainMenu->items()->where('link', '/bundles')->get();
        $this->assertCount(1, $bundleItems);
        $this->assertSame('Bundles', $bundleItems->first()->translate('en')?->label);
        $this->assertSame('Gói khóa học', $bundleItems->first()->translate('vi')?->label);

        $footerStudent = Menu::query()->where('name', 'Footer — Students')->first();
        $this->assertNotNull($footerStudent);
        $this->assertSame(1, $footerStudent->items()->where('link', '/bundles')->count());

        $primary = collect(app(NavigationData::class)->menu('primary'));
        $this->assertTrue($primary->contains(fn (array $item) => $item['url'] === '/bundles' && $item['label'] === 'Bundles'));

        $studentFooter = collect(app(NavigationData::class)->menu('footer_student'));
        $this->assertTrue($studentFooter->contains(fn (array $item) => $item['url'] === '/bundles' && $item['label'] === 'Bundles'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Save more with course bundles')
            ->assertSee('Seeded Bundle')
            ->assertSee('href="'.home_url('bundles').'"', false);

        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');
        app()->setLocale('vi');

        $this->get('/vi')
            ->assertOk()
            ->assertSee('Tiết kiệm hơn với gói khóa học')
            ->assertSee('Seeded Bundle');
    }
}
