<?php

namespace Modules\Lms\Tests\Feature\Learning;

use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\AssignmentSubmission;
use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LiveAttendance;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Models\QuizAttempt;
use Modules\Lms\Models\QuizQuestion;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\Learning\AssignmentService;
use Modules\Lms\Services\Learning\QuizService;

class InstructorLearningTest extends LearningTestCase
{
    public function test_instructor_cannot_manage_resources_belonging_to_another_instructor(): void
    {
        $instructorA = $this->makeInstructor();
        $instructorB = $this->makeInstructor();
        $student = $this->makeUser();
        $courseA = $this->makeCourse($instructorA);
        $courseB = $this->makeCourse($instructorB);

        $quizB = $this->makeQuiz($courseB);
        $questionB = $this->makeQuestion($quizB, QuizQuestion::TYPE_SINGLE, [], ['A', 'B'], [0]);
        $this->enroll($student, $courseB);
        $attemptB = app(QuizService::class)->startAttempt($student, $quizB);

        $assignmentB = $this->makeAssignment($courseB);
        $submissionB = app(AssignmentService::class)->submit($student, $assignmentB, ['text_answer' => 'Answer']);
        $sessionB = $this->makeSession($courseB, $instructorB);

        $this->actingAs($instructorA, 'web');

        $this->put(route('frontend.instructor.quizzes.update', ['quiz' => $quizB->getKey()]), $this->quizPayload($courseB))
            ->assertForbidden();
        $this->delete(route('frontend.instructor.quizzes.destroy', ['quiz' => $quizB->getKey()]))
            ->assertForbidden();
        $this->post(route('frontend.instructor.quiz-questions.store', ['quiz' => $quizB->getKey()]), $this->singleQuestionPayload())
            ->assertForbidden();
        $this->put(route('frontend.instructor.quiz-questions.update', ['question' => $questionB->getKey()]), $this->singleQuestionPayload())
            ->assertForbidden();
        $this->delete(route('frontend.instructor.quiz-questions.destroy', ['question' => $questionB->getKey()]))
            ->assertForbidden();
        $this->put(route('frontend.instructor.quiz-attempts.update', ['attempt' => $attemptB->getKey()]), [
            'grades' => [],
        ])->assertForbidden();

        $this->post(route('frontend.instructor.assignments.store'), $this->assignmentPayload($courseB))
            ->assertForbidden();
        $this->put(route('frontend.instructor.assignments.update', ['assignment' => $assignmentB->getKey()]), $this->assignmentPayload($courseB))
            ->assertForbidden();
        $this->delete(route('frontend.instructor.assignments.destroy', ['assignment' => $assignmentB->getKey()]))
            ->assertForbidden();

        $this->put(route('frontend.instructor.submissions.update', ['submission' => $submissionB->getKey()]), [
            'status' => AssignmentSubmission::STATUS_GRADED,
            'score' => 50,
        ])->assertForbidden();

        $this->post(route('frontend.instructor.live.store'), $this->livePayload($courseB))
            ->assertForbidden();
        $this->put(route('frontend.instructor.live.update', ['session' => $sessionB->getKey()]), $this->livePayload($courseB))
            ->assertForbidden();
        $this->delete(route('frontend.instructor.live.destroy', ['session' => $sessionB->getKey()]))
            ->assertForbidden();
        $this->put(route('frontend.instructor.live.attendance.update', [
            'session' => $sessionB->getKey(),
            'student' => $student->getKey(),
        ]), ['status' => LiveAttendance::STATUS_ATTENDED, 'note' => 'Override'])->assertForbidden();

        // Nothing of instructor B was modified or removed.
        $this->assertNotNull(Quiz::query()->find($quizB->getKey()));
        $this->assertNotNull(QuizQuestion::query()->find($questionB->getKey()));
        $this->assertNotNull(Assignment::query()->find($assignmentB->getKey()));
        $this->assertSame(AssignmentSubmission::STATUS_SUBMITTED, $submissionB->fresh()->status);
        $this->assertNotNull(LiveSession::query()->find($sessionB->getKey()));
        $this->assertSame(0, LiveAttendance::query()->count());
        $this->assertSame(0, Assignment::query()->where('course_id', $courseA->getKey())->count());
    }

