<?php

namespace Modules\Lms\Tests\Feature\Admin;

use Digbly\Core\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\Refund;
use Modules\Lms\Models\Wallet;
use Tests\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    protected function user(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    protected function makeProfile(User $user, array $overrides = []): InstructorProfile
    {
        $status = $overrides['status'] ?? InstructorProfile::STATUS_APPROVED;

        return InstructorProfile::query()->create(array_merge([
            'user_id' => $user->id,
            'slug' => 'instructor-'.Str::lower(Str::random(8)),
            'display_name' => $overrides['display_name'] ?? ($user->name ?: 'Instructor'),
            'status' => $status,
            'submitted_at' => now()->subDays(2),
            'reviewed_at' => now()->subDay(),
            'approved_at' => $status === InstructorProfile::STATUS_APPROVED ? now()->subDay() : null,
        ], $overrides));
    }

    protected function makeCourse(User $instructor, array $overrides = []): Course
    {
        $name = $overrides['name'] ?? 'Course '.Str::upper(Str::random(4));
        unset($overrides['name']);

        $course = Course::query()->create(array_merge([
            'instructor_id' => $instructor->id,
            'status' => Course::STATUS_PUBLISHED,
            'level' => Course::LEVEL_ALL,
            'language' => 'en',
            'price' => 10000,
            'duration_minutes' => 60,
            'published_at' => now()->subMinute(),
            'approved_at' => now()->subMinute(),
        ], $overrides));

        $course->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => 'course-'.Str::lower(Str::random(10)),
        ]);

        return $course;
    }

    protected function makeOrder(User $user, User $instructor, ?Course $course, array $orderOverrides = [], array $itemOverrides = []): Order
    {
        $baseTotal = (int) ($orderOverrides['base_total'] ?? 10000);
        $status = $orderOverrides['status'] ?? Order::STATUS_PAID;

        $order = Order::query()->create(array_merge([
            'number' => 'ORD-'.Str::upper(Str::random(8)),
            'user_id' => $user->id,
            'email' => $user->email,
            'status' => $status,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'subtotal' => $baseTotal,
            'discount_total' => 0,
            'total' => $baseTotal,
            'base_subtotal' => $baseTotal,
            'base_discount_total' => 0,
            'base_total' => $baseTotal,
            'paid_at' => in_array($status, [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED, Order::STATUS_REFUNDED], true) ? now()->subHour() : null,
        ], $orderOverrides));

        if ($course !== null) {
            $order->items()->create(array_merge([
                'item_type' => 'course',
                'item_id' => $course->getKey(),
                'name' => $course->displayName() ?: 'Course',
                'price' => $baseTotal,
                'base_price' => $baseTotal,
                'discount_amount' => 0,
                'total' => $baseTotal,
                'instructor_id' => $instructor->id,
                'commission_rate' => 20,
                'commission_fixed' => 0,
                'commission_amount' => (int) round($baseTotal * 0.2),
                'instructor_earnings' => $baseTotal - (int) round($baseTotal * 0.2),
                'platform_earnings' => (int) round($baseTotal * 0.2),
            ], $itemOverrides));
        }

        return $order;
    }

    protected function makeRefund(Order $order, array $overrides = []): Refund
    {
        $status = $overrides['status'] ?? Refund::STATUS_REQUESTED;
        $amount = (int) ($overrides['base_amount'] ?? 1000);

        return Refund::query()->create(array_merge([
            'order_id' => $order->getKey(),
            'user_id' => $order->user_id,
            'amount' => $amount,
            'base_amount' => $amount,
            'currency' => $order->currency,
            'reason' => 'Changed my mind',
            'status' => $status,
            'requested_at' => now()->subHour(),
            'completed_at' => $status === Refund::STATUS_COMPLETED ? now() : null,
        ], $overrides));
    }

    protected function makePayout(User $user, array $overrides = []): PayoutRequest
    {
        $wallet = Wallet::query()->firstOrCreate(
            ['user_id' => $user->id, 'kind' => Wallet::KIND_INSTRUCTOR],
            ['pending_balance' => 0, 'available_balance' => 0, 'reserved_balance' => 0, 'paid_balance' => 0]
        );

        return PayoutRequest::query()->create(array_merge([
            'user_id' => $user->id,
            'wallet_id' => $wallet->getKey(),
            'amount' => 5000,
            'status' => PayoutRequest::STATUS_REQUESTED,
            'requested_at' => now()->subHour(),
        ], $overrides));
    }
}
