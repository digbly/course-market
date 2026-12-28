<?php

namespace Modules\Lms\Services\Learning;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Models\QuizAttempt;
use Modules\Lms\Models\QuizAttemptAnswer;
use Modules\Lms\Models\QuizQuestion;
use Modules\Lms\Support\LmsException;
use Throwable;

/**
 * Quiz attempt lifecycle: start/resume, auto grading, manual review and
 * attempt history.
 */
class QuizService
{
    public function __construct(
        protected LearningAccess $access,
        protected ProgressService $progress,
    ) {}

    public function startAttempt(User $user, Quiz $quiz): QuizAttempt
    {
        $quiz->loadMissing('course');

        if (! $quiz->is_published) {
            throw new LmsException(__('lms_learning.errors.quiz_unavailable'));
        }

        if (! $this->access->isEnrolled($user, $quiz->course_id)) {
            throw new LmsException(__('lms_learning.errors.not_enrolled'));
        }

        $inProgress = QuizAttempt::query()
            ->where('quiz_id', $quiz->getKey())
            ->where('user_id', $user->getKey())
            ->where('status', QuizAttempt::STATUS_IN_PROGRESS)
            ->orderByDesc('attempt_number')
            ->first();

        if ($inProgress !== null) {
            if (! $this->isOverdue($inProgress, $quiz)) {
                return $inProgress;
            }

            // An expired in-progress attempt is auto-submitted, then the
            // student may start a fresh attempt if attempts remain.
            $this->submitAttempt($inProgress, [], true);
        }

        $attemptCount = QuizAttempt::query()
            ->where('quiz_id', $quiz->getKey())
            ->where('user_id', $user->getKey())
            ->count();

        $maxAttempts = $quiz->max_attempts;

        if ($maxAttempts !== null && $maxAttempts > 0 && $attemptCount >= $maxAttempts) {
            throw new LmsException(__('lms_learning.errors.max_attempts', ['max' => $maxAttempts]));
        }

        $nextNumber = ((int) QuizAttempt::query()
            ->where('quiz_id', $quiz->getKey())
            ->where('user_id', $user->getKey())
            ->max('attempt_number')) + 1;

        return QuizAttempt::query()->create([
            'quiz_id' => (string) $quiz->getKey(),
            'user_id' => (string) $user->getKey(),
            'course_id' => (string) $quiz->course_id,
            'attempt_number' => $nextNumber,
            'status' => QuizAttempt::STATUS_IN_PROGRESS,
            'score' => 0,
            'max_score' => $quiz->totalPoints(),
            'passed' => null,
            'started_at' => now(),
        ]);
    }

    /**
     * Persist draft answers without grading.
     *
     * @param  array<string, mixed>  $rawAnswers
     */
    public function saveAnswers(QuizAttempt $attempt, array $rawAnswers): void
    {
        $attempt->loadMissing('quiz.questions.options');

        if ($attempt->status !== QuizAttempt::STATUS_IN_PROGRESS || $attempt->quiz === null) {
            return;
        }

        foreach ($attempt->quiz->questions as $question) {
            $questionId = (string) $question->getKey();

            if (! array_key_exists($questionId, $rawAnswers)) {
                continue;
            }

            $normalized = $this->normalizeAnswer($question, $rawAnswers[$questionId]);

            $answer = QuizAttemptAnswer::query()->firstOrNew([
                'attempt_id' => (string) $attempt->getKey(),
                'question_id' => $questionId,
            ]);

            $answer->answer = $normalized;
            $answer->is_correct = null;
            $answer->points_awarded = null;
            $answer->save();
        }

        $this->recalculateMaxScore($attempt);
    }

