<?php

namespace Modules\Lms\Tests\Feature\Learning;

use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\QuizAttempt;
use Modules\Lms\Models\QuizAttemptAnswer;
use Modules\Lms\Models\QuizQuestion;
use Modules\Lms\Services\Learning\QuizService;
use Modules\Lms\Support\LmsException;

class QuizServiceTest extends LearningTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_auto_grades_single_multiple_true_false_and_fill_blank_questions(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $quiz = $this->makeQuiz($course, ['pass_percent' => 70]);

        $single = $this->makeQuestion($quiz, QuizQuestion::TYPE_SINGLE, ['points' => 2], ['A', 'B'], [1]);
        $multiple = $this->makeQuestion($quiz, QuizQuestion::TYPE_MULTIPLE, ['points' => 2], ['X', 'Y', 'Z'], [0, 2]);
        $trueFalse = $this->makeQuestion($quiz, QuizQuestion::TYPE_TRUE_FALSE, ['points' => 1], ['True', 'False'], [0]);
        $fillBlank = $this->makeQuestion($quiz, QuizQuestion::TYPE_FILL_BLANK, [
            'points' => 1,
            'correct_answers' => ['Paris', 'City of Light'],
        ]);

        $singleCorrect = $single->options()->where('is_correct', true)->firstOrFail();
        $singleWrong = $single->options()->where('is_correct', false)->firstOrFail();
        $multipleOptions = $multiple->options()->orderBy('position')->get();
        $trueOption = $trueFalse->options()->where('is_correct', true)->firstOrFail();

        $service = app(QuizService::class);

        $attempt = $service->startAttempt($student, $quiz);
        $this->assertSame(QuizAttempt::STATUS_IN_PROGRESS, $attempt->status);
        $this->assertSame(1, $attempt->attempt_number);

        $submitted = $service->submitAttempt($attempt, [
            (string) $single->getKey() => (string) $singleCorrect->getKey(),
            (string) $multiple->getKey() => [
                (string) $multipleOptions[0]->getKey(),
                (string) $multipleOptions[2]->getKey(),
            ],
            (string) $trueFalse->getKey() => (string) $trueOption->getKey(),
            (string) $fillBlank->getKey() => '  paris  ',
        ]);

        $this->assertSame(QuizAttempt::STATUS_SUBMITTED, $submitted->status);
        $this->assertSame(6.0, (float) $submitted->score);
        $this->assertSame(6.0, (float) $submitted->max_score);
        $this->assertTrue($submitted->passed);
        $this->assertNotNull($submitted->submitted_at);

        $answers = QuizAttemptAnswer::query()->where('attempt_id', $submitted->getKey())->get()->keyBy('question_id');
        $this->assertTrue($answers[(string) $single->getKey()]->is_correct);
        $this->assertSame(2.0, (float) $answers[(string) $single->getKey()]->points_awarded);
        $this->assertTrue($answers[(string) $multiple->getKey()]->is_correct);
        $this->assertSame(2.0, (float) $answers[(string) $multiple->getKey()]->points_awarded);
        $this->assertTrue($answers[(string) $trueFalse->getKey()]->is_correct);
        $this->assertTrue($answers[(string) $fillBlank->getKey()]->is_correct);

        // Wrong multiple choice (only one of two correct options) is not passed.
        $second = $service->startAttempt($student, $quiz);
        $this->assertSame(2, $second->attempt_number);
        $failed = $service->submitAttempt($second, [
            (string) $single->getKey() => (string) $singleWrong->getKey(),
            (string) $multiple->getKey() => [(string) $multipleOptions[0]->getKey()],
            (string) $trueFalse->getKey() => (string) $trueOption->getKey(),
            (string) $fillBlank->getKey() => 'London',
        ]);

        $this->assertSame(1.0, (float) $failed->score);
        $this->assertFalse($failed->passed);

        $failedAnswers = QuizAttemptAnswer::query()->where('attempt_id', $failed->getKey())->get()->keyBy('question_id');
        $this->assertFalse($failedAnswers[(string) $multiple->getKey()]->is_correct);
        $this->assertSame(0.0, (float) $failedAnswers[(string) $multiple->getKey()]->points_awarded);
    }

    public function test_resumes_in_progress_attempt_and_enforces_max_attempts(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $quiz = $this->makeQuiz($course, ['max_attempts' => 1]);
        $question = $this->makeQuestion($quiz, QuizQuestion::TYPE_SINGLE, ['points' => 1], ['Yes', 'No'], [0]);
        $correct = $question->options()->where('is_correct', true)->firstOrFail();

        $service = app(QuizService::class);

        $first = $service->startAttempt($student, $quiz);
        $resumed = $service->startAttempt($student, $quiz);
        $this->assertSame((string) $first->getKey(), (string) $resumed->getKey());
        $this->assertSame(1, QuizAttempt::query()->count());

        $service->submitAttempt($first, [(string) $question->getKey() => (string) $correct->getKey()]);

        try {
            $service->startAttempt($student, $quiz);
            $this->fail('Expected maximum attempts exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('maximum number of attempts', strtolower($exception->getMessage()));
        }

        $this->assertSame(1, QuizAttempt::query()->count());
        $this->assertSame(0, $service->remainingAttempts($quiz, $student));
    }

    public function test_manual_essay_answer_marks_attempt_pending_review_and_recomputes_after_grading(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $quiz = $this->makeQuiz($course, ['pass_percent' => 60]);
        $single = $this->makeQuestion($quiz, QuizQuestion::TYPE_SINGLE, ['points' => 2], ['A', 'B'], [0]);
        $essay = $this->makeQuestion($quiz, QuizQuestion::TYPE_ESSAY, ['points' => 3]);
        $correctOption = $single->options()->where('is_correct', true)->firstOrFail();

        $service = app(QuizService::class);

        $attempt = $service->startAttempt($student, $quiz);
        $submitted = $service->submitAttempt($attempt, [
            (string) $single->getKey() => (string) $correctOption->getKey(),
            (string) $essay->getKey() => 'My essay answer',
        ]);

        $this->assertSame(QuizAttempt::STATUS_PENDING_REVIEW, $submitted->status);
        $this->assertNull($submitted->passed);
        $this->assertSame(2.0, (float) $submitted->score);
        $this->assertSame(5.0, (float) $submitted->max_score);

        $essayAnswer = QuizAttemptAnswer::query()
            ->where('attempt_id', $submitted->getKey())
            ->where('question_id', $essay->getKey())
            ->firstOrFail();
        $this->assertNull($essayAnswer->points_awarded);
        $this->assertNull($essayAnswer->is_correct);

        // Incomplete manual grading keeps the attempt pending.
        $stillPending = $service->gradeManually($submitted, [
            (string) $essay->getKey() => ['points_awarded' => null, 'feedback' => 'Needs more detail'],
        ]);
        $this->assertSame(QuizAttempt::STATUS_PENDING_REVIEW, $stillPending->status);
        $this->assertNull($stillPending->passed);

        $graded = $service->gradeManually($submitted, [
            (string) $essay->getKey() => ['points_awarded' => 3, 'feedback' => 'Excellent answer'],
        ]);

        $this->assertSame(QuizAttempt::STATUS_GRADED, $graded->status);
        $this->assertSame(5.0, (float) $graded->score);
        $this->assertTrue($graded->passed);
        $this->assertNotNull($graded->graded_at);

        $essayAnswer->refresh();
        $this->assertSame(3.0, (float) $essayAnswer->points_awarded);
        $this->assertTrue($essayAnswer->is_correct);
        $this->assertSame('Excellent answer', $essayAnswer->feedback);
    }

    public function test_time_limit_auto_submits_and_ignores_new_answers_after_deadline(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $quiz = $this->makeQuiz($course, ['time_limit_minutes' => 1]);
        $question = $this->makeQuestion($quiz, QuizQuestion::TYPE_SINGLE, ['points' => 1], ['A', 'B'], [0]);
        $correctOption = $question->options()->where('is_correct', true)->firstOrFail();

        $service = app(QuizService::class);

        $attempt = $service->startAttempt($student, $quiz);

        $this->travel(2)->minutes();

        $submitted = $service->submitAttempt($attempt, [
            (string) $question->getKey() => (string) $correctOption->getKey(),
        ]);

        $this->assertSame(QuizAttempt::STATUS_SUBMITTED, $submitted->status);
        $this->assertSame(0.0, (float) $submitted->score);
        $this->assertFalse($submitted->passed);
        $this->assertSame((string) $attempt->started_at->copy()->addMinute(), (string) $submitted->submitted_at);
        $this->assertSame(60, $submitted->time_spent_seconds);
    }

    public function test_quiz_lessons_complete_after_passing_attempt(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $quiz = $this->makeQuiz($course, ['pass_percent' => 50]);
        $question = $this->makeQuestion($quiz, QuizQuestion::TYPE_SINGLE, ['points' => 1], ['A', 'B'], [0]);
        $this->makeLesson($course, ['type' => Lesson::TYPE_QUIZ, 'quiz_id' => $quiz->getKey(), 'duration_seconds' => 0]);
        $this->enroll($student, $course);

        $service = app(QuizService::class);
        $attempt = $service->startAttempt($student, $quiz);
        $correct = $question->options()->where('is_correct', true)->firstOrFail();
        $service->submitAttempt($attempt, [(string) $question->getKey() => (string) $correct->getKey()]);

        $this->assertNotNull(CourseProgress::query()->firstOrFail()->completed_at);
    }
}
