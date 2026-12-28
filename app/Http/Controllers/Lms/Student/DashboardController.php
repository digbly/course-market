<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\LessonProgress;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Models\QuizAttempt;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\Learning\LearningLinks;
use Modules\Lms\Services\Learning\ProgressService;
use Throwable;

class DashboardController extends Controller
{
    public function index(Request $request, ProgressService $progress): View
    {
        $user = $request->user();

        $enrollments = Enrollment::query()
            ->where('user_id', $user->getKey())
            ->whereIn('status', [Enrollment::STATUS_ACTIVE, Enrollment::STATUS_COMPLETED])
            ->whereNull('revoked_at')
            ->with(['course.translations', 'course.category.translations'])
            ->orderByDesc('granted_at')
            ->get()
            ->filter(fn (Enrollment $enrollment): bool => $enrollment->course !== null)
            ->values();

        $courseIds = $enrollments
            ->pluck('course_id')
            ->map(fn ($id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        $courseProgress = CourseProgress::query()
            ->where('user_id', $user->getKey())
            ->whereIn('course_id', $courseIds)
            ->get()
            ->keyBy(fn (CourseProgress $item): string => (string) $item->course_id);

        $completedLessons = LessonProgress::query()
            ->where('user_id', $user->getKey())
            ->whereIn('course_id', $courseIds)
            ->where('status', LessonProgress::STATUS_COMPLETED)
            ->selectRaw('course_id, count(*) as total')
            ->groupBy('course_id')
            ->pluck('total', 'course_id');

        $courses = $enrollments->map(function (Enrollment $enrollment) use ($user, $progress, $courseProgress, $completedLessons): array {
            $course = $enrollment->course;
            $record = $courseProgress->get((string) $course->getKey());
            $state = $progress->completionState($user, $course);

            $lastLessonId = $record?->last_lesson_id;

            $params = ['course' => $course->getKey()];

            if ($lastLessonId !== null) {
                $params['lesson'] = $lastLessonId;
            }

            return [
                'enrollment' => $enrollment,
                'course' => $course,
                'progress_percent' => $record !== null ? (float) $record->progress_percent : (float) $state['percent'],
                'lessons_completed' => (int) ($completedLessons[$course->getKey()] ?? 0),
                'lessons_required' => (int) $state['required'],
                'completed' => $record?->completed_at !== null || $enrollment->status === Enrollment::STATUS_COMPLETED || $state['complete'],
                'last_lesson_id' => $lastLessonId,
                'continue_url' => LearningLinks::route('student.learn', $params),
            ];
        })->all();

        $upcomingLive = LiveSession::query()
            ->whereIn('course_id', $courseIds)
            ->whereIn('status', [LiveSession::STATUS_SCHEDULED, LiveSession::STATUS_LIVE])
            ->where('ends_at', '>=', now())
            ->with(['course.translations'])
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        $upcomingAssignments = Assignment::query()
            ->whereIn('course_id', $courseIds)
            ->whereDoesntHave('submissions', fn ($query) => $query->where('user_id', $user->getKey()))
            ->with(['course.translations'])
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at ASC')
            ->limit(5)
            ->get();

        $quizzes = Quiz::query()
            ->whereIn('course_id', $courseIds)
            ->where('is_published', true)
            ->with(['course.translations'])
            ->whereDoesntHave('attempts', function ($query) use ($user): void {
                $query->where('user_id', $user->getKey())
                    ->where(function ($query): void {
                        $query->where('passed', true)
                            ->orWhere('status', QuizAttempt::STATUS_PENDING_REVIEW);
                    });
            })
            ->limit(10)
            ->get()
            ->filter(function (Quiz $quiz) use ($user): bool {
                if ($quiz->max_attempts === null || (int) $quiz->max_attempts <= 0) {
                    return true;
                }

                return QuizAttempt::query()
                    ->where('quiz_id', $quiz->getKey())
                    ->where('user_id', $user->getKey())
                    ->count() < (int) $quiz->max_attempts;
            })
            ->take(5)
            ->values();

        $certificates = Certificate::query()
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->with(['course.translations'])
            ->latest('issued_at')
            ->limit(5)
            ->get();

        $notifications = collect();

        try {
            $notifications = UserNotification::query()
                ->where('user_id', $user->getKey())
                ->whereNull('read_at')
                ->latest()
                ->limit(5)
                ->get();
        } catch (Throwable) {
            $notifications = collect();
        }

        $categoryIds = $enrollments
            ->pluck('course.category_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $recommendedQuery = Course::query()
            ->published()
            ->with(['translations', 'category.translations', 'instructor'])
            ->when($courseIds !== [], fn ($query) => $query->whereNotIn('id', $courseIds));

        if ($categoryIds !== []) {
            $categoryMatches = (clone $recommendedQuery)
                ->whereIn('category_id', $categoryIds)
                ->orderByDesc('rating_avg')
                ->orderByDesc('enrollment_count')
                ->limit(4)
                ->get();

            if ($categoryMatches->count() < 4) {
                $fill = (clone $recommendedQuery)
                    ->where(function ($query) use ($categoryMatches): void {
                        if ($categoryMatches->isNotEmpty()) {
                            $query->whereNotIn('id', $categoryMatches->pluck('id')->all());
                        }
                    })
                    ->orderByDesc('rating_avg')
                    ->orderByDesc('enrollment_count')
                    ->limit(4 - $categoryMatches->count())
                    ->get();

                $recommended = $categoryMatches->concat($fill)->values();
            } else {
                $recommended = $categoryMatches;
            }
        } else {
            $recommended = $recommendedQuery
                ->orderByDesc('rating_avg')
                ->orderByDesc('enrollment_count')
                ->limit(4)
                ->get();
        }

        return view('frontend.student.dashboard.index', [
            'title' => __('lms_learning.student.dashboard.title'),
            'courses' => $courses,
            'upcomingLive' => $upcomingLive,
            'upcomingAssignments' => $upcomingAssignments,
            'quizzes' => $quizzes,
            'certificates' => $certificates,
            'notifications' => $notifications,
            'recommended' => $recommended,
        ]);
    }
}
