<?php

namespace Modules\Lms\Services\Admin;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\Refund;
use Modules\Lms\Support\Currency;
use Throwable;

/**
 * Aggregates the admin dashboard metrics and action queues. Every query is
 * defensive so an empty database (or a fresh install) yields zero values.
 */
class DashboardMetrics
{
    public const PERIODS = ['7d', '30d', '90d', 'all'];

    public const PAID_STATUSES = [
        Order::STATUS_PAID,
        Order::STATUS_PARTIALLY_REFUNDED,
        Order::STATUS_REFUNDED,
    ];

    public const PENDING_PAYOUT_STATUSES = [
        PayoutRequest::STATUS_REQUESTED,
        PayoutRequest::STATUS_UNDER_REVIEW,
        PayoutRequest::STATUS_APPROVED,
        PayoutRequest::STATUS_PROCESSING,
    ];

    public const PENDING_REFUND_STATUSES = [
        Refund::STATUS_REQUESTED,
        Refund::STATUS_UNDER_REVIEW,
        Refund::STATUS_APPROVED,
        Refund::STATUS_PROCESSING,
    ];

    /**
     * Resolve a period key into a concrete date window.
     *
     * @return array{key: string, from: ?Carbon, to: ?Carbon}
     */
    public function resolvePeriod(?string $period): array
    {
        $key = is_string($period) && in_array($period, self::PERIODS, true) ? $period : '30d';

        if ($key === 'all') {
            return ['key' => 'all', 'from' => null, 'to' => null];
        }

        $days = (int) rtrim($key, 'd');

        return [
            'key' => $key,
            'from' => now()->subDays(max(1, $days) - 1)->startOfDay(),
            'to' => now()->endOfDay(),
        ];
    }

