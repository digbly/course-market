<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Modules\Lms\Models\MediaAsset;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Models\QuizAttempt;
use Modules\Lms\Models\QuizQuestion;
use Modules\Lms\Services\Learning\LearningAccess;
use Modules\Lms\Services\Learning\LearningLinks;
use Modules\Lms\Services\Learning\QuizService;
use Modules\Lms\Support\LmsException;

class QuizController extends Controller
{
    public function __construct(
        protected LearningAccess $access,
        protected QuizService $quiz,
    ) {}

    public function show(Request $request, Quiz $quiz): View
    {
        $user = $request->user();
        $ownsCourse = $this->access->ownsCourse($user, $quiz->course_id);

        if (! $this->access->isEnrolled($user, $quiz->course_id) && ! $ownsCourse) {
            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        if (! $quiz->is_published && ! $ownsCourse) {
            abort(404);
        }

        $quiz->load(['course.translations', 'lesson']);

        $attempts = $this->quiz->attemptHistory($user, $quiz, 10);
        $inProgress = $attempts->first(fn (QuizAttempt $attempt): bool => $attempt->status === QuizAttempt::STATUS_IN_PROGRESS);
        $bestScore = $attempts->whereNotNull('submitted_at')->max('score');

        return view('frontend.student.quizzes.show', [
            'title' => $quiz->title,
            'quiz' => $quiz,
            'questionsCount' => $quiz->questions()->count(),
            'totalPoints' => $quiz->totalPoints(),
            'attempts' => $attempts,
            'inProgress' => $inProgress,
            'remainingAttempts' => $this->quiz->remainingAttempts($quiz, $user),
            'usedAttempts' => $quiz->attempts()->where('user_id', $user->getKey())->count(),
            'bestScore' => $bestScore,
        ]);
    }

    public function storeAttempt(Request $request, Quiz $quiz): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $this->access->isEnrolled($user, $quiz->course_id)) {
            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        try {
            $attempt = $this->quiz->startAttempt($user, $quiz);
        } catch (LmsException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        $url = LearningLinks::route('student.quiz-attempts.show', ['attempt' => $attempt->getKey()]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'attempt_id' => (string) $attempt->getKey(),
                'url' => $url,
            ]);
        }

