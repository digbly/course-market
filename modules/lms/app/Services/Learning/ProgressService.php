<?php

namespace Modules\Lms\Services\Learning;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Collection;
use Modules\Lms\Models\AssignmentSubmission;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonProgress;
use Modules\Lms\Models\LiveAttendance;
use Modules\Lms\Models\QuizAttempt;
use Modules\Lms\Services\NotificationService;
use Modules\Lms\Support\LmsException;
use Throwable;

/**
 * Tracks lesson progress, computes required-lesson course progress and
 * triggers course completion (enrollment status, notifications, certificate).
 */
class ProgressService
{
    public const DEFAULT_THRESHOLD = 90.0;

    public function __construct(
        protected LearningAccess $access,
        protected NotificationService $notifications,
    ) {}

    /**
     * Save watch/read progress for a lesson. Completion is never granted on
     * open alone: it needs the configured position threshold or an explicit
     * mark-complete call.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function record(User $user, Lesson $lesson, array $attributes = []): LessonProgress
    {
        $lesson->loadMissing(['course', 'media']);

        if (! $lesson->is_published || $lesson->course === null) {
            throw new LmsException(__('lms_learning.errors.lesson_unavailable'));
        }

        if (! $this->access->isEnrolled($user, $lesson->course_id)) {
            throw new LmsException(__('lms_learning.errors.not_enrolled'));
        }

        if (! $lesson->isAvailableFor($user) && ! $this->access->ownsCourse($user, $lesson->course_id)) {
            throw new LmsException(__('lms_learning.errors.lesson_locked'));
        }

        $progress = LessonProgress::query()
            ->where('user_id', $user->getKey())
            ->where('lesson_id', $lesson->getKey())
            ->first();

        $isNew = $progress === null;

        if ($isNew) {
            $progress = new LessonProgress([
                'user_id' => (string) $user->getKey(),
                'course_id' => (string) $lesson->course_id,
                'lesson_id' => (string) $lesson->getKey(),
                'status' => LessonProgress::STATUS_NOT_STARTED,
                'progress_seconds' => 0,
                'duration_seconds' => 0,
                'percent' => 0,
            ]);
        }

        $existingDuration = (int) ($progress->duration_seconds ?? 0);
        $inputDuration = $this->intValue($attributes['duration'] ?? $attributes['duration_seconds'] ?? null);
        $lessonDuration = (int) ($lesson->duration_seconds ?? 0);
        $duration = max($existingDuration, $inputDuration, $lessonDuration);

        $progress->duration_seconds = $duration;

        $currentTime = array_key_exists('current_time', $attributes) || array_key_exists('progress_seconds', $attributes)
            ? $this->intValue($attributes['current_time'] ?? $attributes['progress_seconds'] ?? 0)
            : (int) ($progress->progress_seconds ?? 0);

        $currentTime = max(0, $currentTime);

        if ($duration > 0) {
            $currentTime = min($currentTime, $duration);
        }

        $computedPercent = 0.0;

        if ($duration > 0) {
            $computedPercent = round(($currentTime / $duration) * 100, 2);
        } elseif (isset($attributes['percent']) && is_numeric($attributes['percent'])) {
            $computedPercent = round((float) $attributes['percent'], 2);
        }

        $computedPercent = max(0.0, min(100.0, $computedPercent));

        $explicitCompleted = $this->boolValue($attributes['completed'] ?? false);
        $wasCompleted = ! $isNew && $progress->isCompleted();
        $threshold = $this->thresholdFor($lesson);

        $existingPercent = (float) ($progress->percent ?? 0);
        $percent = $explicitCompleted || $wasCompleted
            ? 100.0
            : max($existingPercent, $computedPercent);

        $autoCompleted = $duration > 0
            && $percent >= $threshold
            && ($currentTime > 0 || $existingPercent > 0);

        $completed = $explicitCompleted || $wasCompleted || $autoCompleted;

        $progress->progress_seconds = $duration > 0
            ? min($duration, max($currentTime, $wasCompleted ? (int) $progress->progress_seconds : 0))
            : max($currentTime, $wasCompleted ? (int) $progress->progress_seconds : 0);

        if ($completed) {
            $progress->percent = 100.0;
            $progress->status = LessonProgress::STATUS_COMPLETED;
            $progress->completed_at = $progress->completed_at ?? now();
        } else {
            $progress->percent = round(min(100.0, $percent), 2);
            $progress->status = LessonProgress::STATUS_IN_PROGRESS;
            $progress->completed_at = null;
        }

        $progress->last_viewed_at = now();
        $progress->save();

        $this->recalculateCourseProgress($user, $lesson->course, (string) $lesson->getKey());

        return $progress->fresh();
    }

    public function markLessonComplete(User $user, Lesson $lesson): LessonProgress
    {
        return $this->record($user, $lesson, ['completed' => true]);
    }

    /**
     * Remember the lesson the student last opened without marking it complete.
     */
    public function touchLastLesson(User $user, Course $course, Lesson $lesson): CourseProgress
    {
        $progress = CourseProgress::query()->firstOrNew([
            'user_id' => (string) $user->getKey(),
            'course_id' => (string) $course->getKey(),
        ]);

        $progress->last_lesson_id = (string) $lesson->getKey();
        $progress->save();

        return $progress;
    }

