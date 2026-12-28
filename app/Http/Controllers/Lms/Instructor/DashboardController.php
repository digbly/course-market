<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\OrderItem;
use Throwable;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $userId = (string) $user->getKey();

        $profile = InstructorProfile::query()->where('user_id', $userId)->first();

        $statusCounts = [];
        $totalCourses = 0;
        $studentsCount = 0;
        $revenue = 0;
        $courseIds = [];
        $recentCourses = collect();
        $pendingCourses = collect();
        $upcomingLive = collect();

        try {
            $statusCounts = Course::query()
                ->where('instructor_id', $userId)
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status')
                ->map(fn ($count) => (int) $count)
                ->all();

            $totalCourses = array_sum($statusCounts);
            $courseIds = Course::query()->where('instructor_id', $userId)->pluck('id')->all();

            $recentCourses = Course::query()
                ->with(['translations', 'category.translations'])
                ->where('instructor_id', $userId)
                ->latest()
                ->limit(5)
                ->get();

            $pendingCourses = Course::query()
                ->with('translations')
                ->where('instructor_id', $userId)
                ->whereIn('status', [
                    Course::STATUS_SUBMITTED,
                    Course::STATUS_UNDER_REVIEW,
                    Course::STATUS_CHANGES_REQUESTED,
                ])
                ->latest()
                ->limit(5)
                ->get();
        } catch (Throwable) {
            // Keep the dashboard usable if catalog tables are not migrated yet.
        }

        try {
            if ($courseIds !== [] && class_exists(Enrollment::class) && Schema::hasTable('lms_enrollments')) {
                $studentsCount = (int) Enrollment::query()
                    ->whereIn('course_id', $courseIds)
                    ->whereIn('status', ['active', 'completed'])
                    ->distinct()
                    ->count('user_id');
            }
        } catch (Throwable) {
            $studentsCount = 0;
        }

        try {
            if (class_exists(OrderItem::class) && Schema::hasTable('lms_order_items') && Schema::hasTable('lms_orders')) {
                $revenue = (int) OrderItem::query()
                    ->where('instructor_id', $userId)
                    ->where('item_type', OrderItem::TYPE_COURSE)
                    ->whereHas('order', fn ($query) => $query->where('status', 'paid'))
                    ->sum('instructor_earnings');
            }
        } catch (Throwable) {
            $revenue = 0;
        }

        try {
            if (class_exists(LiveSession::class) && Schema::hasTable('lms_live_sessions')) {
                $upcomingLive = LiveSession::query()
                    ->where('instructor_id', $userId)
                    ->upcoming()
                    ->limit(5)
                    ->get();
            }
        } catch (Throwable) {
            $upcomingLive = collect();
        }

        $pendingCount = (int) (
            ($statusCounts[Course::STATUS_SUBMITTED] ?? 0)
            + ($statusCounts[Course::STATUS_UNDER_REVIEW] ?? 0)
            + ($statusCounts[Course::STATUS_CHANGES_REQUESTED] ?? 0)
        );

        return view('frontend.instructor.dashboard.index', [
            'title' => __('lms_catalog.instructor.dashboard.title'),
            'profile' => $profile,
            'statusCounts' => $statusCounts,
            'totalCourses' => $totalCourses,
            'studentsCount' => $studentsCount,
            'revenue' => $revenue,
            'pendingCount' => $pendingCount,
            'recentCourses' => $recentCourses,
            'pendingCourses' => $pendingCourses,
            'upcomingLive' => $upcomingLive,
        ]);
    }
}