    public function test_instructor_can_manage_own_quizzes_questions_and_grade_attempts(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);
        $lesson = $this->makeLesson($course, ['type' => Lesson::TYPE_QUIZ, 'duration_seconds' => 0]);

        $this->actingAs($instructor, 'web');

        $payload = array_merge($this->quizPayload($course, ['title' => 'Final quiz', 'pass_percent' => 50]), [
            'lesson_id' => (string) $lesson->getKey(),
        ]);

        $this->post(route('frontend.instructor.quizzes.store'), $payload)
            ->assertStatus(302);

        $quiz = Quiz::query()->where('title', 'Final quiz')->firstOrFail();
        $this->assertSame((string) $course->getKey(), (string) $quiz->course_id);
        $this->assertSame((string) $lesson->getKey(), (string) $quiz->lesson_id);
        $this->assertSame((string) $quiz->getKey(), (string) $lesson->fresh()->quiz_id);

        $this->post(route('frontend.instructor.quiz-questions.store', ['quiz' => $quiz->getKey()]), $this->singleQuestionPayload([
            'points' => 2,
        ]))->assertStatus(302);

        $single = QuizQuestion::query()->where('quiz_id', $quiz->getKey())->firstOrFail();
        $this->assertSame(QuizQuestion::TYPE_SINGLE, $single->type);
        $this->assertSame(2, $single->options()->count());
        $this->assertSame(1, $single->options()->where('is_correct', true)->count());
        $this->assertSame('B', $single->options()->where('is_correct', true)->first()->content);

        $this->put(route('frontend.instructor.quiz-questions.update', ['question' => $single->getKey()]), [
            'type' => QuizQuestion::TYPE_MULTIPLE,
            'content' => 'Choose two',
            'points' => 3,
            'options' => [
                ['content' => 'X'],
                ['content' => 'Y'],
                ['content' => 'Z'],
            ],
            'correct_options' => [0, 2],
            'explanation' => 'X and Z are correct.',
        ])->assertStatus(302);

        $single->refresh();
        $this->assertSame(QuizQuestion::TYPE_MULTIPLE, $single->type);
        $this->assertSame(3, $single->options()->count());
        $this->assertSame(2, $single->options()->where('is_correct', true)->count());

        $this->post(route('frontend.instructor.quiz-questions.store', ['quiz' => $quiz->getKey()]), [
            'type' => QuizQuestion::TYPE_FILL_BLANK,
            'content' => 'Capital of France?',
            'points' => 1,
            'correct_answers' => 'Paris, City of Light',
            'explanation' => 'Either answer is accepted.',
        ])->assertStatus(302);

        $fill = QuizQuestion::query()->where('quiz_id', $quiz->getKey())->where('type', QuizQuestion::TYPE_FILL_BLANK)->firstOrFail();
        $this->assertSame(['Paris', 'City of Light'], $fill->correct_answers);

        $this->post(route('frontend.instructor.quiz-questions.store', ['quiz' => $quiz->getKey()]), [
            'type' => QuizQuestion::TYPE_ESSAY,
            'content' => 'Explain your reasoning',
            'points' => 5,
        ])->assertStatus(302);

        $essay = QuizQuestion::query()->where('quiz_id', $quiz->getKey())->where('type', QuizQuestion::TYPE_ESSAY)->firstOrFail();

        $attempt = app(QuizService::class)->startAttempt($student, $quiz);
        $submitted = app(QuizService::class)->submitAttempt($attempt, [
            (string) $essay->getKey() => 'My reasoning is sound.',
        ]);
        $this->assertSame(QuizAttempt::STATUS_PENDING_REVIEW, $submitted->status);

