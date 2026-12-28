<?php

namespace Modules\Lms\Services\Learning;

use Digbly\Core\Auth\Models\User;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\AssignmentSubmission;
use Modules\Lms\Services\NotificationService;
use Modules\Lms\Support\LmsException;
use Throwable;

/**
 * Assignment submission and grading workflow.
 */
class AssignmentService
{
    public function __construct(
        protected LearningAccess $access,
        protected ProgressService $progress,
        protected NotificationService $notifications,
    ) {}

    /**
     * @param  array{text_answer?: ?string, media_id?: ?string}  $data
     */
    public function submit(User $user, Assignment $assignment, array $data): AssignmentSubmission
    {
        $assignment->loadMissing('course');

        if (! $this->access->isEnrolled($user, $assignment->course_id)) {
            throw new LmsException(__('lms_learning.errors.not_enrolled'));
        }

        if ($assignment->isPastDue()) {
            throw new LmsException(__('lms_learning.errors.assignment_due'));
        }

        $latest = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->getKey())
            ->where('user_id', $user->getKey())
            ->orderByDesc('attempt_number')
            ->first();

        if ($latest !== null
            && ! $assignment->allow_resubmit
            && $latest->status !== AssignmentSubmission::STATUS_RETURNED) {
            throw new LmsException(__('lms_learning.errors.resubmit_not_allowed'));
        }

        $text = isset($data['text_answer']) ? trim((string) $data['text_answer']) : null;
        $text = $text === '' ? null : $text;
        $mediaId = isset($data['media_id']) && $data['media_id'] !== '' ? (string) $data['media_id'] : null;

        if (! $assignment->allow_text && $text !== null) {
            throw new LmsException(__('lms_learning.errors.text_not_allowed'));
        }

        if (! $assignment->allow_file && $mediaId !== null) {
            throw new LmsException(__('lms_learning.errors.file_not_allowed'));
        }

        if ($text === null && $mediaId === null) {
            throw new LmsException(__('lms_learning.errors.submission_required'));
        }

        $attemptNumber = ((int) ($latest?->attempt_number ?? 0)) + 1;

        $submission = AssignmentSubmission::query()->create([
            'assignment_id' => (string) $assignment->getKey(),
            'user_id' => (string) $user->getKey(),
            'course_id' => (string) $assignment->course_id,
            'attempt_number' => $attemptNumber,
            'text_answer' => $text,
            'media_id' => $mediaId,
            'status' => AssignmentSubmission::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        try {
            $this->progress->recalculateCourseProgress($user, $assignment->course);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $submission->fresh();
    }

    /**
     * @param  array{status?: string, score?: mixed, feedback?: ?string}  $data
     */
    public function grade(AssignmentSubmission $submission, array $data, User $grader): AssignmentSubmission
    {
        $submission->loadMissing(['assignment.course']);

        $assignment = $submission->assignment;

        if ($assignment === null) {
            throw new LmsException(__('lms_learning.errors.not_found'));
        }

        $status = (string) ($data['status'] ?? AssignmentSubmission::STATUS_GRADED);

        if (! in_array($status, [
            AssignmentSubmission::STATUS_GRADED,
            AssignmentSubmission::STATUS_RETURNED,
            AssignmentSubmission::STATUS_UNDER_REVIEW,
        ], true)) {
            throw new LmsException(__('lms_learning.errors.invalid_state'));
        }

        $score = $data['score'] ?? null;

        if ($score === '' || $score === null) {
            $score = null;
        } else {
            if (! is_numeric($score)) {
                throw new LmsException(__('lms_learning.errors.invalid_score'));
            }

            $score = round((float) $score, 2);

            if ($score < 0 || $score > (float) $assignment->max_score) {
                throw new LmsException(__('lms_learning.errors.invalid_score'));
            }
        }

        if (in_array($status, [AssignmentSubmission::STATUS_GRADED, AssignmentSubmission::STATUS_RETURNED], true) && $score === null) {
            throw new LmsException(__('lms_learning.errors.score_required'));
        }

        $submission->fill([
            'status' => $status,
            'score' => $score,
            'feedback' => isset($data['feedback']) ? trim((string) $data['feedback']) ?: null : null,
            'graded_by' => (string) $grader->getKey(),
            'graded_at' => now(),
        ]);
        $submission->save();

        if (in_array($status, [AssignmentSubmission::STATUS_GRADED, AssignmentSubmission::STATUS_RETURNED], true)) {
            try {
                $this->notifications->send(
                    (string) $submission->user_id,
                    'assignment.graded',
                    [
                        'assignment' => (string) $assignment->title,
                        'course' => $assignment->course?->displayName() ?? '',
                    ],
                    LearningLinks::route('student.assignments.show', ['assignment' => $assignment->getKey()]),
                    null,
                    null,
                    true
                );
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        try {
            $student = User::query()->find($submission->user_id);

            if ($student !== null && $assignment->course !== null) {
                $this->progress->recalculateCourseProgress($student, $assignment->course);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return $submission->fresh();
    }
}
