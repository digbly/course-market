<?php

namespace Modules\Lms\Services\Admin;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\Refund;
use Modules\Lms\Support\Currency;
use Throwable;

/**
 * Builds every admin report dataset from a single filter set so the screen
 * and all export formats (CSV, Excel, PDF) always agree on the numbers.
 */
class ReportBuilder
{
    public const TYPES = ['revenue', 'orders', 'students', 'courses', 'refunds', 'payouts'];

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
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function filters(array $input): array
    {
        $from = $this->parseDate($input['from'] ?? null)?->startOfDay()
            ?? now()->subDays(29)->startOfDay();
        $to = $this->parseDate($input['to'] ?? null)?->endOfDay()
            ?? now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $status = $input['status'] ?? null;
        $status = is_string($status) && in_array($status, Order::STATUSES, true) ? $status : null;

        $type = $input['type'] ?? null;
        $type = is_string($type) && in_array($type, self::TYPES, true) ? $type : 'revenue';

        $instructorId = $input['instructor_id'] ?? null;
        $instructorId = is_string($instructorId) && trim($instructorId) !== '' ? trim($instructorId) : null;

        $courseId = $input['course_id'] ?? null;
        $courseId = is_string($courseId) && trim($courseId) !== '' ? trim($courseId) : null;

        return [
            'from' => $from,
            'to' => $to,
            'from_date' => $from->format('Y-m-d'),
            'to_date' => $to->format('Y-m-d'),
            'instructor_id' => $instructorId,
            'course_id' => $courseId,
            'status' => $status,
            'type' => $type,
        ];
    }