    /**
     * Submit an attempt: grade auto-gradable questions, mark essay/file
     * questions as pending review when answered, and enforce the time limit
     * using previously saved answers when the window has expired.
     *
     * @param  array<string, mixed>  $rawAnswers
     */
    public function submitAttempt(QuizAttempt $attempt, array $rawAnswers = [], bool $auto = false): QuizAttempt
    {
        $attempt->loadMissing('quiz.questions.options', 'quiz.course');

        if ($attempt->status !== QuizAttempt::STATUS_IN_PROGRESS || $attempt->quiz === null) {
            return $attempt;
        }

        $quiz = $attempt->quiz;
        $questions = $quiz->questions;
        $overdue = $this->isOverdue($attempt, $quiz);

        $savedAnswers = QuizAttemptAnswer::query()
            ->where('attempt_id', $attempt->getKey())
            ->get()
            ->keyBy(fn (QuizAttemptAnswer $answer): string => (string) $answer->question_id);

        $pendingReview = false;
        $score = 0.0;

        DB::transaction(function () use (
            $attempt,
            $questions,
            $rawAnswers,
            $overdue,
            $savedAnswers,
            &$pendingReview,
            &$score
        ): void {
            foreach ($questions as $question) {
                $questionId = (string) $question->getKey();

                $normalized = null;

                if ($overdue) {
                    $saved = $savedAnswers->get($questionId);
                    $normalized = is_array($saved?->answer) ? $saved->answer : null;
                } elseif (array_key_exists($questionId, $rawAnswers)) {
                    $normalized = $this->normalizeAnswer($question, $rawAnswers[$questionId]);
                } else {
                    $saved = $savedAnswers->get($questionId);
                    $normalized = is_array($saved?->answer) ? $saved->answer : null;
                }

                $answer = QuizAttemptAnswer::query()->firstOrNew([
                    'attempt_id' => (string) $attempt->getKey(),
                    'question_id' => $questionId,
                ]);

                $answer->answer = $normalized;
                $answer->feedback = null;

                if ($question->isAutoGradable()) {
                    if ($this->isAnswerEmpty($normalized)) {
                        $answer->is_correct = false;
                        $answer->points_awarded = 0;
                    } else {
                        $result = $this->gradeAutoQuestion($question, $normalized);
                        $answer->is_correct = $result['is_correct'];
                        $answer->points_awarded = $result['points'];
                    }

                    $score += (float) $answer->points_awarded;
                } elseif ($this->isAnswerEmpty($normalized)) {
                    $answer->is_correct = false;
                    $answer->points_awarded = 0;
                } else {
                    // Essay and file upload answers require manual grading.
                    $answer->is_correct = null;
                    $answer->points_awarded = null;
                    $pendingReview = true;
                }

                $answer->save();
            }
        });

        $maxScore = (float) $questions->sum('points');

        $attempt->max_score = $maxScore;
        $attempt->score = round($score, 2);
        $attempt->submitted_at = $overdue && $quiz->time_limit_minutes !== null
            ? $attempt->started_at->copy()->addMinutes((int) $quiz->time_limit_minutes)
            : now();

        if ($quiz->time_limit_minutes !== null && $quiz->time_limit_minutes > 0) {
            $elapsed = max(0, $attempt->started_at->diffInSeconds($attempt->submitted_at));
            $attempt->time_spent_seconds = (int) min($elapsed, (int) $quiz->time_limit_minutes * 60);
        } else {
            $attempt->time_spent_seconds = max(0, (int) $attempt->started_at->diffInSeconds($attempt->submitted_at));
        }

        if ($pendingReview) {
            $attempt->status = QuizAttempt::STATUS_PENDING_REVIEW;
            $attempt->passed = null;
            $attempt->graded_at = null;
        } else {
            $attempt->status = QuizAttempt::STATUS_SUBMITTED;
            $attempt->passed = $this->isPassing($score, $maxScore, (int) $quiz->pass_percent);
            $attempt->graded_at = null;
        }

        $attempt->save();

        $this->recalculateProgress($attempt);

        return $attempt->fresh();
    }

