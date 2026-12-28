<?php

namespace Tests\Feature\Frontend;

use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\ThemeSidebar;
use Digbly\Core\Support\SidebarRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DefaultWidgetRenderTest extends TestCase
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

    protected function makePost(string $title, string $slug, ?Carbon $createdAt = null): Post
    {
        $post = Post::factory()->create($createdAt ? ['created_at' => $createdAt, 'updated_at' => $createdAt] : []);

        $post->translations()->updateOrCreate(
            ['locale' => 'en'],
            ['locale' => 'en', 'title' => $title, 'slug' => $slug, 'content' => '<p>Body</p>']
        );

        return $post;
    }

    protected function configureWidget(string $label, array $data = []): ThemeSidebar
    {
        $item = ThemeSidebar::create([
            'sidebar' => 'sidebar',
            'widget' => 'recent-posts',
            'data' => $data,
            'display_order' => 1,
        ]);

        $item->translations()->create(['locale' => 'en', 'label' => $label]);

        return $item;
    }

    public function test_default_widgets_are_registered_for_the_sidebar(): void
    {
        $this->makePost('Default article', 'default-article');

        $payload = app(SidebarRenderer::class)->payload('sidebar');

        $this->assertCount(4, $payload);
        $this->assertSame(['categories', 'featured-courses', 'recent-posts', 'popular-posts'], array_column($payload, 'key'));
        $this->assertSame(__('frontend.widget_categories'), $payload[0]['label']);
        $this->assertSame(__('frontend.widget_featured_courses'), $payload[1]['label']);
        $this->assertSame(__('frontend.widget_recent_posts'), $payload[2]['label']);
        $this->assertSame(__('frontend.widget_popular_posts'), $payload[3]['label']);
        $this->assertCount(1, $payload[2]['data']['posts']);
        $this->assertSame('Default article', $payload[2]['data']['posts'][0]['title']);
    }

    public function test_configured_widgets_replace_defaults_in_the_sidebar_payload(): void
    {
        $this->configureWidget('Fresh news', ['limit' => 2]);

        $this->makePost('Older article', 'older-article', now()->subMinute());
        $this->makePost('Newest article', 'newest-article', now());

        $payload = app(SidebarRenderer::class)->payload('sidebar');

        $this->assertCount(1, $payload);
        $this->assertSame('Fresh news', $payload[0]['label']);
        $this->assertCount(2, $payload[0]['data']['posts']);
        $this->assertSame('Newest article', $payload[0]['data']['posts'][0]['title']);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertViewHas('template.key', 'landing')
            ->assertViewHas('sidebarWidgets', fn ($widgets) => count($widgets) === 1)
            ->assertViewHas('sidebarWidgets.0.label', 'Fresh news')
            ->assertViewHas('sidebarWidgets.0.data.posts', fn ($posts) => count($posts) === 2);
    }

    public function test_home_falls_back_to_default_lms_blocks_when_no_home_page_is_configured(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertViewHas('template.key', 'landing')
            ->assertViewHas('blocks.content', fn (array $blocks) => count($blocks) >= 6
                && collect($blocks)->pluck('key')->contains('courses_bestselling'));
    }
}
