<?php

namespace Modules\Lms\Tests\Feature\Growth;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Subscription;
use Modules\Lms\Services\Growth\SubscriptionService;

class SubscriptionLifecycleTest extends GrowthTestCase
{
    public function test_paid_order_activates_subscription_and_grants_plan_courses(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-15 10:00:00'));

        $student = $this->makeUser();
        $courseA = $this->makeCourse('Course A');
        $courseB = $this->makeCourse('Course B');
        $outside = $this->makeCourse('Outside');
        $plan = $this->makePlan([], 'Monthly');
        $plan->courses()->sync([$courseA->getKey(), $courseB->getKey()]);

        $order = $this->makeOrder($student, [[
            'item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN,
            'item_id' => $plan->getKey(),
            'price' => 2000,
        ]]);

        OrderPaid::dispatch($order);

        $subscription = Subscription::query()->sole();

        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertSame((string) $student->getKey(), (string) $subscription->user_id);
        $this->assertSame((string) $plan->getKey(), (string) $subscription->plan_id);
        $this->assertNotNull($subscription->started_at);
        $this->assertTrue($subscription->current_period_end->equalTo(now()->addMonthsNoOverflow(1)));
        $this->assertFalse($subscription->cancel_at_period_end);
        $this->assertNull($subscription->cancelled_at);
        $this->assertContains((string) $order->items()->sole()->getKey(), (array) $subscription->metadata['activated_order_item_ids']);

        foreach ([$courseA, $courseB] as $course) {
            $enrollment = Enrollment::query()
                ->where('user_id', $student->getKey())
                ->where('course_id', $course->getKey())
                ->sole();

            $this->assertSame(Enrollment::SOURCE_SUBSCRIPTION, $enrollment->source);
            $this->assertSame((string) $subscription->getKey(), (string) $enrollment->source_id);
            $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
            $this->assertTrue($enrollment->expires_at->equalTo($subscription->current_period_end));
            $this->assertTrue(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $course->getKey()));
        }