    /**
     * Grade essay/file_upload answers manually and recompute the attempt score.
     *
     * @param  array<string, array{points_awarded?: mixed, feedback?: mixed}>  $grades
     */
    public function gradeManually(QuizAttempt $attempt, array $grades): QuizAttempt
    {
        $attempt->loadMissing('quiz.questions');

        if ($attempt->status === QuizAttempt::STATUS_IN_PROGRESS || $attempt->quiz === null) {
            throw new LmsException(__('lms_learning.errors.invalid_state'));
        }

        $manualAnswers = QuizAttemptAnswer::query()
            ->where('attempt_id', $attempt->getKey())
            ->whereHas('question', fn ($query) => $query->whereIn('type', [
                QuizQuestion::TYPE_ESSAY,
                QuizQuestion::TYPE_FILE_UPLOAD,
            ]))
            ->get();

        $pending = false;

        DB::transaction(function () use ($manualAnswers, $grades, &$pending): void {
            foreach ($manualAnswers as $answer) {
                $question = $answer->question;

                if ($question === null) {
                    continue;
                }

                $grade = $grades[(string) $question->getKey()]
                    ?? $grades[(string) $answer->getKey()]
                    ?? null;

                if (! is_array($grade)) {
                    if ($this->isAnswerEmpty(is_array($answer->answer) ? $answer->answer : null)) {
                        continue;
                    }

                    if ($answer->points_awarded === null) {
                        $pending = true;
                    }

                    continue;
                }

                if ($this->isAnswerEmpty(is_array($answer->answer) ? $answer->answer : null)) {
                    continue;
                }

                $points = $grade['points_awarded'] ?? $grade['score'] ?? null;

                if ($points === null || ! is_numeric($points)) {
                    $pending = true;
                    $answer->points_awarded = null;
                    $answer->is_correct = null;
                } else {
                    $maxPoints = (float) $question->points;
                    $points = max(0.0, min($maxPoints, round((float) $points, 2)));

                    $answer->points_awarded = $points;
                    $answer->is_correct = $points >= $maxPoints;
                }

                if (array_key_exists('feedback', $grade)) {
                    $answer->feedback = $grade['feedback'] !== null ? (string) $grade['feedback'] : null;
                }

                $answer->save();
            }
        });

        $answers = QuizAttemptAnswer::query()->where('attempt_id', $attempt->getKey())->get();

        $score = round((float) $answers->sum(fn (QuizAttemptAnswer $answer): float => (float) ($answer->points_awarded ?? 0)), 2);
        $maxScore = (float) $attempt->quiz->questions()->sum('points');

        $attempt->score = $score;
        $attempt->max_score = $maxScore;

        if ($pending) {
            $attempt->status = QuizAttempt::STATUS_PENDING_REVIEW;
            $attempt->passed = null;
            $attempt->graded_at = null;
        } else {
            $attempt->status = QuizAttempt::STATUS_GRADED;
            $attempt->passed = $this->isPassing($score, $maxScore, (int) $attempt->quiz->pass_percent);
            $attempt->graded_at = now();
        }

        $attempt->save();

        $this->recalculateProgress($attempt);

        return $attempt->fresh();
    }

    public function isOverdue(QuizAttempt $attempt, ?Quiz $quiz = null): bool
    {
        $quiz ??= $attempt->quiz;

        if ($quiz === null || $quiz->time_limit_minutes === null || (int) $quiz->time_limit_minutes <= 0) {
            return false;
        }

        if ($attempt->started_at === null) {
            return false;
        }

        $deadline = $attempt->started_at->copy()->addMinutes((int) $quiz->time_limit_minutes);

        return now()->greaterThan($deadline);
    }

    public function timeRemainingSeconds(QuizAttempt $attempt): ?int
    {
        $quiz = $attempt->quiz;

        if ($quiz === null || $quiz->time_limit_minutes === null || (int) $quiz->time_limit_minutes <= 0) {
            return null;
        }

        $deadline = $attempt->started_at->copy()->addMinutes((int) $quiz->time_limit_minutes);

        return max(0, (int) now()->diffInSeconds($deadline, false));
    }

    /**
     * @return Collection<int, QuizQuestion>
     */
    public function questionsForAttempt(QuizAttempt $attempt): Collection
    {
        $quiz = $attempt->quiz;

        if ($quiz === null) {
            return collect();
        }

        $questions = $quiz->questions()->with('options')->get();

        if ($quiz->shuffle_questions) {
            $questions = $questions
                ->sortBy(fn (QuizQuestion $question): string => sprintf('%u', crc32((string) $attempt->getKey().'-'.$question->getKey())))
                ->values();
        }

        return $questions;
    }

