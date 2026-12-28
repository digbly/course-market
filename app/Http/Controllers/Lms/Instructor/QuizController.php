<?php

namespace App\Http\Controllers\Lms\Instructor;

use App\Http\Controllers\Lms\Instructor\Concerns\OwnedCourseHelpers;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Models\QuizAttempt;
use Modules\Lms\Services\Learning\LearningLinks;
use Modules\Lms\Services\Learning\QuizService;
use Modules\Lms\Support\LmsException;

class QuizController extends Controller
{
    use OwnedCourseHelpers;

    public function __construct(
        protected QuizService $quizService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $ownedIds = $this->ownedCourseIds($user);
        $courseId = (string) $request->query('course_id', '');
        $search = trim((string) $request->query('search', ''));

        $quizzes = Quiz::query()
            ->whereIn('course_id', $ownedIds)
            ->when($courseId !== '' && in_array($courseId, $ownedIds, true), fn ($query) => $query->where('course_id', $courseId))
            ->when($search !== '', fn ($query) => $query->where('title', 'like', "%{$search}%"))
            ->with(['course.translations'])
            ->withCount(['questions', 'attempts'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('frontend.instructor.quizzes.index', [
            'title' => __('lms_learning.instructor.quizzes.title'),
            'quizzes' => $quizzes,
            'courses' => $this->ownedCourses($user),
            'filters' => ['course_id' => $courseId, 'search' => $search],
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request->user(), new Quiz([
            'pass_percent' => 70,
            'shuffle_questions' => false,
            'show_answers' => true,
            'show_explanation' => true,
            'is_published' => true,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request, $user);
        $lesson = $this->validateLessonLink($data['lesson_id'] ?? null, $data['course_id'], Lesson::TYPE_QUIZ);

        $quiz = DB::transaction(function () use ($request, $data, $lesson): Quiz {
            $quiz = Quiz::query()->create([
                'course_id' => $data['course_id'],
                'lesson_id' => $lesson?->getKey(),
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'pass_percent' => (int) $data['pass_percent'],
                'time_limit_minutes' => $data['time_limit_minutes'] ?? null,
                'max_attempts' => $data['max_attempts'] ?? null,
                'shuffle_questions' => $request->boolean('shuffle_questions'),
                'show_answers' => $request->boolean('show_answers'),
                'show_explanation' => $request->boolean('show_explanation'),
                'is_published' => $request->boolean('is_published'),
            ]);

            if ($lesson !== null) {
                $lesson->quiz_id = (string) $quiz->getKey();
                $lesson->save();
            }

            return $quiz;
        });

        return redirect()
            ->to(LearningLinks::route('instructor.quizzes.edit', ['quiz' => $quiz->getKey()]) ?? url('/instructor/quizzes'))
            ->with('success', __('lms_learning.messages.quiz_created'));
    }

    public function edit(Request $request, Quiz $quiz): View
    {
        $this->assertOwnsCourse($request->user(), $quiz->course_id);

        $quiz->load(['questions.options', 'course.translations']);

        return $this->form($request->user(), $quiz);
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $user = $request->user();
        $this->assertOwnsCourse($user, $quiz->course_id);

        $data = $this->validated($request, $user);
        $this->assertOwnsCourse($user, $data['course_id']);

        $lesson = $this->validateLessonLink($data['lesson_id'] ?? null, $data['course_id'], Lesson::TYPE_QUIZ);
        $oldLessonId = $quiz->lesson_id;

        DB::transaction(function () use ($request, $quiz, $data, $lesson, $oldLessonId): void {
            $quiz->fill([
                'course_id' => $data['course_id'],
                'lesson_id' => $lesson?->getKey(),
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'pass_percent' => (int) $data['pass_percent'],
                'time_limit_minutes' => $data['time_limit_minutes'] ?? null,
                'max_attempts' => $data['max_attempts'] ?? null,
                'shuffle_questions' => $request->boolean('shuffle_questions'),
                'show_answers' => $request->boolean('show_answers'),
                'show_explanation' => $request->boolean('show_explanation'),
                'is_published' => $request->boolean('is_published'),
            ]);
            $quiz->save();

            if ($oldLessonId !== null && $oldLessonId !== $quiz->lesson_id) {
                Lesson::query()
                    ->where('id', $oldLessonId)
                    ->where('quiz_id', $quiz->getKey())
                    ->update(['quiz_id' => null, 'updated_at' => now()]);
            }

            if ($lesson !== null) {
                $lesson->quiz_id = (string) $quiz->getKey();
                $lesson->save();
            }
        });

        return redirect()
            ->to(LearningLinks::route('instructor.quizzes.edit', ['quiz' => $quiz->getKey()]) ?? url('/instructor/quizzes'))
            ->with('success', __('lms_learning.messages.quiz_updated'));
    }

    public function destroy(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->assertOwnsCourse($request->user(), $quiz->course_id);

        DB::transaction(function () use ($quiz): void {
            Lesson::query()
                ->where('quiz_id', $quiz->getKey())
                ->update(['quiz_id' => null, 'updated_at' => now()]);

            $quiz->delete();
        });

        return redirect()
            ->to(LearningLinks::route('instructor.quizzes.index') ?? url('/instructor/quizzes'))
            ->with('success', __('lms_learning.messages.quiz_deleted'));
    }

    public function attempts(Request $request): View
    {
        $user = $request->user();
        $ownedIds = $this->ownedCourseIds($user);
        $status = (string) $request->query('status', '');
        $status = in_array($status, [
            QuizAttempt::STATUS_SUBMITTED,
            QuizAttempt::STATUS_PENDING_REVIEW,
            QuizAttempt::STATUS_GRADED,
            QuizAttempt::STATUS_IN_PROGRESS,
        ], true) ? $status : '';
        $quizId = (string) $request->query('quiz_id', '');

        $attempts = QuizAttempt::query()
            ->whereIn('course_id', $ownedIds)
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($quizId !== '', function ($query) use ($quizId, $ownedIds): void {
                $query->where('quiz_id', $quizId)
                    ->whereHas('quiz', fn ($query) => $query->whereIn('course_id', $ownedIds));
            })
            ->with(['quiz.course.translations', 'user', 'answers.question'])
            ->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 ELSE 1 END")
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        $quizzes = Quiz::query()
            ->whereIn('course_id', $ownedIds)
            ->orderBy('title')
            ->get();

        return view('frontend.instructor.quizzes.attempts', [
            'title' => __('lms_learning.instructor.attempts.title'),
            'attempts' => $attempts,
            'quizzes' => $quizzes,
            'filters' => ['status' => $status, 'quiz_id' => $quizId],
        ]);
    }

    public function updateAttempt(Request $request, QuizAttempt $attempt): JsonResponse|RedirectResponse
    {
        $this->assertOwnsCourse($request->user(), $attempt->course_id);

        $validated = $request->validate([
            'grades' => ['nullable', 'array'],
            'grades.*.points_awarded' => ['nullable', 'numeric', 'min:0'],
            'grades.*.feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $grades = [];

        foreach ((array) $request->input('grades', []) as $questionId => $grade) {
            if (! is_array($grade)) {
                continue;
            }

            $grades[(string) $questionId] = [
                'points_awarded' => $grade['points_awarded'] ?? null,
                'feedback' => $grade['feedback'] ?? null,
            ];
        }

        try {
            $attempt = $this->quizService->gradeManually($attempt, $grades);
        } catch (LmsException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'attempt_status' => $attempt->status,
                'score' => (float) $attempt->score,
                'max_score' => (float) $attempt->max_score,
                'passed' => $attempt->passed,
            ]);
        }

        return back()->with('success', __('lms_learning.messages.attempt_graded'));
    }

    protected function form($user, Quiz $quiz): View
    {
        $ownedIds = $this->ownedCourseIds($user);

        $lessonOptions = Lesson::query()
            ->whereIn('course_id', $ownedIds)
            ->where('type', Lesson::TYPE_QUIZ)
            ->where(function ($query) use ($quiz): void {
                $query->whereNull('quiz_id');

                if ($quiz->exists) {
                    $query->orWhere('quiz_id', $quiz->getKey())
                        ->orWhere('id', $quiz->lesson_id);
                }
            })
            ->with(['course.translations', 'translations'])
            ->orderBy('position')
            ->get();

        return view('frontend.instructor.quizzes.form', [
            'title' => __('lms_learning.instructor.quizzes.'.($quiz->exists ? 'edit' : 'create')),
            'quiz' => $quiz,
            'courses' => $this->ownedCourses($user),
            'lessonOptions' => $lessonOptions,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, $user): array
    {
        $data = $request->validate([
            'course_id' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'pass_percent' => ['required', 'integer', 'between:0,100'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'show_answers' => ['nullable', 'boolean'],
            'show_explanation' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'lesson_id' => ['nullable', 'uuid'],
        ]);

        $this->assertOwnsCourse($user, $data['course_id']);

        return $data;
    }

    protected function booleanInput(Request $request, string $key): bool
    {
        return $request->boolean($key);
    }
}
