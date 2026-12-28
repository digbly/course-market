<?php

namespace Modules\Lms\Tests\Feature\Growth;

use Carbon\Carbon;
use Digbly\Core\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Contracts\WalletLedger;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Subscription;
use Modules\Lms\Models\SubscriptionPlan;
use Tests\TestCase as BaseTestCase;

abstract class GrowthTestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected FakeWalletLedger $wallet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wallet = new FakeWalletLedger;
        $this->app->instance(WalletLedger::class, $this->wallet);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    protected function makeUser(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'User '.Str::random(6),
            'email' => Str::lower(Str::random(12)).'@example.test',
            'password' => 'password',
            'is_super_admin' => false,
        ], $attributes));
    }

    protected function makeAdmin(): User
    {
        return $this->makeUser(['is_super_admin' => true]);
    }

    protected function makeCategory(string $name = 'Category', array $attributes = []): Category
    {
        $category = Category::query()->create(array_merge([
            'position' => 0,
            'is_active' => true,
        ], $attributes));

        $category->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
        ]);

        return $category->refresh();
    }

    protected function makeCourse(string $name = 'Course', array $attributes = []): Course
    {
        $instructor = $attributes['instructor_id'] ?? $this->makeUser()->getKey();
        $attributes['instructor_id'] = $instructor;

        $course = Course::query()->create(array_merge([
            'status' => Course::STATUS_PUBLISHED,
            'price' => 1000,
            'compare_at_price' => 2000,
            'language' => 'en',
            'level' => Course::LEVEL_ALL,
            'published_at' => now()->subDay(),
        ], $attributes));

        $course->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'short_description' => 'Short description',
        ]);

        return $course->refresh();
    }

    protected function makePlan(array $attributes = [], ?string $name = null): SubscriptionPlan
    {
        $plan = SubscriptionPlan::query()->create(array_merge([
            'is_active' => true,
            'price' => 2000,
            'billing_interval' => SubscriptionPlan::INTERVAL_MONTH,
            'interval_count' => 1,
            'is_all_courses' => false,
            'community_access' => true,
            'features' => ['Feature one'],
            'position' => 0,
        ], $attributes));

        $name ??= 'Plan '.Str::lower(Str::random(6));
        $plan->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'description' => 'Plan description',
        ]);

        return $plan->refresh();
    }

    protected function makeBundle(array $attributes = [], ?string $name = null): Bundle
    {
        $bundle = Bundle::query()->create(array_merge([
            'status' => Bundle::STATUS_PUBLISHED,
            'price' => 5000,
            'position' => 0,
        ], $attributes));

        $name ??= 'Bundle '.Str::lower(Str::random(6));
        $bundle->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
        ]);

        return $bundle->refresh();
    }

    protected function makeAffiliate(User $user, string $status = Affiliate::STATUS_APPROVED, array $attributes = []): Affiliate
    {
        return Affiliate::query()->create(array_merge([
            'user_id' => $user->getKey(),
            'status' => $status,
            'referral_code' => strtoupper(Str::random(8)),
            'approved_at' => $status === Affiliate::STATUS_APPROVED ? now() : null,
        ], $attributes));
    }

    protected function makeOrder(User $user, array $items = [], array $attributes = []): Order
    {
        $subtotal = 0;
        $baseSubtotal = 0;

        foreach ($items as $item) {
            $subtotal += (int) ($item['price'] ?? 1000);
            $baseSubtotal += (int) ($item['base_price'] ?? $item['price'] ?? 1000);
        }

        $order = Order::query()->create(array_merge([
            'number' => 'ORD-'.strtoupper(Str::random(10)),
            'user_id' => $user->getKey(),
            'email' => $user->email,
            'status' => Order::STATUS_PAID,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'total' => $subtotal,
            'base_subtotal' => $baseSubtotal,
            'base_discount_total' => 0,
            'base_total' => $baseSubtotal,
            'paid_at' => now(),
        ], $attributes));

        foreach ($items as $item) {
            $this->orderItem($order, $item['item_type'], $item['item_id'], (int) ($item['price'] ?? 1000), $item);
        }

        return $order->refresh();
    }

    protected function orderItem(Order $order, string $type, string $itemId, int $price = 1000, array $attributes = []): OrderItem
    {
        return OrderItem::query()->create(array_merge([
            'order_id' => $order->getKey(),
            'item_type' => $type,
            'item_id' => $itemId,
            'name' => 'Item '.Str::lower(Str::random(4)),
            'price' => $price,
            'base_price' => $price,
            'discount_amount' => 0,
            'total' => $price,
        ], $attributes));
    }

    protected function makeSubscription(User $user, SubscriptionPlan $plan, array $attributes = []): Subscription
    {
        return Subscription::query()->create(array_merge([
            'user_id' => $user->getKey(),
            'plan_id' => $plan->getKey(),
            'status' => Subscription::STATUS_ACTIVE,
            'started_at' => now(),
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
            'cancel_at_period_end' => false,
        ], $attributes));
    }

    protected function grantSubscription(User $user, Course $course, Subscription $subscription): void
    {
        app(EnrollmentAccess::class)->grant(
            (string) $user->getKey(),
            (string) $course->getKey(),
            'subscription',
            (string) $subscription->getKey(),
            $subscription->current_period_end
        );
    }
}
