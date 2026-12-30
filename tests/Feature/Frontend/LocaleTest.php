<?php

namespace Tests\Feature\Frontend;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Menus\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_database_migration_configures_prefix_locale_by_default(): void
    {
        $this->assertSame('prefix', setting('multiple_language'));
        $this->assertSame('en', setting('language'));
    }

    public function test_vietnamese_home_renders_in_vietnamese_with_prefixed_navigation_and_switcher(): void
    {
        $response = $this->get('/vi')->assertOk();

        $response
            ->assertSee('<html lang="vi">', false)
            ->assertSee(__('frontend.hero_title_default', [], 'vi'))
            ->assertSee(__('frontend.search_courses', [], 'vi'))
            ->assertSee('href="'.url('/vi/courses').'"', false)
            ->assertSee('href="'.url('/vi/instructors').'"', false)
            ->assertSee('href="'.url('/vi/courses?sort=popular').'"', false)
            ->assertSee('hreflang="en"', false)
            ->assertSee('hreflang="vi"', false)
            ->assertSee('href="'.url('/vi').'"', false)
            ->assertSee('href="'.url('/').'"', false);

        $this->get('/courses')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('href="'.url('/courses').'"', false)
            ->assertSee('hreflang="vi"', false)
            ->assertSee('href="'.url('/vi/courses').'"', false);
    }

    public function test_vietnamese_courses_and_cart_pages_keep_locale_prefix(): void
    {
        $this->get('/vi/courses')
            ->assertOk()
            ->assertSee('<html lang="vi">', false)
            ->assertSee(__('frontend.courses_title', [], 'vi'))
            ->assertSee('href="'.url('/vi/cart').'"', false)
            ->assertSee('href="'.url('/vi/login').'"', false);

        $this->get('/vi/cart')
            ->assertOk()
            ->assertSee('<html lang="vi">', false)
            ->assertSee(__('lms_commerce.cart.title', [], 'vi'))
            ->assertSee('href="'.url('/vi/login').'"', false)
            ->assertSee('href="'.url('/vi/courses').'"', false);
    }

    public function test_vietnamese_auth_pages_render_in_vietnamese_and_keep_prefix(): void
    {
        $this->get('/vi/login')
            ->assertOk()
            ->assertSee('<html lang="vi">', false)
            ->assertSee(__('frontend.auth_login_title', [], 'vi'))
            ->assertSee('action="'.url('/vi/login').'"', false)
            ->assertSee('href="'.url('/vi/register').'"', false)
            ->assertSee('href="'.url('/vi/forgot-password').'"', false);

        $this->get('/vi/register')
            ->assertOk()
            ->assertSee('<html lang="vi">', false)
            ->assertSee(__('frontend.auth_register_title', [], 'vi'));

        $this->get('/vi/forgot-password')
            ->assertOk()
            ->assertSee('<html lang="vi">', false)
            ->assertSee(__('frontend.auth_forgot_title', [], 'vi'));
    }

    public function test_language_switcher_swaps_the_locale_prefix_and_keeps_the_path_and_query(): void
    {
        $this->get('/vi/courses?level=beginner')
            ->assertOk()
            ->assertSee('href="'.url('/courses').'?level=beginner"', false)
            ->assertSee('href="'.url('/vi/courses').'?level=beginner"', false);

        $this->get('/courses?level=beginner')
            ->assertOk()
            ->assertSee('href="'.url('/vi/courses').'?level=beginner"', false);
    }

    public function test_custom_menu_links_keep_the_active_locale_prefix(): void
    {
        $menu = Menu::create(['name' => 'Main']);
        $item = $menu->items()->create([
            'box_key' => 'custom',
            'link' => '/about',
            'display_order' => 0,
        ]);
        $item->translations()->create(['locale' => 'en', 'label' => 'About']);
        $item->translations()->create(['locale' => 'vi', 'label' => 'Giới thiệu']);

        Setting::set('nav_location', ['primary' => $menu->getKey()]);

        $this->get('/vi')
            ->assertOk()
            ->assertSee('href="/vi/about"', false)
            ->assertDontSee('href="/about"', false);
    }

    public function test_section_heading_ignores_parent_description_variable(): void
    {
        $parent = '<p>Rich course description</p>';

        $html = view('frontend.components.section-heading', [
            'sectionEyebrow' => 'Courses',
            'sectionTitle' => 'You may also like',
            'description' => $parent,
        ])->render();

        $this->assertStringContainsString('You may also like', $html);
        $this->assertStringNotContainsString($parent, $html);
    }

    public function test_vietnamese_auth_guards_and_logout_preserve_the_locale_prefix(): void
    {
        $this->get('/vi/checkout')->assertRedirect(url('/vi/login'));
        $this->get('/vi/instructor/apply')->assertRedirect(url('/vi/login'));
        $this->get('/vi/email/verify')->assertRedirect(url('/vi/login'));

        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->post('/vi/logout')
            ->assertRedirect(url('/vi'));
    }

    public function test_vietnamese_register_and_password_reset_redirect_to_prefixed_routes(): void
    {
        $this->post('/vi/register', [
            'name' => 'Vietnamese Learner',
            'email' => 'vi-learner@example.test',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])->assertRedirect(url('/vi/email/verify'));

        $this->post('/vi/logout');

        $user = User::factory()->create(['email' => 'vi-reset@example.test']);
        $token = Password::createToken($user);

        $this->post('/vi/reset-password', [
            'token' => $token,
            'email' => 'vi-reset@example.test',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertRedirect(url('/vi/login'));
    }
}