    /**
     * Evaluate course progress over required, published lessons.
     *
     * @return array{
     *     percent: float,
     *     required: int,
     *     completed: int,
     *     complete: bool,
     *     lessons: array<string, bool>,
     *     conditions: array<string, mixed>
     * }
     */
    public function completionState(User $user, Course $course): array
    {
        $conditions = $course->completionConditions();

        $lessons = Lesson::query()
            ->where('course_id', $course->getKey())
            ->where('is_published', true)
            ->where('is_required', true)
            ->where(function ($query): void {
                $query->whereNull('chapter_id')
                    ->orWhereHas('chapter', fn ($chapter) => $chapter->where('is_published', true));
            })
            ->orderBy('position')
            ->orderBy('created_at')
            ->get();

        $progressMap = LessonProgress::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->getKey())
            ->get()
            ->keyBy(fn (LessonProgress $item): string => (string) $item->lesson_id);

        $attempts = QuizAttempt::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->getKey())
            ->whereNotNull('submitted_at')
            ->where('status', '!=', QuizAttempt::STATUS_IN_PROGRESS)
            ->get()
            ->groupBy(fn (QuizAttempt $attempt): string => (string) $attempt->quiz_id);

        $submissions = AssignmentSubmission::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->getKey())
            ->get()
            ->groupBy(fn (AssignmentSubmission $submission): string => (string) $submission->assignment_id);

        $liveSessionIds = $lessons
            ->where('type', Lesson::TYPE_LIVE)
            ->pluck('live_session_id')
            ->filter()
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all();

        $attendedSessionIds = $liveSessionIds === []
            ? []
            : LiveAttendance::query()
                ->where('user_id', $user->getKey())
                ->whereIn('live_session_id', $liveSessionIds)
                ->whereIn('status', [LiveAttendance::STATUS_ATTENDED, LiveAttendance::STATUS_PARTIAL])
                ->pluck('live_session_id')
                ->map(fn ($id): string => (string) $id)
                ->all();

        $requireLessons = (bool) ($conditions['complete_lessons'] ?? true);
        $requirePassQuizzes = (bool) ($conditions['pass_quizzes'] ?? true);
        $requireSubmitAssignments = (bool) ($conditions['submit_assignments'] ?? true);

        $lessonStates = [];
        $completedCount = 0;

        foreach ($lessons as $lesson) {
            $lessonId = (string) $lesson->getKey();
            $lessonProgress = $progressMap->get($lessonId);
            $lessonDone = $lessonProgress !== null && $lessonProgress->isCompleted();

            $done = match ($lesson->type) {
                Lesson::TYPE_QUIZ => $this->quizLessonCompleted(
                    $lesson,
                    $requirePassQuizzes,
                    $attempts->get((string) $lesson->quiz_id) ?? collect(),
                    $lessonDone
                ),
                Lesson::TYPE_ASSIGNMENT => $this->assignmentLessonCompleted(
                    $lesson,
                    $requireSubmitAssignments,
                    $submissions->get((string) $lesson->assignment_id) ?? collect(),
                    $lessonDone
                ),
                Lesson::TYPE_LIVE => $requireLessons
                    ? ($lessonDone || ($lesson->live_session_id !== null && in_array((string) $lesson->live_session_id, $attendedSessionIds, true)))
                    : true,
                default => $requireLessons ? $lessonDone : true,
            };

            $lessonStates[$lessonId] = (bool) $done;

            if ($done) {
                $completedCount++;
            }
        }

        $required = $lessons->count();
        $percent = $required > 0 ? round(($completedCount / $required) * 100, 2) : 0.0;

        return [
            'percent' => $percent,
            'required' => $required,
            'completed' => $completedCount,
            'complete' => $required > 0 && $completedCount === $required,
            'lessons' => $lessonStates,
            'conditions' => $conditions,
        ];
    }

    /**
     * Recalculate and persist course progress; triggers completion once.
     */
    public function recalculateCourseProgress(User $user, Course|string $course, ?string $lastLessonId = null): CourseProgress
    {
        $courseModel = $course instanceof Course ? $course : Course::query()->find($course);

        if ($courseModel === null) {
            return new CourseProgress;
        }

        $state = $this->completionState($user, $courseModel);

        $progress = CourseProgress::query()->firstOrNew([
            'user_id' => (string) $user->getKey(),
            'course_id' => (string) $courseModel->getKey(),
        ]);

        $progress->progress_percent = $state['percent'];

        if ($lastLessonId !== null) {
            $progress->last_lesson_id = $lastLessonId;
        }

        $justCompleted = false;

        if ($state['complete'] && $progress->completed_at === null) {
            $progress->completed_at = now();
            $justCompleted = true;
        }

        $progress->save();

        if ($justCompleted) {
            $this->handleCourseCompletion($user, $courseModel, $progress);
        }

        return $progress->fresh();
    }

    public function isCourseComplete(User $user, Course $course): bool
    {
        $existing = CourseProgress::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->getKey())
            ->first();

        if ($existing !== null && $existing->completed_at !== null) {
            return true;
        }

        return $this->completionState($user, $course)['complete'];
    }

    public function thresholdFor(Lesson $lesson): float
    {
        $settings = is_array($lesson->settings) ? $lesson->settings : [];
        $raw = $settings['completion_threshold'] ?? $settings['progress_threshold'] ?? null;

        if ($raw === null || $raw === '') {
            $raw = config('lms.learning.completion_threshold', self::DEFAULT_THRESHOLD);
        }

        $value = (float) $raw;

        if ($value <= 0) {
            $value = self::DEFAULT_THRESHOLD;
        }

        // Accept fractions such as 0.9 as well as whole percentages.
        if ($value > 0 && $value <= 1.0) {
            $value *= 100;
        }

        return max(1.0, min(100.0, $value));
    }

    /**
     * @param  Collection<int, QuizAttempt>  $attempts
     */
    protected function quizLessonCompleted(Lesson $lesson, bool $requirePass, $attempts, bool $lessonDone): bool
    {
        if (! $requirePass) {
            return true;
        }

        if ($lesson->quiz_id === null) {
            return $lessonDone;
        }

        $passed = $attempts->contains(fn (QuizAttempt $attempt): bool => $attempt->passed === true);

        return $passed;
    }

    /**
     * @param  Collection<int, AssignmentSubmission>  $submissions
     */
    protected function assignmentLessonCompleted(Lesson $lesson, bool $requireSubmit, $submissions, bool $lessonDone): bool
    {
        if (! $requireSubmit) {
            return true;
        }

        if ($lesson->assignment_id === null) {
            return $lessonDone;
        }

        return $submissions->contains(fn (AssignmentSubmission $submission): bool => in_array(
            $submission->status,
            [
                AssignmentSubmission::STATUS_SUBMITTED,
                AssignmentSubmission::STATUS_UNDER_REVIEW,
                AssignmentSubmission::STATUS_GRADED,
            ],
            true
        ));
    }

    protected function handleCourseCompletion(User $user, Course $course, CourseProgress $progress): void
    {
        try {
            Enrollment::query()
                ->forUserCourse((string) $user->getKey(), (string) $course->getKey())
                ->where('status', Enrollment::STATUS_ACTIVE)
                ->update([
                    'status' => Enrollment::STATUS_COMPLETED,
                    'updated_at' => now(),
                ]);
        } catch (Throwable $exception) {
            report($exception);
        }

        $courseName = $course->displayName() ?: (string) $course->getKey();

        try {
            $this->notifications->send(
                (string) $user->getKey(),
                'course.completed',
                ['course' => $courseName],
                LearningLinks::route('student.courses.show', ['course' => $course->getKey()]),
                null,
                null,
                true
            );
        } catch (Throwable $exception) {
            report($exception);
        }

        if (! $this->certificateEnabled($course)) {
            return;
        }

        try {
            $certificateService = app(CertificateService::class);
            $certificateService->issue($user, $course);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    protected function certificateEnabled(Course $course): bool
    {
        $conditions = $course->completionConditions();

        $value = $conditions['issue_certificate'] ?? $conditions['certificate'] ?? true;

        if (is_string($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) $value;
    }

    protected function intValue(mixed $value): int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return 0;
        }

        return (int) round((float) $value);
    }

    protected function boolValue(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