    /**
     * @return Collection<int, QuizAttempt>
     */
    public function attemptHistory(User $user, Quiz $quiz, int $limit = 10): Collection
    {
        return QuizAttempt::query()
            ->where('quiz_id', $quiz->getKey())
            ->where('user_id', $user->getKey())
            ->orderByDesc('attempt_number')
            ->limit($limit)
            ->get();
    }

    public function remainingAttempts(?Quiz $quiz, User $user): ?int
    {
        if ($quiz === null || $quiz->max_attempts === null || (int) $quiz->max_attempts <= 0) {
            return null;
        }

        $used = QuizAttempt::query()
            ->where('quiz_id', $quiz->getKey())
            ->where('user_id', $user->getKey())
            ->count();

        return max(0, (int) $quiz->max_attempts - $used);
    }

    /**
     * Normalize raw input for a question into the stored answer JSON shape.
     */
    public function normalizeAnswer(QuizQuestion $question, mixed $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        return match ($question->type) {
            QuizQuestion::TYPE_SINGLE, QuizQuestion::TYPE_TRUE_FALSE => $this->normalizeSingle($question, $raw),
            QuizQuestion::TYPE_MULTIPLE => $this->normalizeMultiple($raw),
            QuizQuestion::TYPE_FILL_BLANK => $this->normalizeFillBlank($raw),
            QuizQuestion::TYPE_ESSAY => $this->normalizeEssay($raw),
            QuizQuestion::TYPE_FILE_UPLOAD => $this->normalizeFile($raw),
            default => null,
        };
    }

    protected function normalizeSingle(QuizQuestion $question, mixed $raw): ?array
    {
        if (is_array($raw)) {
            $value = $raw['option_id'] ?? $raw['value'] ?? null;

            if ($value === null || $value === '') {
                return null;
            }

            $hasOptions = $question->options->isNotEmpty();

            return $hasOptions
                ? ['option_id' => (string) $value, 'value' => (string) $value]
                : ['value' => (string) $value];
        }

        if (! is_scalar($raw) || trim((string) $raw) === '') {
            return null;
        }

        $value = (string) $raw;

        return $question->options->isNotEmpty()
            ? ['option_id' => $value, 'value' => $value]
            : ['value' => $value];
    }

    protected function normalizeMultiple(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return $raw === null || $raw === '' ? null : ['option_ids' => [(string) $raw]];
        }

        $ids = $raw['option_ids'] ?? array_values(array_filter($raw, 'is_scalar'));

        $ids = array_values(array_unique(array_map(
            fn ($id): string => (string) $id,
            array_filter($ids, fn ($id): bool => $id !== null && $id !== '')
        )));