        $this->put(route('frontend.instructor.quiz-attempts.update', ['attempt' => $submitted->getKey()]), [
            'grades' => [
                (string) $essay->getKey() => [
                    'points_awarded' => 5,
                    'feedback' => 'Nice work',
                ],
            ],
        ])->assertStatus(302);

        $submitted->refresh();
        $this->assertSame(QuizAttempt::STATUS_GRADED, $submitted->status);
        $this->assertSame(5.0, (float) $submitted->score);
        $this->assertTrue($submitted->passed);

        $this->put(route('frontend.instructor.quizzes.update', ['quiz' => $quiz->getKey()]), $this->quizPayload($course, [
            'title' => 'Final quiz updated',
            'pass_percent' => 60,
        ]))->assertStatus(302);

        $this->assertSame('Final quiz updated', $quiz->fresh()->title);
        $this->assertSame(60, $quiz->fresh()->pass_percent);

        $this->delete(route('frontend.instructor.quiz-questions.destroy', ['question' => $fill->getKey()]))
            ->assertStatus(302);
        $this->assertNull(QuizQuestion::query()->find($fill->getKey()));

        $this->delete(route('frontend.instructor.quizzes.destroy', ['quiz' => $quiz->getKey()]))
            ->assertStatus(302);
        $this->assertNull(Quiz::query()->find($quiz->getKey()));
        $this->assertNull($lesson->fresh()->quiz_id);
    }

    public function test_instructor_can_manage_own_assignments_submissions_and_live_sessions(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);
        $assignmentLesson = $this->makeLesson($course, ['type' => Lesson::TYPE_ASSIGNMENT, 'duration_seconds' => 0]);

        $this->actingAs($instructor, 'web');

        $payload = array_merge($this->assignmentPayload($course, ['title' => 'Essay 1']), [
            'lesson_id' => (string) $assignmentLesson->getKey(),
        ]);

        $this->post(route('frontend.instructor.assignments.store'), $payload)->assertStatus(302);

        $assignment = Assignment::query()->where('title', 'Essay 1')->firstOrFail();
        $this->assertSame((string) $assignment->getKey(), (string) $assignmentLesson->fresh()->assignment_id);

        $this->put(route('frontend.instructor.assignments.update', ['assignment' => $assignment->getKey()]), $this->assignmentPayload($course, [
            'title' => 'Essay 1 revised',
            'allow_resubmit' => '1',
        ]))->assertStatus(302);
        $this->assertSame('Essay 1 revised', $assignment->fresh()->title);
        $this->assertTrue($assignment->fresh()->allow_resubmit);

        $submission = app(AssignmentService::class)->submit($student, $assignment->fresh(), ['text_answer' => 'Student answer']);
        $this->assertSame(AssignmentSubmission::STATUS_SUBMITTED, $submission->status);

        $this->put(route('frontend.instructor.submissions.update', ['submission' => $submission->getKey()]), [
            'status' => AssignmentSubmission::STATUS_GRADED,
            'score' => 88,
            'feedback' => 'Good work',
        ])->assertStatus(302);

        $submission->refresh();
        $this->assertSame(AssignmentSubmission::STATUS_GRADED, $submission->status);
        $this->assertSame(88.0, (float) $submission->score);
        $this->assertSame('Good work', $submission->feedback);
        $this->assertSame((string) $instructor->getKey(), (string) $submission->graded_by);
        $this->assertTrue(UserNotification::query()->where('user_id', $student->getKey())->where('event', 'assignment.graded')->exists());

        $liveLesson = $this->makeLesson($course, ['type' => Lesson::TYPE_LIVE, 'duration_seconds' => 0]);

        $livePayload = array_merge($this->livePayload($course, ['title' => 'Live class']), [
            'lesson_id' => (string) $liveLesson->getKey(),
        ]);

        $this->post(route('frontend.instructor.live.store'), $livePayload)->assertStatus(302);

        $session = LiveSession::query()->where('title', 'Live class')->firstOrFail();
        $this->assertSame((string) $instructor->getKey(), (string) $session->instructor_id);
        $this->assertSame((string) $session->getKey(), (string) $liveLesson->fresh()->live_session_id);

        $this->put(route('frontend.instructor.live.update', ['session' => $session->getKey()]), $this->livePayload($course, [
            'title' => 'Live class updated',
            'status' => LiveSession::STATUS_COMPLETED,
            'recording_url' => 'https://example.com/recording/final',
        ]))->assertStatus(302);

        $session->refresh();
        $this->assertSame('Live class updated', $session->title);
        $this->assertSame(LiveSession::STATUS_COMPLETED, $session->status);

        $this->put(route('frontend.instructor.live.attendance.update', [
            'session' => $session->getKey(),
            'student' => $student->getKey(),
        ]), [
            'status' => LiveAttendance::STATUS_ATTENDED,
            'note' => 'Marked present manually',
            'duration_seconds' => 1200,
        ])->assertStatus(302);

        $attendance = LiveAttendance::query()->where('live_session_id', $session->getKey())->where('user_id', $student->getKey())->firstOrFail();
        $this->assertSame(LiveAttendance::STATUS_ATTENDED, $attendance->status);
        $this->assertSame('Marked present manually', $attendance->adjustment_note);
        $this->assertSame((string) $instructor->getKey(), (string) $attendance->adjusted_by);
        $this->assertTrue(AuditLog::query()->where('action', 'lms.live.attendance.adjusted')->exists());

        $this->delete(route('frontend.instructor.live.destroy', ['session' => $session->getKey()]))->assertStatus(302);
        $this->assertNull(LiveSession::query()->find($session->getKey()));
        $this->assertNull($liveLesson->fresh()->live_session_id);

        $this->delete(route('frontend.instructor.assignments.destroy', ['assignment' => $assignment->getKey()]))->assertStatus(302);
        $this->assertNull(Assignment::query()->find($assignment->getKey()));
        $this->assertNull($assignmentLesson->fresh()->assignment_id);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function quizPayload(Course $course, array $overrides = []): array
    {
        return array_merge([
            'course_id' => (string) $course->getKey(),
            'title' => 'Quiz '.uniqid(),
            'description' => 'Quiz description',
            'pass_percent' => 70,
            'time_limit_minutes' => 30,
            'max_attempts' => 3,
            'shuffle_questions' => '1',
            'show_answers' => '1',
            'show_explanation' => '1',
            'is_published' => '1',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function singleQuestionPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => QuizQuestion::TYPE_SINGLE,
            'content' => 'Pick B',
            'points' => 1,
            'options' => [
                ['content' => 'A'],
                ['content' => 'B'],
            ],
            'correct_option' => 1,
            'explanation' => 'B is correct.',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function assignmentPayload(Course $course, array $overrides = []): array
    {
        return array_merge([
            'course_id' => (string) $course->getKey(),
            'title' => 'Assignment '.uniqid(),
            'description' => 'Write an essay',
            'due_at' => now()->addWeek()->format('Y-m-d H:i:s'),
            'allow_text' => '1',
            'allow_file' => '1',
            'max_score' => 100,
            'allow_resubmit' => '0',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function livePayload(Course $course, array $overrides = []): array
    {
        return array_merge([
            'course_id' => (string) $course->getKey(),
            'title' => 'Live '.uniqid(),
            'description' => 'Live description',
            'provider' => 'external',
            'join_url' => 'https://example.com/live/room',
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHour()->format('Y-m-d H:i:s'),
            'join_opens_minutes' => 15,
            'attendance_threshold_percent' => 70,
            'status' => LiveSession::STATUS_SCHEDULED,
        ], $overrides);
    }
}
