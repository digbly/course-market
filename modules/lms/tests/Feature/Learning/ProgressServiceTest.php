<?php

namespace Modules\Lms\Tests\Feature\Learning;

use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonProgress;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\Learning\AssignmentService;
use Modules\Lms\Services\Learning\ProgressService;
use Modules\Lms\Services\Learning\QuizService;
use Modules\Lms\Support\LmsException;

class ProgressServiceTest extends LearningTestCase
{
    public function test_video_progress_completes_at_threshold_and_triggers_course_completion(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course, ['duration_seconds' => 100, 'type' => Lesson::TYPE_VIDEO]);
        $this->enroll($student, $course);

        $service = app(ProgressService::class);

        // Opening the lesson with zero progress must not complete anything.
        $opened = $service->record($student, $lesson, ['current_time' => 0, 'duration' => 100]);
        $this->assertSame(LessonProgress::STATUS_IN_PROGRESS, $opened->status);
        $this->assertFalse($opened->isCompleted());
        $this->assertSame('0.00', (string) $opened->percent);
        $this->assertNull(CourseProgress::query()->first()?->completed_at);

        $half = $service->record($student, $lesson, ['current_time' => 50, 'duration' => 100]);
        $this->assertSame(LessonProgress::STATUS_IN_PROGRESS, $half->status);
        $this->assertSame('50.00', (string) $half->percent);

        $this->assertSame('0.00', (string) CourseProgress::query()->first()->progress_percent);

        // Crossing the default 90% threshold auto-completes the lesson.
        $done = $service->record($student, $lesson, ['current_time' => 92, 'duration' => 100]);
        $this->assertSame(LessonProgress::STATUS_COMPLETED, $done->status);
        $this->assertNotNull($done->completed_at);

        $progress = CourseProgress::query()->firstOrFail();
        $this->assertSame('100.00', (string) $progress->progress_percent);
        $this->assertSame((string) $lesson->getKey(), (string) $progress->last_lesson_id);
        $this->assertNotNull($progress->completed_at);

        $enrollment = Enrollment::query()->firstOrFail();
        $this->assertSame(Enrollment::STATUS_COMPLETED, $enrollment->status);

        $certificate = Certificate::query()->first();
        $this->assertNotNull($certificate);
        $this->assertMatchesRegularExpression('/^CM-\d{4}-[A-Z0-9]{8}$/', $certificate->certificate_number);
        $this->assertSame((string) $student->getKey(), (string) $certificate->user_id);