        return redirect()->to($url ?? url('/student'));
    }

    public function showAttempt(Request $request, QuizAttempt $attempt): View
    {
        $user = $request->user();

        if ((string) $attempt->user_id !== (string) $user->getKey()) {
            abort(403, __('lms.errors.forbidden'));
        }

        $attempt->load(['quiz.course.translations', 'quiz.questions.options']);

        if ($attempt->status === QuizAttempt::STATUS_IN_PROGRESS
            && $this->quiz->isOverdue($attempt, $attempt->quiz)
            && $attempt->quiz !== null) {
            $attempt = $this->quiz->submitAttempt($attempt, [], true);
            $attempt->load(['quiz.course.translations', 'quiz.questions.options']);
        }

        $quiz = $attempt->quiz;

        if ($attempt->status === QuizAttempt::STATUS_IN_PROGRESS) {
            $questions = $this->quiz->questionsForAttempt($attempt);

            $saved = $attempt->answers()
                ->get()
                ->keyBy(fn ($answer): string => (string) $answer->question_id);

            return view('frontend.student.quizzes.attempt', [
                'title' => $quiz?->title ?? __('lms_learning.student.quizzes.title'),
                'attempt' => $attempt,
                'quiz' => $quiz,
                'questions' => $questions,
                'saved' => $saved,
                'remainingSeconds' => $this->quiz->timeRemainingSeconds($attempt),
                'resultUrl' => LearningLinks::route('student.quiz-attempts.show', ['attempt' => $attempt->getKey()]),
                'submitUrl' => LearningLinks::route('student.quiz-attempts.submit', ['attempt' => $attempt->getKey()]),
            ]);
        }

        $answers = $attempt->answers()
            ->with(['question.options'])
            ->get()
            ->keyBy(fn ($answer): string => (string) $answer->question_id);

        return view('frontend.student.quizzes.result', [
            'title' => $quiz?->title ?? __('lms_learning.student.quizzes.title'),
            'attempt' => $attempt,
            'quiz' => $quiz,
            'answers' => $answers,
            'showAnswers' => (bool) ($quiz?->show_answers ?? false),
            'showExplanation' => (bool) ($quiz?->show_explanation ?? false),
            'pending' => $attempt->status === QuizAttempt::STATUS_PENDING_REVIEW,
            'percentage' => $attempt->percentage(),
        ]);
    }

    public function submitAttempt(Request $request, QuizAttempt $attempt): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ((string) $attempt->user_id !== (string) $user->getKey()) {
            abort(403, __('lms.errors.forbidden'));
        }

        $quiz = $attempt->quiz()->with('questions')->first();

        $resultUrl = LearningLinks::route('student.quiz-attempts.show', ['attempt' => $attempt->getKey()]);

        if ($quiz === null) {
            return redirect()->to($resultUrl ?? url('/student'));
        }

        $rawAnswers = [];
        $answersInput = $request->input('answers', []);
        $answersInput = is_array($answersInput) ? $answersInput : [];
        $filesInput = $request->file('answer_files', []);
        $filesInput = is_array($filesInput) ? $filesInput : [];

        foreach ($quiz->questions as $question) {
            $questionId = (string) $question->getKey();

            if ($question->type === QuizQuestion::TYPE_FILE_UPLOAD) {
                $file = $filesInput[$questionId] ?? null;

                if (! $file instanceof UploadedFile && isset($answersInput[$questionId]) && $answersInput[$questionId] instanceof UploadedFile) {
                    $file = $answersInput[$questionId];
                }

                if ($file instanceof UploadedFile) {
                    $rawAnswers[$questionId] = $this->storeUpload($user, $file);
                } elseif (array_key_exists($questionId, $answersInput)) {
                    $rawAnswers[$questionId] = $answersInput[$questionId];
                } else {
                    $rawAnswers[$questionId] = null;
                }

                continue;
            }

            $rawAnswers[$questionId] = $answersInput[$questionId] ?? null;
        }

        try {
            $attempt = $this->quiz->submitAttempt($attempt, $rawAnswers);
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
                'passed' => $attempt->passed,
                'score' => (float) $attempt->score,
                'max_score' => (float) $attempt->max_score,
                'url' => $resultUrl,
            ]);
        }

        return redirect()
            ->to($resultUrl ?? url('/student'))
            ->with('success', __('lms_learning.messages.quiz_submitted'));
    }

    /**
     * @return array{media_id: string, path: string, name: string}
     */
    protected function storeUpload($user, UploadedFile $file): array
    {
        $directory = 'lms/quiz-uploads/'.$user->getKey();
        $path = $file->store($directory, 'local');

        $mime = (string) $file->getMimeType();

        $type = match (true) {
            str_starts_with($mime, 'video/') => MediaAsset::TYPE_VIDEO,
            str_starts_with($mime, 'audio/') => MediaAsset::TYPE_AUDIO,
            str_starts_with($mime, 'image/') => MediaAsset::TYPE_IMAGE,
            default => MediaAsset::TYPE_PDF,
        };

        $asset = MediaAsset::query()->create([
            'owner_id' => (string) $user->getKey(),
            'type' => $type,
            'title' => (string) $file->getClientOriginalName(),
            'original_name' => (string) $file->getClientOriginalName(),
            'path' => (string) $path,
            'disk' => 'local',
            'mime_type' => $mime,
            'size' => (int) $file->getSize(),
            'status' => MediaAsset::STATUS_UPLOADED,
        ]);

        return [
            'media_id' => (string) $asset->getKey(),
            'path' => (string) $path,
            'name' => (string) $file->getClientOriginalName(),
        ];
    }
}