        return $ids === [] ? null : ['option_ids' => $ids];
    }

    protected function normalizeFillBlank(mixed $raw): ?array
    {
        $value = is_array($raw) ? ($raw['value'] ?? '') : $raw;
        $value = trim((string) $value);

        return $value === '' ? null : ['value' => $value];
    }

    protected function normalizeEssay(mixed $raw): ?array
    {
        $value = is_array($raw) ? ($raw['text'] ?? $raw['value'] ?? '') : $raw;
        $value = trim((string) $value);

        return $value === '' ? null : ['text' => $value];
    }

    protected function normalizeFile(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return is_scalar($raw) && trim((string) $raw) !== '' ? ['media_id' => (string) $raw] : null;
        }

        $normalized = array_filter([
            'media_id' => isset($raw['media_id']) ? (string) $raw['media_id'] : null,
            'path' => isset($raw['path']) ? (string) $raw['path'] : null,
            'name' => isset($raw['name']) ? (string) $raw['name'] : null,
        ], fn ($value): bool => $value !== null && $value !== '');

        return $normalized === [] ? null : $normalized;
    }

    /**
     * @return array{is_correct: bool, points: float}
     */
    protected function gradeAutoQuestion(QuizQuestion $question, array $answer): array
    {
        $maxPoints = (float) $question->points;
        $correct = false;

        if (in_array($question->type, [QuizQuestion::TYPE_SINGLE, QuizQuestion::TYPE_TRUE_FALSE], true)) {
            if ($question->options->isNotEmpty()) {
                $correctIds = $question->options
                    ->filter(fn ($option): bool => (bool) $option->is_correct)
                    ->pluck('id')
                    ->map(fn ($id): string => (string) $id)
                    ->all();

                $selected = (string) ($answer['option_id'] ?? $answer['value'] ?? '');

                $correct = $selected !== '' && in_array($selected, $correctIds, true);
            } else {
                $expected = $this->normalizeCorrectList($question->correct_answers);
                $selected = (string) ($answer['value'] ?? $answer['option_id'] ?? '');

                if ($question->type === QuizQuestion::TYPE_TRUE_FALSE) {
                    $expected = array_map(fn (string $value): string => $this->normalizeBoolean($value), $expected);
                    $selected = $this->normalizeBoolean($selected);
                } else {
                    $expected = array_map(fn (string $value): string => $this->normalizeText($value), $expected);
                    $selected = $this->normalizeText($selected);
                }

                $correct = $selected !== '' && in_array($selected, $expected, true);
            }
        } elseif ($question->type === QuizQuestion::TYPE_MULTIPLE) {
            $selected = array_map(fn ($id): string => (string) $id, (array) ($answer['option_ids'] ?? []));

            if ($question->options->isNotEmpty()) {
                $correctIds = $question->options
                    ->filter(fn ($option): bool => (bool) $option->is_correct)
                    ->pluck('id')
                    ->map(fn ($id): string => (string) $id)
                    ->all();
            } else {
                $correctIds = $this->normalizeCorrectList($question->correct_answers);
            }

            $selected = array_values(array_unique(array_filter($selected, fn (string $value): bool => $value !== '')));

            sort($selected);
            sort($correctIds);

            $correct = $selected !== [] && $selected === $correctIds;
        } elseif ($question->type === QuizQuestion::TYPE_FILL_BLANK) {
            $expected = array_map(fn (string $value): string => $this->normalizeText($value), $this->normalizeCorrectList($question->correct_answers));
            $selected = $this->normalizeText((string) ($answer['value'] ?? ''));

            $correct = $selected !== '' && in_array($selected, $expected, true);
        }

        return [
            'is_correct' => $correct,
            'points' => $correct ? $maxPoints : 0.0,
        ];
    }

    public function isAnswerEmpty(?array $answer): bool
    {
        if ($answer === null || $answer === []) {
            return true;
        }

        if (array_key_exists('option_id', $answer) && trim((string) $answer['option_id']) !== '') {
            return false;
        }

        if (isset($answer['option_ids']) && is_array($answer['option_ids']) && $answer['option_ids'] !== []) {
            return false;
        }

        if (array_key_exists('value', $answer) && trim((string) $answer['value']) !== '') {
            return false;
        }

        if (array_key_exists('text', $answer) && trim((string) $answer['text']) !== '') {
            return false;
        }

        foreach (['media_id', 'path', 'name'] as $key) {
            if (array_key_exists($key, $answer) && trim((string) $answer[$key]) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    protected function normalizeCorrectList(mixed $value): array
    {
        if (is_string($value)) {
            $value = preg_split('/[,\n]/', $value) ?: [];
        }

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($item): string => is_scalar($item) ? trim((string) $item) : '',
            $value
        ), fn (string $item): bool => $item !== ''));
    }

    protected function normalizeText(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    protected function normalizeBoolean(string $value): string
    {
        $normalized = mb_strtolower(trim($value));

        return match ($normalized) {
            '1', 'true', 'yes', 'on', 't' => 'true',
            '0', 'false', 'no', 'off', 'f' => 'false',
            default => $normalized,
        };
    }

    protected function isPassing(float $score, float $maxScore, int $passPercent): bool
    {
        if ($maxScore <= 0) {
            return true;
        }

        return round(($score / $maxScore) * 100, 2) >= $passPercent;
    }

    protected function recalculateMaxScore(QuizAttempt $attempt): void
    {
        $attempt->max_score = (float) ($attempt->quiz?->questions()->sum('points') ?? 0);
        $attempt->save();
    }

    protected function recalculateProgress(QuizAttempt $attempt): void
    {
        try {
            $user = User::query()->find($attempt->user_id);
            $quiz = $attempt->quiz;

            if ($user === null || $quiz === null) {
                return;
            }

            $course = $quiz->course;

            if ($course !== null) {
                $this->progress->recalculateCourseProgress($user, $course);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