        $this->assertTrue(UserNotification::query()->where('user_id', $student->getKey())->where('event', 'course.completed')->exists());
        $this->assertTrue(UserNotification::query()->where('user_id', $student->getKey())->where('event', 'certificate.issued')->exists());
    }

    public function test_course_progress_counts_only_required_published_lessons(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $requiredVideo = $this->makeLesson($course, ['is_required' => true, 'duration_seconds' => 100]);
        $optionalVideo = $this->makeLesson($course, ['is_required' => false, 'duration_seconds' => 100]);
        $requiredText = $this->makeLesson($course, ['is_required' => true, 'type' => Lesson::TYPE_TEXT, 'duration_seconds' => 0]);
        $this->makeLesson($course, ['is_required' => true, 'is_published' => false]);
        $this->enroll($student, $course);

        $service = app(ProgressService::class);

        $service->record($student, $requiredVideo, ['current_time' => 100, 'duration' => 100]);
        $progress = CourseProgress::query()->firstOrFail();
        $this->assertSame('50.00', (string) $progress->progress_percent);
        $this->assertNull($progress->completed_at);

        $service->record($student, $optionalVideo, ['current_time' => 100, 'duration' => 100]);
        $this->assertSame('50.00', (string) CourseProgress::query()->firstOrFail()->progress_percent);

        $service->markLessonComplete($student, $requiredText);
        $progress = CourseProgress::query()->firstOrFail();
        $this->assertSame('100.00', (string) $progress->progress_percent);
        $this->assertNotNull($progress->completed_at);
        $this->assertSame(Enrollment::STATUS_COMPLETED, Enrollment::query()->firstOrFail()->status);
    }

    public function test_quiz_and_assignment_lessons_require_pass_and_submission_conditions(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $quiz = $this->makeQuiz($course);
        $question = $this->makeQuestion($quiz, 'single', ['points' => 1], ['A', 'B'], [0]);
        $quizLesson = $this->makeLesson($course, ['type' => Lesson::TYPE_QUIZ, 'duration_seconds' => 0, 'quiz_id' => $quiz->getKey()]);
        $assignment = $this->makeAssignment($course);
        $assignmentLesson = $this->makeLesson($course, ['type' => Lesson::TYPE_ASSIGNMENT, 'duration_seconds' => 0, 'assignment_id' => $assignment->getKey()]);
        $this->enroll($student, $course);

        $quizService = app(QuizService::class);
        $assignmentService = app(AssignmentService::class);
        $progressService = app(ProgressService::class);

        // Failing the quiz does not complete its required lesson.
        $attempt = $quizService->startAttempt($student, $quiz);
        $wrongOption = $question->options()->where('is_correct', false)->firstOrFail();
        $quizService->submitAttempt($attempt, [(string) $question->getKey() => (string) $wrongOption->getKey()]);

        $this->assertSame('0.00', (string) CourseProgress::query()->firstOrFail()->progress_percent);

        // Passing a second attempt completes the quiz lesson.
        $attempt2 = $quizService->startAttempt($student, $quiz);
        $correctOption = $question->options()->where('is_correct', true)->firstOrFail();
        $quizService->submitAttempt($attempt2, [(string) $question->getKey() => (string) $correctOption->getKey()]);

        $this->assertSame('50.00', (string) CourseProgress::query()->firstOrFail()->progress_percent);

        // Submitting the assignment completes the second required lesson.
        $assignmentService->submit($student, $assignment, ['text_answer' => 'My answer']);

        $progress = CourseProgress::query()->firstOrFail();
        $this->assertSame('100.00', (string) $progress->progress_percent);
        $this->assertNotNull($progress->completed_at);

        // Sanity: course has exactly two required lessons.
        $state = $progressService->completionState($student, $course);
        $this->assertSame(2, $state['required']);
        $this->assertSame(2, $state['completed']);
    }

    public function test_configurable_threshold_from_lesson_settings_and_explicit_completion(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course, [
            'duration_seconds' => 100,
            'settings' => ['completion_threshold' => 50],
        ]);
        $textLesson = $this->makeLesson($course, ['type' => Lesson::TYPE_TEXT, 'duration_seconds' => 0, 'settings' => ['completion_threshold' => 50]]);
        $this->enroll($student, $course);

        $service = app(ProgressService::class);

        $result = $service->record($student, $lesson, ['current_time' => 55, 'duration' => 100]);
        $this->assertSame(LessonProgress::STATUS_COMPLETED, $result->status);

        $textResult = $service->record($student, $textLesson, ['completed' => true]);
        $this->assertSame(LessonProgress::STATUS_COMPLETED, $textResult->status);
        $this->assertNotNull(CourseProgress::query()->firstOrFail()->completed_at);
    }

    public function test_progress_requires_enrollment_and_unlocked_lesson(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course);
        $service = app(ProgressService::class);

        try {
            $service->record($student, $lesson, ['current_time' => 50, 'duration' => 100]);
            $this->fail('Expected not enrolled exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('not enrolled', strtolower($exception->getMessage()));
        }

        $this->enroll($student, $course);

        $lockedLesson = $this->makeLesson($course, [
            'unlock_type' => Lesson::UNLOCK_DATE,
            'unlock_at' => now()->addDay(),
        ]);

        try {
            $service->record($student, $lockedLesson, ['current_time' => 50, 'duration' => 100]);
            $this->fail('Expected locked lesson exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('unlocked', strtolower($exception->getMessage()));
        }
    }
}
