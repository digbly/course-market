<?php

namespace Tests\Feature\Frontend;

use Digbly\Core\Blog\Enums\CommentStatus;
use Digbly\Core\Blog\Enums\PostStatus;
use Digbly\Core\Blog\Models\Category;
use Digbly\Core\Blog\Models\Comment;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendTest extends TestCase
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

    protected function makePost(array $translation = [], array $attributes = []): Post
    {
        $post = Post::factory()->create($attributes);

        $post->translations()->updateOrCreate(
            ['locale' => 'en'],
            array_merge([
                'locale' => 'en',
                'title' => 'Default title',
                'slug' => 'default-'.uniqid(),
                'content' => '<p>Default content</p>',
            ], $translation)
        );

        return $post;
    }

    protected function makeCategory(array $translation = []): Category
    {
        $category = Category::factory()->create();

        $category->translations()->updateOrCreate(
            ['locale' => 'en'],
            array_merge([
                'locale' => 'en',
                'name' => 'Default',
                'slug' => 'default-'.uniqid(),
            ], $translation)
        );

        return $category;
    }

    public function test_home_renders_fallback_lms_blocks_without_configured_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertViewHas('siteName', fn ($name) => is_string($name) && $name !== '')
            ->assertViewHas('template.key', 'landing')
            ->assertViewHas('blocks.content', fn (array $blocks) => count($blocks) >= 5
                && collect($blocks)->pluck('key')->contains('hero')
                && collect($blocks)->pluck('key')->contains('featured_categories'))
            ->assertSee(__('frontend.hero_title_default'))
            ->assertSee(__('frontend.block_categories_title'))
            ->assertSee(__('frontend.hero_cta_default'))
            ->assertSee('href="'.home_url('courses').'"', false)
            ->assertSee(__('frontend.become_instructor'));
    }

    public function test_fallback_navigation_links_render_when_no_menu_is_assigned(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewHas('navMenu', [])
            ->assertSee(__('frontend.instructors'))
            ->assertSee(__('frontend.pricing'))
            ->assertSee(__('frontend.blog'))
            ->assertSee('href="'.home_url('courses').'"', false);
    }

    public function test_post_page_shows_content_and_only_approved_comments(): void
    {
        $post = $this->makePost(['title' => 'Read me', 'slug' => 'read-me', 'content' => '<p>Body copy</p>']);

        Comment::factory()->create([
            'post_id' => $post->getKey(),
            'content' => 'Approved comment',
            'status' => CommentStatus::Approved,
        ]);

        Comment::factory()->create([
            'post_id' => $post->getKey(),
            'content' => 'Pending comment',
            'status' => CommentStatus::Pending,
        ]);

        $this->get('/posts/read-me')
            ->assertOk()
            ->assertSee('Read me')
            ->assertSee('Body copy', false)
            ->assertSee('Approved comment')
            ->assertDontSee('Pending comment')
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertViewIs('frontend.pages.post')
            ->assertViewHas('post.title', 'Read me')
            ->assertViewHas('comments.data', fn ($comments) => count($comments) === 1)
            ->assertViewHas('comments.total', 1)
            ->assertViewHas('comments.data.0.content', 'Approved comment');
    }

    public function test_blog_index_lists_published_posts_and_excludes_drafts(): void
    {
        $this->makePost(['title' => 'Published article', 'slug' => 'published-article']);
        $this->makePost(
            ['title' => 'Draft article', 'slug' => 'draft-article'],
            ['status' => PostStatus::Draft],
        );

        $this->get('/blog')
            ->assertOk()
            ->assertViewIs('frontend.pages.blog-index')
            ->assertSee('Published article')
            ->assertDontSee('Draft article')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 1);
    }

    public function test_blog_index_renders_accessible_pagination_links(): void
    {
        $base = now();

        foreach (range(1, 10) as $index) {
            $number = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
            $this->makePost(
                ['title' => "Article {$number}", 'slug' => "article-{$number}"],
                ['created_at' => $base->copy()->subSeconds($index), 'updated_at' => $base->copy()->subSeconds($index)],
            );
        }

        $this->get('/blog')
            ->assertOk()
            ->assertSee('aria-label="'.__('frontend.pagination_label').'"', false)
            ->assertSee('href="'.url('/blog').'?page=2"', false)
            ->assertSeeInOrder(['href="'.url('/blog').'?page=1"', 'aria-current="page"'], false)
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 9)
            ->assertViewHas('posts.total', 10);

        $this->get('/blog?page=2')
            ->assertOk()
            ->assertSee('Article 10')
            ->assertSee('href="'.url('/blog').'?page=1"', false)
            ->assertSeeInOrder(['href="'.url('/blog').'?page=2"', 'aria-current="page"'], false)
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 1);
    }

    public function test_category_page_lists_its_posts_at_blog_category_route(): void
    {
        $category = $this->makeCategory(['name' => 'News', 'slug' => 'news']);

        $inCategory = $this->makePost(['title' => 'In category', 'slug' => 'in-category']);
        $inCategory->categories()->sync([$category->getKey()]);

        $this->get('/blog/categories/news')
            ->assertOk()
            ->assertSee('News')
            ->assertSee('In category')
            ->assertViewIs('frontend.pages.category-blog')
            ->assertViewHas('category.name', 'News')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 1);
    }

    public function test_category_page_ignores_drafts(): void
    {
        $category = $this->makeCategory(['name' => 'News', 'slug' => 'news']);

        $draft = $this->makePost(
            ['title' => 'Draft in category', 'slug' => 'draft-in-category'],
            ['status' => PostStatus::Draft],
        );
        $draft->categories()->sync([$category->getKey()]);

        $this->get('/blog/categories/news')
            ->assertOk()
            ->assertDontSee('Draft in category')
            ->assertViewIs('frontend.pages.category-blog')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 0);
    }

    public function test_search_combines_posts_and_courses_results(): void
    {
        $this->makePost(['title' => 'Tailwind tricks', 'slug' => 'tailwind-tricks']);
        $this->makePost(['title' => 'Blade basics', 'slug' => 'blade-basics']);

        $this->get('/search?q=Tailwind')
            ->assertOk()
            ->assertSee('Tailwind tricks')
            ->assertViewIs('frontend.pages.search')
            ->assertViewHas('search', 'Tailwind')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 1);

        $this->get('/search?q=zzz-no-match')
            ->assertOk()
            ->assertViewIs('frontend.pages.search')
            ->assertViewHas('posts.data', fn ($posts) => count($posts) === 0)
            ->assertViewHas('courses', fn ($courses) => count($courses) === 0)
            ->assertSee(__('frontend.search_empty_title', ['query' => 'zzz-no-match']));

        $this->get('/search')
            ->assertOk()
            ->assertSee(__('frontend.search_no_query'));
    }

    public function test_guest_can_submit_a_comment(): void
    {
        $post = $this->makePost(['title' => 'Comment here', 'slug' => 'comment-here']);

        $this->post("/posts/{$post->getKey()}/comments", [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'content' => 'Nice article!',
        ])->assertRedirect(route('frontend.posts.show', 'comment-here'));

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->getKey(),
            'name' => 'Jane Doe',
            'content' => 'Nice article!',
            'status' => CommentStatus::Pending->value,
        ]);
    }

    public function test_comment_form_and_redirect_keep_the_locale_prefix(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');

        $post = $this->makePost(['title' => 'Xin chao', 'slug' => 'xin-chao']);
        $action = url('/vi/posts/'.$post->id.'/comments');

        $this->get('/vi/posts/xin-chao')
            ->assertOk()
            ->assertSee('action="'.$action.'"', false);

        $this->post('/vi/posts/'.$post->id.'/comments', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'content' => 'Nice article!',
        ])->assertRedirect(url('/vi/posts/xin-chao'));

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->getKey(),
            'name' => 'Jane Doe',
            'content' => 'Nice article!',
        ]);
    }

    public function test_comment_requires_valid_input(): void
    {
        $post = $this->makePost(['title' => 'Validated', 'slug' => 'validated']);

        $this->post("/posts/{$post->getKey()}/comments", [
            'name' => '',
            'email' => 'not-an-email',
            'content' => '',
        ])->assertSessionHasErrors(['name', 'email', 'content']);

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_unknown_post_uses_the_site_404_page(): void
    {
        $this->get('/posts/does-not-exist')
            ->assertNotFound()
            ->assertSee('Back to home')
            ->assertSee('Page not found')
            ->assertSee('The page you are looking for could not be found.')
            ->assertSee('404');
    }

    public function test_prefix_mode_serves_non_default_language_under_its_locale(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');

        $this->makePost(['title' => 'Hello', 'slug' => 'hello']);

        $this->get('/vi')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertSee('Học kỹ năng mới');

        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertSee(__('frontend.hero_title_default'));
    }

    public function test_home_url_honours_the_multiple_language_setting(): void
    {
        Setting::set('language', 'en');
        Setting::set('multiple_language', 'none');

        $this->assertSame(url('/posts/x'), home_url('posts/x', 'en'));
        $this->assertSame(url('/posts/x'), home_url('posts/x', 'vi'));

        Setting::set('multiple_language', 'prefix');

        $this->assertSame(url('/posts/x'), home_url('posts/x', 'en'));
        $this->assertSame(url('/vi/posts/x'), home_url('posts/x', 'vi'));
    }

    public function test_page_renders_published_content(): void
    {
        $page = Page::create(['status' => 'published']);
        $page->translations()->create([
            'locale' => 'en',
            'title' => 'About us',
            'slug' => 'about-us',
            'content' => '<p>Hello page</p>',
        ]);

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('About us')
            ->assertSee('Hello page', false)
            ->assertViewIs('frontend.pages.page')
            ->assertViewHas('heading', 'About us');
    }

    public function test_page_content_is_sanitized_before_rendering(): void
    {
        $page = Page::create(['status' => 'published']);
        $page->translations()->create([
            'locale' => 'en',
            'title' => 'Unsafe page',
            'slug' => 'unsafe-page',
            'content' => '<p onclick="evil()">Safe body</p><script>alert(1)</script>',
        ]);

        $this->get('/unsafe-page')
            ->assertOk()
            ->assertSee('Unsafe page')
            ->assertSee('Safe body')
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onclick', false);
    }

    public function test_post_content_is_sanitized_before_rendering(): void
    {
        $post = $this->makePost([
            'title' => 'Unsafe post',
            'slug' => 'unsafe-post',
            'content' => '<p onclick="evil()">Safe body</p><script>alert(1)</script>',
        ]);

        $this->get('/posts/unsafe-post')
            ->assertOk()
            ->assertSee('Unsafe post')
            ->assertSee('Safe body')
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onclick', false);
    }

    public function test_draft_page_is_not_publicly_visible(): void
    {
        $page = Page::create(['status' => 'draft']);
        $page->translations()->create([
            'locale' => 'en',
            'title' => 'Secret',
            'slug' => 'secret',
        ]);

        $this->get('/secret')->assertNotFound();
    }

    public function test_unknown_locale_falls_back_to_the_default_language(): void
    {
        $this->makePost(['title' => 'Fallback', 'slug' => 'fallback']);

        $this->get('/zz/posts/fallback')
            ->assertOk()
            ->assertViewIs('frontend.pages.post')
            ->assertViewHas('post.title', 'Fallback');
    }

    public function test_header_renders_brand_and_primary_menu(): void
    {
        Setting::set('sitename', 'My Site');

        $menu = Menu::create(['name' => 'Main']);

        $home = $menu->items()->create([
            'box_key' => 'custom',
            'link' => '/',
            'is_home' => true,
            'display_order' => 0,
        ]);
        $home->translations()->create(['locale' => 'en', 'label' => 'Home']);

        $about = $menu->items()->create([
            'box_key' => 'custom',
            'link' => '/about',
            'display_order' => 1,
        ]);
        $about->translations()->create(['locale' => 'en', 'label' => 'About']);

        $team = $menu->items()->create([
            'parent_id' => $about->id,
            'box_key' => 'custom',
            'link' => '/about/team',
            'display_order' => 0,
        ]);
        $team->translations()->create(['locale' => 'en', 'label' => 'Team']);

        Setting::set('nav_location', ['primary' => $menu->id]);

        $this->get('/')
            ->assertOk()
            ->assertSee('My Site')
            ->assertViewIs('frontend.pages.home')
            ->assertViewHas('siteName', 'My Site')
            ->assertViewHas('siteLogo', null)
            ->assertViewHas('navMenu.0.label', 'Home')
            ->assertViewHas('navMenu.1.label', 'About')
            ->assertViewHas('navMenu.1.children.0.label', 'Team')
            ->assertViewHas('navMenu.1.children.0.url', '/about/team');
    }

    public function test_custom_menu_links_with_dangerous_schemes_are_not_rendered_as_links(): void
    {
        Setting::set('sitename', 'My Site');

        $menu = Menu::create(['name' => 'Main']);

        $unsafe = $menu->items()->create([
            'box_key' => 'custom',
            'link' => 'javascript:alert(1)',
            'display_order' => 0,
            'is_home' => false,
        ]);
        $unsafe->translations()->create(['locale' => 'en', 'label' => 'Unsafe link']);

        $safe = $menu->items()->create([
            'box_key' => 'custom',
            'link' => 'https://example.com/docs',
            'target' => '_blank',
            'display_order' => 1,
            'is_home' => false,
        ]);
        $safe->translations()->create(['locale' => 'en', 'label' => 'Docs']);

        Setting::set('nav_location', ['primary' => $menu->getKey()]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Unsafe link</span>', false)
            ->assertDontSee('javascript:', false)
            ->assertSee('href="https://example.com/docs"', false)
            ->assertSee('rel="noreferrer"', false);
    }

    public function test_home_page_renders_configured_blocks(): void
    {
        $page = Page::create([
            'status' => 'published',
            'template' => 'landing',
        ]);

        $page->translateOrNew('en')->title = 'Home';
        $page->translateOrNew('en')->slug = 'home';
        $page->save();

        $hero = $page->blocks()->create([
            'block' => 'hero',
            'container' => 'content',
            'display_order' => 1,
            'data' => ['title' => 'Welcome aboard'],
        ]);
        $hero->translateOrNew('en')->label = 'Hero';
        $hero->save();

        $posts = $page->blocks()->create([
            'block' => 'posts',
            'container' => 'content',
            'display_order' => 2,
            'data' => ['title' => 'Latest', 'limit' => 3],
        ]);
        $posts->translateOrNew('en')->label = 'Latest';
        $posts->save();

        $this->makePost(['title' => 'Block article', 'slug' => 'block-article']);

        theme_setting()->set('home_page', $page->id);

        $this->get('/')
            ->assertOk()
            ->assertSee('Welcome aboard')
            ->assertSee('Block article')
            ->assertViewIs('frontend.pages.home')
            ->assertViewHas('template.key', 'landing')
            ->assertViewHas('blocks.content', fn ($blocks) => count($blocks) === 2)
            ->assertViewHas('blocks.content.0.key', 'hero')
            ->assertViewHas('blocks.content.0.component', 'Blocks/Hero')
            ->assertViewHas('blocks.content.0.data.title', 'Welcome aboard')
            ->assertViewHas('blocks.content.1.key', 'posts')
            ->assertViewHas('blocks.content.1.component', 'Blocks/Posts')
            ->assertViewHas('blocks.content.1.data.posts', fn ($posts) => count($posts) === 1)
            ->assertViewHas('blocks.content.1.data.posts.0.title', 'Block article');
    }
}
