<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonProgress;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Services\Learning\LearningAccess;
use Modules\Lms\Services\Learning\LearningLinks;
use Modules\Lms\Services\Learning\ProgressService;

class CourseController extends Controller
{
    public function __construct(
        protected LearningAccess $access,
        protected ProgressService $progress,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = Enrollment::query()
            ->where('user_id', $user->getKey())
            ->whereNotIn('status', [Enrollment::STATUS_REVOKED])
            ->whereNull('revoked_at');

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->where(function ($query): void {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->count(),
            'completed' => (clone $baseQuery)->where('status', Enrollment::STATUS_COMPLETED)->count(),
            'expired' => (clone $baseQuery)
                ->where(function ($query): void {
                    $query->where('status', Enrollment::STATUS_EXPIRED)
                        ->orWhere(function ($query): void {
                            $query->where('status', Enrollment::STATUS_ACTIVE)
                                ->whereNotNull('expires_at')
                                ->where('expires_at', '<=', now());
                        });
                })
                ->count(),
        ];

        $status = in_array($status, ['active', 'completed', 'expired'], true) ? $status : '';

        $query = (clone $baseQuery)
            ->with(['course.translations', 'course.category.translations'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('course.translations', function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', function ($query): void {
                $query->where('status', Enrollment::STATUS_ACTIVE)
                    ->where(function ($query): void {
                        $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    });
            })
            ->when($status === 'completed', fn ($query) => $query->where('status', Enrollment::STATUS_COMPLETED))
            ->when($status === 'expired', function ($query): void {
                $query->where(function ($query): void {
                    $query->where('status', Enrollment::STATUS_EXPIRED)
                        ->orWhere(function ($query): void {
                            $query->where('status', Enrollment::STATUS_ACTIVE)
                                ->whereNotNull('expires_at')
                                ->where('expires_at', '<=', now());
                        });
                });
            })
            ->orderByDesc('granted_at');

        $enrollments = $query->paginate(12)->withQueryString();

        $courseIds = $enrollments->getCollection()
            ->pluck('course_id')
            ->map(fn ($id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        $progressMap = CourseProgress::query()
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

        $items = $enrollments->getCollection()->map(function (Enrollment $enrollment) use ($user, $progressMap, $completedLessons): array {
            $course = $enrollment->course;
            $record = $progressMap->get((string) $enrollment->course_id);

            $learnParams = ['course' => $enrollment->course_id];

            if ($record?->last_lesson_id !== null) {
                $learnParams['lesson'] = $record->last_lesson_id;
            }

            $state = ($enrollment->status === Enrollment::STATUS_ACTIVE && $course !== null && ! $enrollment->isExpired())
                ? $this->progress->completionState($user, $course)
                : null;

            return [
                'enrollment' => $enrollment,
                'course' => $course,
                'progress_percent' => $record !== null ? (float) $record->progress_percent : (float) ($state['percent'] ?? 0),
                'lessons_completed' => (int) ($completedLessons[$enrollment->course_id] ?? 0),
                'lessons_required' => $state['required'] ?? null,
                'completed' => $enrollment->status === Enrollment::STATUS_COMPLETED || $record?->completed_at !== null,
                'expired' => $enrollment->isExpired(),
                'can_learn' => $course !== null ? $this->access->canAccess($user, $course) : false,
                'learn_url' => LearningLinks::route('student.learn', $learnParams),
            ];
        });

        return view('frontend.student.courses.index', [
            'title' => __('lms_learning.student.courses.title'),
            'items' => $items,
            'enrollments' => $enrollments,
            'counts' => $counts,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        $user = $request->user();

        $enrollment = Enrollment::query()
            ->forUserCourse((string) $user->getKey(), (string) $course->getKey())
            ->whereNull('revoked_at')
            ->whereNotIn('status', [Enrollment::STATUS_REVOKED])
            ->orderByDesc('granted_at')
            ->first();

        if ($enrollment === null && ! $this->access->ownsCourse($user, $course)) {
            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        $course->load([
            'translations',
            'instructor',
            'category.translations',
            'chapters' => fn ($query) => $query->where('is_published', true)->orderBy('position')->with([
                'translations',
                'lessons' => fn ($query) => $query->where('is_published', true)->orderBy('position')->with('translations'),
            ]),
        ]);

        $lessons = Lesson::query()
            ->where('course_id', $course->getKey())
            ->where('is_published', true)
            ->whereNull('chapter_id')
            ->with('translations')
            ->orderBy('position')
            ->get();

        $allLessons = $course->chapters
            ->flatMap(fn ($chapter) => $chapter->lessons)
            ->concat($lessons)
            ->values();

        $state = $this->progress->completionState($user, $course);
        $record = CourseProgress::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->getKey())
            ->first();

        $lessonProgress = LessonProgress::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->getKey())
            ->get()
            ->keyBy(fn (LessonProgress $item): string => (string) $item->lesson_id);

        $completedMap = [];

        foreach ($allLessons as $item) {
            $id = (string) $item->getKey();
            $completedMap[$id] = ($state['lessons'][$id] ?? false)
                || ($lessonProgress->get($id)?->isCompleted() ?? false);
        }

        $resumeLessonId = $record?->last_lesson_id ?? $allLessons->first()?->getKey();

        $learnParams = ['course' => $course->getKey()];

        if ($resumeLessonId !== null) {
            $learnParams['lesson'] = $resumeLessonId;
        }

        $quizzes = Quiz::query()
            ->where('course_id', $course->getKey())
            ->where('is_published', true)
            ->orderBy('created_at')
            ->get();

        $assignments = Assignment::query()
            ->where('course_id', $course->getKey())
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at ASC')
            ->get();

        $liveSessions = LiveSession::query()
            ->where('course_id', $course->getKey())
            ->whereIn('status', [LiveSession::STATUS_SCHEDULED, LiveSession::STATUS_LIVE])
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->get();

        return view('frontend.student.courses.show', [
            'title' => $course->displayName(),
            'course' => $course,
            'enrollment' => $enrollment,
            'progress' => $record,
            'state' => $state,
            'completedMap' => $completedMap,
            'lessonProgress' => $lessonProgress,
            'looseLessons' => $lessons,
            'learnUrl' => LearningLinks::route('student.learn', $learnParams),
            'quizzes' => $quizzes,
            'assignments' => $assignments,
            'liveSessions' => $liveSessions,
            'canLearn' => $this->access->canAccess($user, $course),
        ]);
    }
}