    /**
     * @param  array{key: string, from: ?Carbon, to: ?Carbon}  $period
     * @return array<string, mixed>
     */
    public function summary(array $period): array
    {
        $from = $period['from'] ?? null;
        $to = $period['to'] ?? null;
        $hasRange = $from !== null && $to !== null;

        $userModel = config('auth.providers.users.model', User::class);

        $totalUsers = $this->safe(fn (): int => $userModel::query()->count(), 0);

        $newStudents = $this->safe(function () use ($hasRange, $from, $to): int {
            $query = Enrollment::query();

            if ($hasRange) {
                $query->whereBetween('granted_at', [$from, $to]);
            }

            return $query->distinct()->pluck('user_id')->count();
        }, 0);

        $newInstructors = $this->safe(function () use ($hasRange, $from, $to): int {
            $query = InstructorProfile::query()->where('status', InstructorProfile::STATUS_APPROVED);

            if ($hasRange) {
                $query->where(function ($q) use ($from, $to): void {
                    $q->whereBetween('approved_at', [$from, $to])
                        ->orWhere(function ($sub) use ($from, $to): void {
                            $sub->whereNull('approved_at')->whereBetween('created_at', [$from, $to]);
                        });
                });
            }

            return $query->count();
        }, 0);

        $approvedInstructors = $this->safe(
            fn (): int => InstructorProfile::query()->where('status', InstructorProfile::STATUS_APPROVED)->count(),
            0
        );

        $activeCourses = $this->safe(fn (): int => Course::query()->published()->count(), 0);

        $enrollmentsCount = $this->safe(function () use ($hasRange, $from, $to): int {
            $query = Enrollment::query();

            if ($hasRange) {
                $query->whereBetween('granted_at', [$from, $to]);
            }

            return $query->count();
        }, 0);

        $orders = $this->safe(function () use ($hasRange, $from, $to) {
            $query = Order::query()
                ->whereIn('status', self::PAID_STATUSES)
                ->with(['items', 'refunds']);

            if ($hasRange) {
                $query->whereBetween('created_at', [$from, $to]);
            }

            return $query->get();
        }, collect());

        $ordersCount = $orders->count();
        $grossRevenue = 0;
        $platformRevenue = 0;
        $instructorEarnings = 0;

        $revenueMap = [];
        $revenueByBucket = [];

        foreach ($orders as $order) {
            $refunded = (int) $order->refunds
                ->where('status', Refund::STATUS_COMPLETED)
                ->sum('base_amount');
            $baseTotal = max(0, (int) $order->base_total);
            $net = max(0, $baseTotal - $refunded);
            $ratio = $baseTotal > 0 ? $net / $baseTotal : 0.0;

            $grossRevenue += $net;

            $platform = (int) $order->items->sum('platform_earnings');
            $instructor = (int) $order->items->sum('instructor_earnings');

            $platformRevenue += (int) round($platform * $ratio);
            $instructorEarnings += (int) round($instructor * $ratio);

            foreach ($order->items as $item) {
                if ($item->item_type === OrderItem::TYPE_COURSE) {
                    $itemRevenue = (int) round(((int) $item->base_price - (int) $item->discount_amount) * $ratio);
                    $revenueMap[$item->item_id] = ($revenueMap[$item->item_id] ?? 0) + $itemRevenue;
                }
            }

            $date = $order->paid_at ?? $order->created_at;
            $bucket = $date ? ($hasRange ? $date->format('Y-m-d') : $date->format('Y-m')) : null;

            if ($bucket !== null) {
                $revenueByBucket[$bucket] = ($revenueByBucket[$bucket] ?? 0) + $net;
            }
        }

        $completedRefunds = $this->safe(function () use ($hasRange, $from, $to): int {
            $query = Refund::query()->where('status', Refund::STATUS_COMPLETED);

            if ($hasRange) {
                $query->whereBetween('completed_at', [$from, $to]);
            }

            return $query->count();
        }, 0);

        $pendingRefundsCount = $this->safe(
            fn (): int => Refund::query()->whereIn('status', self::PENDING_REFUND_STATUSES)->count(),
            0
        );

        $pendingRefundsAmount = $this->safe(
            fn (): int => (int) Refund::query()->whereIn('status', self::PENDING_REFUND_STATUSES)->sum('base_amount'),
            0
        );

        $pendingPayoutsCount = $this->safe(
            fn (): int => PayoutRequest::query()->whereIn('status', self::PENDING_PAYOUT_STATUSES)->count(),
            0
        );

        $pendingPayoutsAmount = $this->safe(
            fn (): int => (int) PayoutRequest::query()
                ->whereIn('status', self::PENDING_PAYOUT_STATUSES)
                ->sum('amount'),
            0
        );

        $pendingInstructorApplications = $this->safe(
            fn (): int => InstructorProfile::query()
                ->whereIn('status', [InstructorProfile::STATUS_SUBMITTED, InstructorProfile::STATUS_UNDER_REVIEW])
                ->count(),
            0
        );

        $coursesAwaitingReview = $this->safe(
            fn (): int => Course::query()
                ->whereIn('status', [Course::STATUS_SUBMITTED, Course::STATUS_UNDER_REVIEW])
                ->count(),
            0
        );

        $refundRate = $ordersCount > 0 ? round(($completedRefunds / $ordersCount) * 100, 2) : 0.0;
        $conversionRate = $totalUsers > 0 ? round(($ordersCount / $totalUsers) * 100, 2) : 0.0;

        $topCourses = $this->safe(function () use ($revenueMap) {
            return Course::query()
                ->with(['translations', 'instructor'])
                ->orderByDesc('enrollment_count')
                ->orderByDesc('rating_avg')
                ->limit(5)
                ->get()
                ->map(fn (Course $course): array => [
                    'id' => $course->getKey(),
                    'name' => $course->displayName() ?: $course->getKey(),
                    'instructor' => $course->instructor?->name ?? '',
                    'enrollment_count' => (int) $course->enrollment_count,
                    'rating_avg' => (float) $course->rating_avg,
                    'rating_count' => (int) $course->rating_count,
                    'revenue' => (int) ($revenueMap[$course->getKey()] ?? 0),
                ])
                ->all();
        }, []);

        $revenueByDay = $this->buildRevenueSeries($hasRange, $from, $to, $revenueByBucket);

        $latestOrders = $this->safe(
            fn () => Order::query()->with('user')->latest()->limit(8)->get(),
            collect()
        );

        $latestAuditLogs = $this->safe(
            fn () => AuditLog::query()->with('user')->latest()->limit(5)->get(),
            collect()
        );

        return [
            'period' => $period['key'] ?? '30d',
            'from' => $from?->format('Y-m-d'),
            'to' => $to?->format('Y-m-d'),
            'base_currency' => Currency::base(),
            'metrics' => [
                'total_users' => $totalUsers,
                'new_students' => $newStudents,
                'new_instructors' => $newInstructors,
                'approved_instructors' => $approvedInstructors,
                'active_courses' => $activeCourses,
                'enrollments_count' => $enrollmentsCount,
                'orders_count' => $ordersCount,
                'paid_orders_count' => $ordersCount,
                'gross_revenue' => $grossRevenue,
                'platform_revenue' => max(0, $platformRevenue),
                'instructor_earnings' => max(0, $instructorEarnings),
                'pending_payouts_amount' => $pendingPayoutsAmount,
                'pending_payouts_count' => $pendingPayoutsCount,
                'completed_refunds_count' => $completedRefunds,
                'pending_refunds_count' => $pendingRefundsCount,
                'pending_refunds_amount' => $pendingRefundsAmount,
                'pending_instructor_applications' => $pendingInstructorApplications,
                'courses_awaiting_review' => $coursesAwaitingReview,
                'refund_rate' => $refundRate,
                'conversion_rate' => $conversionRate,
            ],
            'revenue_by_day' => $revenueByDay,
            'top_courses' => $topCourses,
            'latest_orders' => $latestOrders,
            'latest_audit_logs' => $latestAuditLogs,
            'queues' => [
                'instructors' => [
                    'count' => $pendingInstructorApplications,
                    'url' => admin_url('/lms/instructors'),
                ],
                'courses' => [
                    'count' => $coursesAwaitingReview,
                    'url' => admin_url('/lms/courses'),
                ],
                'refunds' => [
                    'count' => $pendingRefundsCount,
                    'url' => admin_url('/lms/refunds'),
                ],
                'payouts' => [
                    'count' => $pendingPayoutsCount,
                    'url' => admin_url('/lms/payouts'),
                ],
            ],
        ];
    }