        $this->assertFalse(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $outside->getKey()));
    }

    public function test_all_courses_plan_grants_only_published_courses(): void
    {
        $student = $this->makeUser();
        $published = $this->makeCourse('Published');
        $draft = $this->makeCourse('Draft', [
            'status' => 'draft',
            'published_at' => null,
        ]);
        $plan = $this->makePlan(['is_all_courses' => true], 'All Access');

        $order = $this->makeOrder($student, [[
            'item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN,
            'item_id' => $plan->getKey(),
            'price' => 3000,
        ]]);

        OrderPaid::dispatch($order);

        $subscription = Subscription::query()->sole();
        $this->assertTrue(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $published->getKey()));
        $this->assertFalse(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $draft->getKey()));
        $this->assertSame(1, Enrollment::query()->where('source_id', $subscription->getKey())->count());
    }

    public function test_second_order_extends_period_updates_grants_and_is_idempotent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-15 10:00:00'));

        $student = $this->makeUser();
        $course = $this->makeCourse('Course');
        $plan = $this->makePlan(['billing_interval' => 'month', 'interval_count' => 1], 'Monthly');
        $plan->courses()->sync([$course->getKey()]);

        $orderOne = $this->makeOrder($student, [[
            'item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN,
            'item_id' => $plan->getKey(),
            'price' => 2000,
        ]]);
        OrderPaid::dispatch($orderOne);

        $subscription = Subscription::query()->sole();
        $firstEnd = $subscription->current_period_end->copy();

        Carbon::setTestNow(Carbon::parse('2026-01-20 10:00:00'));

        $orderTwo = $this->makeOrder($student, [[
            'item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN,
            'item_id' => $plan->getKey(),
            'price' => 2000,
        ]]);
        OrderPaid::dispatch($orderTwo);

        $subscription->refresh();
        $this->assertSame(1, Subscription::query()->count());
        $this->assertTrue($subscription->current_period_end->equalTo($firstEnd->copy()->addMonthsNoOverflow(1)));
        $this->assertTrue($subscription->current_period_start->equalTo($firstEnd));
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);

        $enrollment = Enrollment::query()->where('source_id', $subscription->getKey())->sole();
        $this->assertTrue($enrollment->expires_at->equalTo($subscription->current_period_end));

        // Replaying the event must not extend the subscription again.
        OrderPaid::dispatch($orderTwo);
        OrderPaid::dispatch($orderOne);

        $subscription->refresh();
        $this->assertTrue($subscription->current_period_end->equalTo($firstEnd->copy()->addMonthsNoOverflow(1)));
        $this->assertSame(1, Enrollment::query()->where('source_id', $subscription->getKey())->count());
    }

    public function test_switching_plan_expires_previous_subscription_and_revokes_access(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 09:00:00'));

        $student = $this->makeUser();
        $courseA = $this->makeCourse('Course A');
        $courseB = $this->makeCourse('Course B');
        $planA = $this->makePlan([], 'Plan A');
        $planB = $this->makePlan(['billing_interval' => 'year'], 'Plan B');
        $planA->courses()->sync([$courseA->getKey()]);
        $planB->courses()->sync([$courseB->getKey()]);

        $orderA = $this->makeOrder($student, [['item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN, 'item_id' => $planA->getKey(), 'price' => 2000]]);
        OrderPaid::dispatch($orderA);

        $previous = Subscription::query()->where('plan_id', $planA->getKey())->sole();

        $orderB = $this->makeOrder($student, [['item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN, 'item_id' => $planB->getKey(), 'price' => 9000]]);
        OrderPaid::dispatch($orderB);

        $previous->refresh();
        $this->assertSame(Subscription::STATUS_EXPIRED, $previous->status);
        $this->assertNotNull($previous->ends_at);
        $this->assertFalse(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $courseA->getKey()));

        $current = Subscription::query()->where('plan_id', $planB->getKey())->sole();
        $this->assertSame(Subscription::STATUS_ACTIVE, $current->status);
        $this->assertTrue($current->current_period_end->equalTo(now()->addYearNoOverflow()));
        $this->assertTrue(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $courseB->getKey()));
    }

    public function test_cancel_at_period_end_keeps_access_then_process_expires_and_revokes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-01 08:00:00'));

        $student = $this->makeUser();
        $course = $this->makeCourse('Course');
        $plan = $this->makePlan([], 'Monthly');
        $plan->courses()->sync([$course->getKey()]);

        $order = $this->makeOrder($student, [['item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN, 'item_id' => $plan->getKey(), 'price' => 2000]]);
        OrderPaid::dispatch($order);

        $subscription = Subscription::query()->sole();
        $service = app(SubscriptionService::class);

        $service->cancel($subscription, false);

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertTrue($subscription->cancel_at_period_end);
        $this->assertNotNull($subscription->cancelled_at);
        $this->assertTrue(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $course->getKey()));

        Carbon::setTestNow($subscription->current_period_end->copy()->addMinute());

        $this->artisan('lms:process-subscriptions')->assertSuccessful();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_EXPIRED, $subscription->status);
        $this->assertNotNull($subscription->ends_at);

        $enrollment = Enrollment::query()->where('source_id', $subscription->getKey())->sole();
        $this->assertSame(Enrollment::STATUS_REVOKED, $enrollment->status);
        $this->assertFalse(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $course->getKey()));
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $student->getKey(),
            'event' => 'subscription.expired',
        ]);
    }

    public function test_immediate_cancel_and_manual_activate_toggle_access(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-10 08:00:00'));

        $student = $this->makeUser();
        $course = $this->makeCourse('Course');
        $plan = $this->makePlan(['interval_count' => 2], 'Bimonthly');
        $plan->courses()->sync([$course->getKey()]);

        $order = $this->makeOrder($student, [['item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN, 'item_id' => $plan->getKey(), 'price' => 2000]]);
        OrderPaid::dispatch($order);

        $subscription = Subscription::query()->sole();
        $service = app(SubscriptionService::class);

        $service->cancel($subscription, true);
        $subscription->refresh();

        $this->assertSame(Subscription::STATUS_CANCELLED, $subscription->status);
        $this->assertFalse($subscription->cancel_at_period_end);
        $this->assertNotNull($subscription->ends_at);
        $this->assertFalse(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $course->getKey()));

        $service->activate($subscription);
        $subscription->refresh();

        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertTrue($subscription->current_period_end->equalTo(now()->addMonthsNoOverflow(2)));
        $this->assertTrue(app(EnrollmentAccess::class)->hasAccess((string) $student->getKey(), (string) $course->getKey()));
        $this->assertSame(Enrollment::STATUS_ACTIVE, Enrollment::query()->where('source_id', $subscription->getKey())->sole()->status);
    }

    public function test_process_sends_renewal_reminder_once_past_due_then_expires(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-01 08:00:00'));

        $student = $this->makeUser();
        $course = $this->makeCourse('Course');
        $plan = $this->makePlan([], 'Monthly');
        $plan->courses()->sync([$course->getKey()]);

        $order = $this->makeOrder($student, [['item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN, 'item_id' => $plan->getKey(), 'price' => 2000]]);
        OrderPaid::dispatch($order);

        $subscription = Subscription::query()->sole();
        $periodEnd = $subscription->current_period_end->copy();

        Carbon::setTestNow($periodEnd->copy()->subDays(2));
        $this->artisan('lms:process-subscriptions')->assertSuccessful();

        $this->assertSame(1, DB::table('lms_notifications')
            ->where('user_id', $student->getKey())
            ->where('event', 'subscription.renewing')
            ->count());

        $subscription->refresh();
        $this->assertNotNull($subscription->metadata['notified_renewal_for'] ?? null);

        // Same window, second run must not duplicate the reminder.
        $this->artisan('lms:process-subscriptions')->assertSuccessful();
        $this->assertSame(1, DB::table('lms_notifications')
            ->where('user_id', $student->getKey())
            ->where('event', 'subscription.renewing')
            ->count());

        // Enter grace period: active -> past_due, access still granted by expiry date.
        Carbon::setTestNow($periodEnd->copy()->addDay());
        $this->artisan('lms:process-subscriptions')->assertSuccessful();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_PAST_DUE, $subscription->status);
        $this->assertSame(0, DB::table('lms_notifications')
            ->where('user_id', $student->getKey())
            ->where('event', 'subscription.expired')
            ->count());

        $service = app(SubscriptionService::class);
        $current = $service->activeFor($student);
        $this->assertNotNull($current);
        $this->assertSame((string) $subscription->getKey(), (string) $current->getKey());

        // Past the 3-day grace period: expired and revoked.
        Carbon::setTestNow($periodEnd->copy()->addDays(4));
        $this->artisan('lms:process-subscriptions')->assertSuccessful();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_EXPIRED, $subscription->status);
        $this->assertSame(Enrollment::STATUS_REVOKED, Enrollment::query()->where('source_id', $subscription->getKey())->sole()->status);
        $this->assertSame(1, DB::table('lms_notifications')
            ->where('user_id', $student->getKey())
            ->where('event', 'subscription.expired')
            ->count());
        $this->assertNull($service->activeFor($student));
    }
}
