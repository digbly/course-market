<?php

namespace Modules\Lms\Tests\Feature\Learning;

use Modules\Lms\Models\AssignmentSubmission;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\Learning\AssignmentService;
use Modules\Lms\Support\LmsException;

class AssignmentServiceTest extends LearningTestCase
{
    public function test_submission_grading_notification_and_invalid_scores(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $assignment = $this->makeAssignment($course, ['max_score' => 100, 'allow_resubmit' => false]);
        $this->enroll($student, $course);

        $service = app(AssignmentService::class);

        $submission = $service->submit($student, $assignment, ['text_answer' => 'First answer']);
        $this->assertSame(AssignmentSubmission::STATUS_SUBMITTED, $submission->status);
        $this->assertSame(1, $submission->attempt_number);
        $this->assertSame('First answer', $submission->text_answer);
        $this->assertNull($submission->score);

        // Resubmission is rejected when allow_resubmit is false.
        try {
            $service->submit($student, $assignment, ['text_answer' => 'Second answer']);
            $this->fail('Expected resubmission exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('Resubmission is not allowed', $exception->getMessage());
        }

        $graded = $service->grade($submission, [
            'status' => AssignmentSubmission::STATUS_GRADED,
            'score' => 85,
            'feedback' => 'Well done',
        ], $instructor);

        $this->assertSame(AssignmentSubmission::STATUS_GRADED, $graded->status);
        $this->assertSame(85.0, (float) $graded->score);
        $this->assertSame('Well done', $graded->feedback);
        $this->assertSame((string) $instructor->getKey(), (string) $graded->graded_by);
        $this->assertNotNull($graded->graded_at);

        $notification = UserNotification::query()
            ->where('user_id', $student->getKey())
            ->where('event', 'assignment.graded')
            ->first();
        $this->assertNotNull($notification);

        try {
            $service->grade($submission, ['status' => AssignmentSubmission::STATUS_GRADED, 'score' => 150], $instructor);
            $this->fail('Expected invalid score exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('score', strtolower($exception->getMessage()));
        }

        try {
            $service->grade($submission, ['status' => AssignmentSubmission::STATUS_GRADED, 'score' => null], $instructor);
            $this->fail('Expected score required exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('score', strtolower($exception->getMessage()));
        }
    }

    public function test_resubmission_and_returned_status_policies(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $assignment = $this->makeAssignment($course, ['allow_resubmit' => true]);
        $this->enroll($student, $course);

        $service = app(AssignmentService::class);

        $first = $service->submit($student, $assignment, ['text_answer' => 'Version 1']);
        $second = $service->submit($student, $assignment, ['text_answer' => 'Version 2']);

        $this->assertSame(1, $first->attempt_number);
        $this->assertSame(2, $second->attempt_number);
        $this->assertSame(2, AssignmentSubmission::query()->where('user_id', $student->getKey())->count());

        $returned = $service->grade($second, [
            'status' => AssignmentSubmission::STATUS_RETURNED,
            'score' => 40,
            'feedback' => 'Please revise',
        ], $instructor);

        $this->assertSame(AssignmentSubmission::STATUS_RETURNED, $returned->status);
        $this->assertSame(40.0, (float) $returned->score);

        $third = $service->submit($student, $assignment, ['text_answer' => 'Version 3']);
        $this->assertSame(3, $third->attempt_number);
    }

    public function test_submission_requires_enrollment_content_and_open_due_date(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $assignment = $this->makeAssignment($course);
        $service = app(AssignmentService::class);

        try {
            $service->submit($student, $assignment, ['text_answer' => 'Hello']);
            $this->fail('Expected enrollment exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('not enrolled', strtolower($exception->getMessage()));
        }

        $this->enroll($student, $course);

        try {
            $service->submit($student, $assignment, ['text_answer' => '   ']);
            $this->fail('Expected content required exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('answer or a file', strtolower($exception->getMessage()));
        }

        $pastDue = $this->makeAssignment($course, ['due_at' => now()->subHour()]);

        try {
            $service->submit($student, $pastDue, ['text_answer' => 'Late']);
            $this->fail('Expected due date exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('deadline', strtolower($exception->getMessage()));
        }

        $textOnly = $this->makeAssignment($course, ['allow_text' => false, 'allow_file' => true]);

        try {
            $service->submit($student, $textOnly, ['text_answer' => 'Not allowed']);
            $this->fail('Expected text not allowed exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('Text answers are not allowed', $exception->getMessage());
        }

        $fileNotAllowed = $this->makeAssignment($course, ['allow_file' => false, 'allow_text' => true]);

        try {
            $service->submit($student, $fileNotAllowed, ['text_answer' => null, 'media_id' => '00000000-0000-0000-0000-000000000001']);
            $this->fail('Expected file not allowed exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('File uploads are not allowed', $exception->getMessage());
        }
    }
}
