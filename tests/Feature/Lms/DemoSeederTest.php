<?php

namespace Tests\Feature\Lms;

use Digbly\Core\Facades\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\Review;
use Modules\Lms\Models\Subscription;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_command_builds_a_working_demo_marketplace_idempotently(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->artisan('demo:seed')->assertSuccessful();

        Setting::set('multiple_language', 'none');
        Setting::set('language', 'en');
        app()->setLocale('en');

        $this->assertSame(6, Course::query()->count());
        $this->assertSame(7, Order::query()->count());
        $this->assertSame(1, Certificate::query()->count());
        $this->assertSame(1, Subscription::query()->where('status', Subscription::STATUS_ACTIVE)->count());
        $this->assertGreaterThanOrEqual(4, Review::query()->count());
        $this->assertSame(2, PayoutRequest::query()->count());

        $this->assertSame(0, Course::query()->whereNull('thumbnail_media_id')->count());

        $certificate = Certificate::query()->firstOrFail();

        $this->get('/')->assertOk()->assertSee('Laravel from Zero to Production');
        $this->get('/courses')->assertOk()->assertSee('Laravel from Zero to Production');
        $this->get('/bundles')->assertOk()->assertSee('Web Development Starter Bundle');
        $this->get('/pricing')->assertOk()->assertSee('All Access Monthly');
        $this->get('/certificates/verify/'.$certificate->certificate_number)
            ->assertOk()
            ->assertSee($certificate->certificate_number);

        $ordersBefore = Order::query()->count();
        $this->artisan('demo:seed')->assertSuccessful();
        $this->assertSame($ordersBefore, Order::query()->count());
        $this->assertSame(7, Order::query()->count());
    }
}
