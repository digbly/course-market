<?php

namespace App\Http\Controllers\Lms\Instructor;

use App\Http\Controllers\Lms\Instructor\Concerns\OwnedCourseHelpers;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Throwable;

class ReportController extends Controller
{
    use OwnedCourseHelpers;

    public function index(Request $request): View
    {
        $user = $request->user();
        $courses = $this->ownedCourses($user);
        $courseIds = $courses->pluck('id')->map(fn ($id): string => (string) $id)->values()->all();

        $from = $this->parseDate($request->query('from'));
        $to = $this->parseDate($request->query('to'));

        $enrollmentCounts = [];
        $completedCounts = [];

        if ($courseIds !== []) {
            $enrollmentCounts = Enrollment::query()
                ->whereIn('course_id', $courseIds)
                ->whereNull('revoked_at')
                ->selectRaw('course_id, count(*) as total')
                ->groupBy('course_id')
                ->pluck('total', 'course_id')
                ->all();

            $completedCounts = CourseProgress::query()
                ->whereIn('course_id', $courseIds)
                ->whereNotNull('completed_at')
                ->selectRaw('course_id, count(*) as total')
                ->groupBy('course_id')
                ->pluck('total', 'course_id')
                ->all();
        }

        $totalEnrollments = (int) Enrollment::query()
            ->whereIn('course_id', $courseIds)
            ->whereNull('revoked_at')
            ->count();

        $totalCompleted = (int) CourseProgress::query()
            ->whereIn('course_id', $courseIds)
            ->whereNotNull('completed_at')
            ->count();

        $completionRate = $totalEnrollments > 0
            ? round(($totalCompleted / $totalEnrollments) * 100, 2)
            : 0.0;

        $averageRating = $courseIds === []
            ? 0.0
            : round((float) $courses->avg('rating_avg'), 2);

        $revenueByCourse = [];
        $revenueTotal = 0;

        try {
            if ($courseIds !== [] && Schema::hasTable('lms_order_items') && Schema::hasTable('lms_orders')) {
                $query = DB::table('lms_order_items')
                    ->join('lms_orders', 'lms_orders.id', '=', 'lms_order_items.order_id')
                    ->where('lms_orders.status', 'paid')
                    ->where('lms_order_items.item_type', 'course')
                    ->whereIn('lms_order_items.item_id', $courseIds)
                    ->where('lms_order_items.instructor_id', (string) $user->getKey())
                    ->when($from !== null, fn ($query) => $query->where('lms_orders.paid_at', '>=', $from->copy()->startOfDay()))
                    ->when($to !== null, fn ($query) => $query->where('lms_orders.paid_at', '<=', $to->copy()->endOfDay()));

                $rows = $query
                    ->selectRaw('lms_order_items.item_id as course_id, sum(lms_order_items.instructor_earnings) as revenue, sum(lms_order_items.base_price) as sales')
                    ->groupBy('lms_order_items.item_id')
                    ->get();

                foreach ($rows as $row) {
                    $revenueByCourse[(string) $row->course_id] = [
                        'revenue' => (int) $row->revenue,
                        'sales' => (int) $row->sales,
                    ];
                }

                $revenueTotal = (int) array_sum(array_column($revenueByCourse, 'revenue'));
            }
        } catch (Throwable) {
            $revenueByCourse = [];
            $revenueTotal = 0;
        }

        $rows = $courses->map(function ($course) use ($enrollmentCounts, $completedCounts, $revenueByCourse): array {
            $id = (string) $course->getKey();
            $enrolled = (int) ($enrollmentCounts[$id] ?? 0);
            $completed = (int) ($completedCounts[$id] ?? 0);
            $revenue = $revenueByCourse[$id] ?? ['revenue' => 0, 'sales' => 0];

            return [
                'course' => $course,
                'enrollments' => $enrolled,
                'completed' => $completed,
                'completion_rate' => $enrolled > 0 ? round(($completed / $enrolled) * 100, 2) : 0.0,
                'rating' => (float) $course->rating_avg,
                'revenue' => $revenue['revenue'],
                'sales' => $revenue['sales'],
            ];
        })->all();

        return view('frontend.instructor.reports.index', [
            'title' => __('lms_learning.instructor.reports.title'),
            'summary' => [
                'courses' => count($courseIds),
                'enrollments' => $totalEnrollments,
                'completed' => $totalCompleted,
                'completion_rate' => $completionRate,
                'average_rating' => $averageRating,
                'revenue' => $revenueTotal,
            ],
            'rows' => $rows,
            'from' => $from?->format('Y-m-d'),
            'to' => $to?->format('Y-m-d'),
        ]);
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
