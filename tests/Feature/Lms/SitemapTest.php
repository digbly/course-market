<?php

namespace Tests\Feature\Lms;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Facades\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Tests\TestCase;

class SitemapTest extends TestCase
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

    public function test_lms_sitemap_index_and_providers_expose_only_public_content(): void
    {
        $instructor = User::factory()->create();

        InstructorProfile::query()->create([
            'user_id' => $instructor->getKey(),
            'slug' => 'ada-lovelace',
            'display_name' => 'Ada Lovelace',
            'status' => InstructorProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        $published = Course::query()->create([
            'instructor_id' => $instructor->getKey(),
            'status' => Course::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'price' => 1000,
        ]);
        $published->translations()->create([
            'locale' => 'en',
            'name' => 'Public Laravel Course',
            'slug' => 'public-laravel-course',
        ]);

        $draft = Course::query()->create([
            'instructor_id' => $instructor->getKey(),
            'status' => Course::STATUS_DRAFT,
            'price' => 1000,
        ]);
        $draft->translations()->create([
            'locale' => 'en',
            'name' => 'Secret Draft',
            'slug' => 'secret-draft-course',
        ]);

        $bundle = Bundle::query()->create([
            'status' => Bundle::STATUS_PUBLISHED,
            'price' => 1500,
        ]);
        $bundle->translations()->create([
            'locale' => 'en',
            'name' => 'Starter Bundle',
            'slug' => 'starter-bundle',
        ]);

        $draftBundle = Bundle::query()->create([
            'status' => Bundle::STATUS_DRAFT,
            'price' => 1500,
        ]);
        $draftBundle->translations()->create([
            'locale' => 'en',
            'name' => 'Unreleased Bundle',
            'slug' => 'unreleased-bundle',
        ]);

        $index = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'text/xml; charset=utf-8');
        $index->assertSee('sitemap/lms-courses/page-1.xml', false)
            ->assertSee('sitemap/lms-bundles/page-1.xml', false)
            ->assertSee('sitemap/lms-instructors/page-1.xml', false);

        $this->get('/sitemap/lms-courses/page-1.xml')
            ->assertOk()
            ->assertSee(url('/courses/public-laravel-course'), false)
            ->assertDontSee('secret-draft-course', false);

        $this->get('/sitemap/lms-bundles/page-1.xml')
            ->assertOk()
            ->assertSee(url('/bundles/starter-bundle'), false)
            ->assertDontSee('unreleased-bundle', false);

        $this->get('/sitemap/lms-instructors/page-1.xml')
            ->assertOk()
            ->assertSee(url('/instructors/ada-lovelace'), false);
    }
}
