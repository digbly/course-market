<?php

namespace Modules\Lms\Tests\Feature\Commerce;

use Digbly\Core\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Models\SubscriptionPlan;
use Tests\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function user(bool $admin = false): User
    {
        return User::factory()->create(['is_super_admin' => $admin]);
    }

    protected function instructorUser(): User
    {
        $user = $this->user();

        InstructorProfile::query()->create([
            'user_id' => $user->id,
            'slug' => 'inst-'.Str::lower(Str::random(8)),
            'display_name' => 'Instructor '.$user->name,
            'status' => InstructorProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        return $user;
    }

    protected function course(int $price = 5000, ?User $instructor = null, array $attributes = []): Course
    {
        $instructor ??= $this->instructorUser();

        $course = Course::query()->create(array_merge([
            'instructor_id' => $instructor->id,
            'status' => Course::STATUS_PUBLISHED,
            'price' => $price,
            'published_at' => now(),
            'approved_at' => now(),
        ], $attributes));

        $course->translations()->create([
            'locale' => 'en',
            'name' => 'Course '.$course->id,
            'slug' => 'course-'.$course->id,
            'short_description' => 'Short description',
        ]);

        return $course->fresh();
    }

    protected function category(): Category
    {
        $category = Category::query()->create(['position' => 0, 'is_active' => true]);
        $category->translations()->create([
            'locale' => 'en',
            'name' => 'Category '.$category->id,
            'slug' => 'category-'.$category->id,
        ]);

        return $category->fresh();
    }

    protected function bundle(int $price = 9000, array $courseIds = []): Bundle
    {
        $bundle = Bundle::query()->create([
            'status' => Bundle::STATUS_PUBLISHED,
            'price' => $price,
            'position' => 0,
        ]);

        $bundle->translations()->create([
            'locale' => 'en',
            'name' => 'Bundle '.$bundle->id,
            'slug' => 'bundle-'.$bundle->id,
        ]);

        if ($courseIds !== []) {
            $bundle->courses()->sync($courseIds);
        }

        return $bundle->fresh();
    }

    protected function plan(int $price = 1500): SubscriptionPlan
    {
        $plan = SubscriptionPlan::query()->create([
            'is_active' => true,
            'price' => $price,
            'billing_interval' => SubscriptionPlan::INTERVAL_MONTH,
            'interval_count' => 1,
            'is_all_courses' => false,
        ]);

        $plan->translations()->create([
            'locale' => 'en',
            'name' => 'Plan '.$plan->id,
            'slug' => 'plan-'.$plan->id,
        ]);

        return $plan->fresh();
    }

    protected function paymentMethod(string $driver = 'stripe', array $overrides = [], bool $active = true): PaymentMethod
    {
        $config = match ($driver) {
            'stripe' => ['secret' => 'sk_test', 'webhook_secret' => 'whsec'],
            'paypal' => ['client_id' => 'client-id', 'secret' => 'paypal-secret', 'webhook_id' => 'wh-id', 'mode' => 'sandbox'],
            default => [],
        };

        $method = PaymentMethod::query()->create([
            'driver' => $driver,
            'config' => array_merge($config, $overrides),
            'is_active' => $active,
            'position' => 0,
        ]);

        $method->translations()->create([
            'locale' => 'en',
            'name' => ucfirst($driver),
            'instructions' => 'Pay with '.ucfirst($driver),
        ]);

        return $method->fresh();
    }

    protected function activateCurrency(string $code, string $rate, int $decimals = 2): void
    {
        DB::table('lms_currencies')->updateOrInsert(
            ['code' => $code],
            [
                'name' => $code,
                'symbol' => $code,
                'decimals' => $decimals,
                'rate' => $rate,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function stripeEvent(string $type, int $amount, string $currency = 'usd', string $sessionId = 'cs_1', array $overrides = [], ?string $id = null): array
    {
        $object = array_merge([
            'id' => $sessionId,
            'payment_status' => 'paid',
            'amount_total' => $amount,
            'currency' => $currency,
            'payment_intent' => 'pi_test',
        ], $overrides);

        $payload = [
            'type' => $type,
            'data' => ['object' => $object],
        ];

        if ($id !== null) {
            $payload['id'] = $id;
        }

        return $payload;
    }

    protected function postStripe(string $methodId, array $payload, string $secret = 'whsec'): TestResponse
    {
        $body = json_encode($payload);
        $time = time();
        $signature = hash_hmac('sha256', "{$time}.{$body}", $secret);

        return $this->call('POST', '/lms/webhooks/stripe/'.$methodId, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}",
        ], content: $body);
    }
}