    /**
     * Normalize the active filters into a query-string friendly array.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    public function queryParams(array $filters): array
    {
        return array_filter([
            'from' => $filters['from_date'] ?? null,
            'to' => $filters['to_date'] ?? null,
            'instructor_id' => $filters['instructor_id'] ?? null,
            'course_id' => $filters['course_id'] ?? null,
            'status' => $filters['status'] ?? null,
            'type' => $filters['type'] ?? null,
        ], fn ($value): bool => $value !== null && $value !== '');
    }

    /**
     * @return array<string, string>
     */
    public function instructorOptions(): array
    {
        $options = [];

        try {
            $profiles = InstructorProfile::query()
                ->where('status', InstructorProfile::STATUS_APPROVED)
                ->with('user')
                ->orderBy('display_name')
                ->get();

            foreach ($profiles as $profile) {
                $name = trim($profile->displayName());
                $options[$profile->user_id] = $name !== '' ? $name : (string) $profile->user_id;
            }

            $courseInstructors = Course::query()
                ->whereNotNull('instructor_id')
                ->distinct()
                ->pluck('instructor_id');

            $missing = $courseInstructors->reject(fn ($id): bool => isset($options[$id]))->values();

            if ($missing->isNotEmpty()) {
                $users = User::query()->whereIn('id', $missing)->get(['id', 'name']);

                foreach ($users as $user) {
                    $options[$user->id] = $user->name;
                }
            }
        } catch (Throwable) {
            // Keep the filter usable on an incomplete install.
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public function courseOptions(): array
    {
        $options = [];

        try {
            $courses = Course::query()->with('translations')->orderByDesc('created_at')->limit(500)->get();

            foreach ($courses as $course) {
                $options[$course->getKey()] = $course->displayName() ?: (string) $course->getKey();
            }
        } catch (Throwable) {
            //
        }

        return $options;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(array $filters): array
    {
        $from = $filters['from'];
        $to = $filters['to'];
        $instructorId = $filters['instructor_id'] ?? null;
        $courseId = $filters['course_id'] ?? null;
        $status = $filters['status'] ?? null;

        $orderFilters = function ($query) use ($instructorId, $courseId): void {
            $this->applyOrderItemFilters($query, $instructorId, $courseId);
        };

        $orders = collect();
        $refunds = collect();
        $payouts = collect();
        $enrollments = collect();
        $completedProgress = 0;

        try {
            $ordersQuery = Order::query()
                ->with(['items', 'refunds', 'user'])
                ->whereBetween('created_at', [$from, $to]);

            if ($instructorId !== null || $courseId !== null) {
                $ordersQuery->where(function ($query) use ($instructorId, $courseId): void {
                    $this->applyOrderItemFilters($query, $instructorId, $courseId, 'items');
                });
            }

            if ($status !== null) {
                $ordersQuery->where('status', $status);
            }

            $orders = $ordersQuery->orderByDesc('created_at')->get();
        } catch (Throwable) {
            $orders = collect();
        }

        try {
            $refundsQuery = Refund::query()
                ->with(['order', 'user'])
                ->whereBetween('created_at', [$from, $to]);

            if ($instructorId !== null || $courseId !== null) {
                $refundsQuery->whereHas('order', function ($query) use ($instructorId, $courseId): void {
                    $this->applyOrderItemFilters($query, $instructorId, $courseId, 'items');
                });
            }

            $refunds = $refundsQuery->orderByDesc('created_at')->get();
        } catch (Throwable) {
            $refunds = collect();
        }

        try {
            $payoutsQuery = PayoutRequest::query()
                ->with('user')
                ->whereBetween('created_at', [$from, $to]);

            if ($instructorId !== null) {
                $payoutsQuery->where('user_id', $instructorId);
            }

            $payouts = $payoutsQuery->orderByDesc('created_at')->get();
        } catch (Throwable) {
            $payouts = collect();
        }

        try {
            $enrollmentsQuery = Enrollment::query()->whereBetween('granted_at', [$from, $to]);

            if ($courseId !== null) {
                $enrollmentsQuery->where('course_id', $courseId);
            }

            if ($instructorId !== null) {
                $enrollmentsQuery->whereHas('course', fn ($query) => $query->where('instructor_id', $instructorId));
            }

            $enrollments = $enrollmentsQuery->get();

            $progressQuery = CourseProgress::query()
                ->whereNotNull('completed_at')
                ->whereBetween('completed_at', [$from, $to]);

            if ($courseId !== null) {
                $progressQuery->where('course_id', $courseId);
            }

            if ($instructorId !== null) {
                $progressQuery->whereHas('course', fn ($query) => $query->where('instructor_id', $instructorId));
            }

            $completedProgress = $progressQuery->count();
        } catch (Throwable) {
            $enrollments = collect();
            $completedProgress = 0;
        }

        $paidOrders = $orders
            ->filter(fn (Order $order): bool => in_array($order->status, self::PAID_STATUSES, true))
            ->values();

        $grossRevenue = 0;
        $platformRevenue = 0;
        $instructorEarnings = 0;
        $revenueByBucket = [];
        $courseRevenue = [];
        $courseUnits = [];
        $instructorRows = [];

        foreach ($paidOrders as $order) {
            $baseTotal = max(0, (int) $order->base_total);
            $refunded = (int) $order->refunds
                ->where('status', Refund::STATUS_COMPLETED)
                ->sum('base_amount');
            $net = max(0, $baseTotal - $refunded);
            $ratio = $baseTotal > 0 ? $net / $baseTotal : 0.0;

            $grossRevenue += $net;

            $orderPlatform = 0;
            $orderInstructor = 0;

            foreach ($order->items as $item) {
                $orderPlatform += (int) $item->platform_earnings;
                $orderInstructor += (int) $item->instructor_earnings;

                $netBase = (int) round(((int) $item->base_price - (int) $item->discount_amount) * $ratio);

                if ($item->item_type === OrderItem::TYPE_COURSE) {
                    $courseRevenue[$item->item_id] = ($courseRevenue[$item->item_id] ?? 0) + $netBase;
                    $courseUnits[$item->item_id] = ($courseUnits[$item->item_id] ?? 0) + 1;
                }

                if ($item->instructor_id !== null && $item->instructor_id !== '') {
                    $key = (string) $item->instructor_id;

                    if (! isset($instructorRows[$key])) {
                        $instructorRows[$key] = [
                            'instructor_id' => $key,
                            'name' => '',
                            'items_sold' => 0,
                            'instructor_earnings' => 0,
                            'platform_earnings' => 0,
                        ];
                    }

                    $instructorRows[$key]['items_sold']++;
                    $instructorRows[$key]['instructor_earnings'] += (int) round(((int) $item->instructor_earnings) * $ratio);
                    $instructorRows[$key]['platform_earnings'] += (int) round(((int) $item->platform_earnings) * $ratio);
                }
            }

            $platformRevenue += (int) round($orderPlatform * $ratio);
            $instructorEarnings += (int) round($orderInstructor * $ratio);

            $date = $order->paid_at ?? $order->created_at;

            if ($date !== null) {
                $bucket = $date->format('Y-m-d');
                $revenueByBucket[$bucket] = ($revenueByBucket[$bucket] ?? 0) + $net;
            }
        }

        $instructorNames = $this->instructorNames(array_keys($instructorRows));

        foreach ($instructorRows as $key => $row) {
            $instructorRows[$key]['name'] = $instructorNames[$key] ?? $key;
        }

        usort($instructorRows, fn (array $a, array $b): int => $b['instructor_earnings'] <=> $a['instructor_earnings']);

        // Top courses by revenue (with metadata resolved from the catalog).
        $topCourses = [];

        if ($courseRevenue !== []) {
            try {
                $courses = Course::query()
                    ->with(['translations', 'instructor'])
                    ->whereIn('id', array_keys($courseRevenue))
                    ->get()
                    ->keyBy('id');

                foreach ($courseRevenue as $courseKey => $revenue) {
                    $course = $courses->get($courseKey);

                    $topCourses[] = [
                        'id' => (string) $courseKey,
                        'name' => $course ? ($course->displayName() ?: (string) $courseKey) : (string) $courseKey,
                        'instructor' => $course?->instructor?->name ?? '',
                        'enrollment_count' => $course ? (int) $course->enrollment_count : 0,
                        'rating_avg' => $course ? (float) $course->rating_avg : 0.0,
                        'revenue' => (int) $revenue,
                        'items_sold' => (int) ($courseUnits[$courseKey] ?? 0),
                    ];
                }
            } catch (Throwable) {
                $topCourses = [];
            }

            usort($topCourses, fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);
            $topCourses = array_slice($topCourses, 0, 10);
        }

        // Orders by status (all statuses initialized to zero).
        $ordersByStatus = array_fill_keys(Order::STATUSES, 0);

        foreach ($orders as $order) {
            $key = (string) $order->status;
            $ordersByStatus[$key] = ($ordersByStatus[$key] ?? 0) + 1;
        }

        // Refund summary.
        $refundsByStatus = array_fill_keys(Refund::STATUSES, 0);

        foreach ($refunds as $refund) {
            $key = (string) $refund->status;
            $refundsByStatus[$key] = ($refundsByStatus[$key] ?? 0) + 1;
        }

        $refundsCompleted = $refunds->where('status', Refund::STATUS_COMPLETED);
        $refundsPending = $refunds->filter(fn (Refund $refund): bool => in_array($refund->status, self::PENDING_REFUND_STATUSES, true));

        // Payout summary.
        $payoutsByStatus = array_fill_keys(PayoutRequest::STATUSES, 0);

        foreach ($payouts as $payout) {
            $key = (string) $payout->status;
            $payoutsByStatus[$key] = ($payoutsByStatus[$key] ?? 0) + 1;
        }

        $payoutsPending = $payouts->filter(fn (PayoutRequest $payout): bool => in_array($payout->status, self::PENDING_PAYOUT_STATUSES, true));
        $payoutsPaid = $payouts->where('status', PayoutRequest::STATUS_PAID);

        // Attach payout totals per instructor.
        if ($instructorRows !== []) {
            $pendingByUser = [];
            $paidByUser = [];

            foreach ($payouts as $payout) {
                $uid = (string) $payout->user_id;

                if (in_array($payout->status, self::PENDING_PAYOUT_STATUSES, true)) {
                    $pendingByUser[$uid] = ($pendingByUser[$uid] ?? 0) + (int) $payout->amount;
                }

                if ($payout->status === PayoutRequest::STATUS_PAID) {
                    $paidByUser[$uid] = ($paidByUser[$uid] ?? 0) + (int) $payout->amount;
                }
            }

            foreach ($instructorRows as $index => $row) {
                $instructorRows[$index]['payout_pending'] = (int) ($pendingByUser[$row['instructor_id']] ?? 0);
                $instructorRows[$index]['payout_paid'] = (int) ($paidByUser[$row['instructor_id']] ?? 0);
            }
        }

        // Enrollment / completion stats.
        $enrollmentCount = $enrollments->count();
        $uniqueStudents = $enrollments->pluck('user_id')->unique()->count();
        $completedEnrollments = $enrollments->where('status', Enrollment::STATUS_COMPLETED)->count();
        $completionRate = $enrollmentCount > 0
            ? round(($completedProgress / $enrollmentCount) * 100, 1)
            : 0.0;

        // Top students by enrollment count.
        $students = [];

        if ($enrollmentCount > 0) {
            $grouped = $enrollments->groupBy('user_id');
            $studentIds = $grouped->map(fn (Collection $rows): int => $rows->count())->sortDesc()->take(10)->keys()->all();
            $names = $this->userNames($studentIds, true);

            foreach ($studentIds as $studentId) {
                $rows = $grouped->get($studentId, collect());
                $students[] = [
                    'user_id' => (string) $studentId,
                    'name' => $names[(string) $studentId]['name'] ?? (string) $studentId,
                    'email' => $names[(string) $studentId]['email'] ?? '',
                    'enrollments_count' => $rows->count(),
                    'completed_count' => $rows->where('status', Enrollment::STATUS_COMPLETED)->count(),
                ];
            }
        }

        // Courses table.
        $coursesTable = [];

        try {
            $coursesQuery = Course::query()->with(['translations', 'instructor']);

            if ($instructorId !== null) {
                $coursesQuery->where('instructor_id', $instructorId);
            }

            if ($courseId !== null) {
                $coursesQuery->whereKey($courseId);
            }

            $coursesTable = $coursesQuery
                ->orderByDesc('enrollment_count')
                ->limit(50)
                ->get()
                ->map(fn (Course $course): array => [
                    'id' => $course->getKey(),
                    'name' => $course->displayName() ?: (string) $course->getKey(),
                    'instructor' => $course->instructor?->name ?? '',
                    'status' => (string) $course->status,
                    'price' => (int) $course->price,
                    'enrollment_count' => (int) $course->enrollment_count,
                    'rating_avg' => (float) $course->rating_avg,
                    'revenue' => (int) ($courseRevenue[$course->getKey()] ?? 0),
                ])
                ->all();
        } catch (Throwable) {
            $coursesTable = [];
        }

        $paidCount = $paidOrders->count();

        $summary = [
            'orders_count' => $orders->count(),
            'paid_orders_count' => $paidCount,
            'gross_revenue' => $grossRevenue,
            'platform_revenue' => max(0, $platformRevenue),
            'instructor_earnings' => max(0, $instructorEarnings),
            'average_order_value' => $paidCount > 0 ? (int) round($grossRevenue / $paidCount) : 0,
            'refunds_completed_amount' => (int) $refundsCompleted->sum('base_amount'),
            'refunds_completed_count' => $refundsCompleted->count(),
            'refunds_pending_amount' => (int) $refundsPending->sum('base_amount'),
            'refunds_pending_count' => $refundsPending->count(),
            'payouts_pending_amount' => (int) $payoutsPending->sum('amount'),
            'payouts_pending_count' => $payoutsPending->count(),
            'payouts_paid_amount' => (int) $payoutsPaid->sum('amount'),
            'payouts_paid_count' => $payoutsPaid->count(),
            'enrollments_count' => $enrollmentCount,
            'unique_students' => $uniqueStudents,
            'completed_courses' => $completedProgress,
            'completed_enrollments' => $completedEnrollments,
        ];

        $instructorName = $instructorId !== null
            ? ($this->instructorNames([$instructorId])[$instructorId] ?? $instructorId)
            : null;

        $courseName = null;

        if ($courseId !== null) {
            try {
                $course = Course::query()->with('translations')->find($courseId);
                $courseName = $course ? ($course->displayName() ?: $courseId) : $courseId;
            } catch (Throwable) {
                $courseName = $courseId;
            }
        }

        return [
            'filters' => array_merge($filters, [
                'instructor_name' => $instructorName,
                'course_name' => $courseName,
            ]),
            'base_currency' => Currency::base(),
            'generated_at' => now(),
            'summary' => $summary,
            'orders_by_status' => $ordersByStatus,
            'revenue_by_day' => $this->dailySeries($from, $to, $revenueByBucket),
            'top_courses' => $topCourses,
            'instructor_earnings' => $instructorRows,
            'refunds' => [
                'by_status' => $refundsByStatus,
                'completed_count' => $refundsCompleted->count(),
                'completed_amount' => (int) $refundsCompleted->sum('base_amount'),
                'pending_count' => $refundsPending->count(),
                'pending_amount' => (int) $refundsPending->sum('base_amount'),
            ],
            'refunds_list' => $refunds->take(50)->values(),
            'payouts' => [
                'by_status' => $payoutsByStatus,
                'pending_count' => $payoutsPending->count(),
                'pending_amount' => (int) $payoutsPending->sum('amount'),
                'paid_count' => $payoutsPaid->count(),
                'paid_amount' => (int) $payoutsPaid->sum('amount'),
            ],
            'payouts_list' => $payouts->take(50)->values(),
            'enrollment_stats' => [
                'enrollments_count' => $enrollmentCount,
                'unique_students' => $uniqueStudents,
                'completed_courses' => $completedProgress,
                'completed_enrollments' => $completedEnrollments,
                'completion_rate' => $completionRate,
            ],
            'students' => $students,
            'courses_table' => $coursesTable,
            'orders' => $orders->take(50)->values(),
        ];
    }

    /**
     * Apply the instructor / course filters against the order's items.
     */
    protected function applyOrderItemFilters($query, ?string $instructorId, ?string $courseId, string $relation = 'items'): void
    {
        $closure = function ($itemQuery) use ($instructorId, $courseId): void {
            if ($instructorId !== null) {
                $itemQuery->where('instructor_id', $instructorId);
            }

            if ($courseId !== null) {
                $itemQuery->where('item_type', OrderItem::TYPE_COURSE)->where('item_id', $courseId);
            }
        };

        if ($query instanceof Relation || $query instanceof Builder) {
            $query->whereHas($relation, $closure);
        }
    }

    /**
     * Resolve instructor display names, preferring the approved profile name.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    protected function instructorNames(array $ids): array
    {
        $names = $this->userNames($ids);

        if ($ids === []) {
            return $names;
        }

        try {
            $profiles = InstructorProfile::query()
                ->whereIn('user_id', $ids)
                ->where('status', InstructorProfile::STATUS_APPROVED)
                ->get(['user_id', 'display_name']);

            foreach ($profiles as $profile) {
                $display = trim((string) $profile->display_name);

                if ($display !== '') {
                    $names[(string) $profile->user_id] = $display;
                }
            }
        } catch (Throwable) {
            // Fall back to the user names already resolved.
        }

        return $names;
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, mixed>
     */
    protected function userNames(array $ids, bool $withEmail = false): array
    {
        if ($ids === []) {
            return [];
        }

        $columns = $withEmail ? ['id', 'name', 'email'] : ['id', 'name'];

        try {
            $users = User::query()->whereIn('id', $ids)->get($columns);
        } catch (Throwable) {
            return [];
        }

        $out = [];

        foreach ($users as $user) {
            $out[(string) $user->id] = $withEmail
                ? ['name' => (string) $user->name, 'email' => (string) $user->email]
                : (string) $user->name;
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $buckets
     * @return list<array{date: string, label: string, total: int}>
     */
    protected function dailySeries(Carbon $from, Carbon $to, array $buckets): array
    {
        $series = [];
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

    protected function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value));
        } catch (Throwable) {
            return null;
        }
    }
}