    /**
     * @param  array<string, int>  $buckets
     * @return list<array{date: string, label: string, total: int}>
     */
    protected function buildRevenueSeries(bool $hasRange, ?Carbon $from, ?Carbon $to, array $buckets): array
    {
        $series = [];

        if ($hasRange && $from && $to) {
            $cursor = $from->copy()->startOfDay();
            $end = $to->copy()->startOfDay();
            $guard = 0;

            while ($cursor->lte($end) && $guard < 370) {
                $key = $cursor->format('Y-m-d');
                $series[] = [
                    'date' => $key,
                    'label' => $cursor->format('M j'),
                    'total' => (int) ($buckets[$key] ?? 0),
                ];
                $cursor->addDay();
                $guard++;
            }

            return $series;
        }

        // All-time period: show monthly buckets in ascending order.
        $keys = array_keys($buckets);
        sort($keys);

        foreach ($keys as $key) {
            $date = Carbon::createFromFormat('Y-m', (string) $key);
            $series[] = [
                'date' => (string) $key,
                'label' => $date ? $date->format('M Y') : (string) $key,
                'total' => (int) $buckets[$key],
            ];
        }

        return $series;
    }

    protected function safe(callable $callback, mixed $fallback): mixed
    {
        try {
            return $callback();
        } catch (Throwable) {
            return $fallback;
        }
    }

    /**
     * Guard for table existence checks used in tests / partial installs.
     */
    public function tableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }
}
