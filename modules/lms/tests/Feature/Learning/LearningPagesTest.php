<?php

namespace Modules\Lms\Tests\Feature\Learning;

use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\QuizQuestion;
use Modules\Lms\Services\Learning\AssignmentService;
use Modules\Lms\Services\Learning\QuizService;

class LearningPagesTest extends LearningTestCase
{
    public function test_student_portal_pages_render(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $video = $this->makeLesson($course, ['type' => Lesson::TYPE_VIDEO, 'duration_seconds' => 100]);
        $text = $this->makeLesson($course, ['type' => Lesson::TYPE_TEXT, 'duration_seconds' => 0]);
        $quiz = $this->makeQuiz($course);
        $this->makeQuestion($quiz, 'single', ['points' => 2], ['A', 'B'], [0]);
        $quizLesson = $this->makeLesson($course, ['type' => Lesson::TYPE_QUIZ, 'duration_seconds' => 0, 'quiz_id' => $quiz->getKey()]);
        $assignment = $this->makeAssignment($course, ['allow_text' => true, 'allow_file' => true]);
        $assignmentLesson = $this->makeLesson($course, ['type' => Lesson::TYPE_ASSIGNMENT, 'duration_seconds' => 0, 'assignment_id' => $assignment->getKey()]);
        $session = $this->makeSession($course, $instructor, [
            'starts_at' => now()->addMinutes(5),
            'ends_at' => now()->addMinutes(65),
            'join_opens_minutes' => 15,
        ]);
        $this->enroll($student, $course);

        $attempt = app(QuizService::class)->startAttempt($student, $quiz);
        app(AssignmentService::class)->submit($student, $assignment, ['text_answer' => 'My page answer']);

        $this->actingAs($student, 'web');

        $this->get(route('frontend.student.dashboard'))->assertOk();
        $this->get(route('frontend.student.courses.index'))->assertOk();
        $this->get(route('frontend.student.courses.index', ['status' => 'active', 'search' => 'Course']))->assertOk();
        $this->get(route('frontend.student.courses.show', ['course' => $course->getKey()]))->assertOk();
        $this->get(route('frontend.student.learn', ['course' => $course->getKey()]))->assertOk();
        $this->get(route('frontend.student.learn', ['course' => $course->getKey(), 'lesson' => $video->getKey()]))->assertOk();
        $this->get(route('frontend.student.learn', ['course' => $course->getKey(), 'lesson' => $text->getKey()]))->assertOk();
        $this->get(route('frontend.student.learn', ['course' => $course->getKey(), 'lesson' => $quizLesson->getKey()]))->assertOk();
        $this->get(route('frontend.student.learn', ['course' => $course->getKey(), 'lesson' => $assignmentLesson->getKey()]))->assertOk();

        $this->get(route('frontend.student.live.index'))->assertOk();
        $this->get(route('frontend.student.live.show', ['session' => $session->getKey()]))->assertOk();

        $this->get(route('frontend.student.quizzes.show', ['quiz' => $quiz->getKey()]))->assertOk();
        $this->get(route('frontend.student.quiz-attempts.show', ['attempt' => $attempt->getKey()]))->assertOk();

        $this->get(route('frontend.student.assignments.index'))->assertOk();
        $this->get(route('frontend.student.assignments.index', ['status' => 'submitted']))->assertOk();
        $this->get(route('frontend.student.assignments.show', ['assignment' => $assignment->getKey()]))->assertOk();

        $this->get(route('frontend.student.notes.index'))->assertOk();
        $this->get(route('frontend.student.bookmarks.index'))->assertOk();
        $this->get(route('frontend.student.certificates.index'))->assertOk();
    }

    public function test_student_quiz_result_page_renders(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $quiz = $this->makeQuiz($course);
        $question = $this->makeQuestion($quiz, 'single', ['points' => 2], ['A', 'B'], [0]);
        $correct = $question->options()->where('is_correct', true)->firstOrFail();

        $service = app(QuizService::class);
        $attempt = $service->startAttempt($student, $quiz);
        $service->submitAttempt($attempt, [(string) $question->getKey() => (string) $correct->getKey()]);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.quiz-attempts.show', ['attempt' => $attempt->getKey()]))
            ->assertOk()
            ->assertSee($question->content);
    }

    public function test_instructor_portal_pages_render(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $quiz = $this->makeQuiz($course);
        $question = $this->makeQuestion($quiz, QuizQuestion::TYPE_SINGLE);
        $this->makeQuestion($quiz, QuizQuestion::TYPE_MULTIPLE, [], ['A', 'B', 'C'], [0, 2]);
        $this->makeQuestion($quiz, QuizQuestion::TYPE_TRUE_FALSE, [], ['True', 'False'], [0]);
        $this->makeQuestion($quiz, QuizQuestion::TYPE_FILL_BLANK, ['correct_answers' => ['Paris', 'Lyon']]);
        $this->makeQuestion($quiz, QuizQuestion::TYPE_ESSAY, ['points' => 5]);
        $this->makeQuestion($quiz, QuizQuestion::TYPE_FILE_UPLOAD, ['points' => 5]);

        $attempt = app(QuizService::class)->startAttempt($student, $quiz);

        $assignment = $this->makeAssignment($course);
        $submission = app(AssignmentService::class)->submit($student, $assignment, ['text_answer' => 'Submitted answer']);

        $session = $this->makeSession($course, $instructor, [
            'starts_at' => now()->subMinutes(60),
            'ends_at' => now()->subMinutes(5),
            'status' => 'completed',
        ]);

        $this->actingAs($instructor, 'web');

        $this->get(route('frontend.instructor.quizzes.index'))->assertOk();
        $this->get(route('frontend.instructor.quizzes.create'))->assertOk();
        $this->get(route('frontend.instructor.quizzes.edit', ['quiz' => $quiz->getKey()]))->assertOk();
        $this->get(route('frontend.instructor.quiz-attempts.index'))->assertOk();

        $this->get(route('frontend.instructor.assignments.index'))->assertOk();
        $this->get(route('frontend.instructor.assignments.create'))->assertOk();
        $this->get(route('frontend.instructor.assignments.edit', ['assignment' => $assignment->getKey()]))->assertOk();
        $this->get(route('frontend.instructor.submissions.index'))->assertOk();

        $this->get(route('frontend.instructor.live.index'))->assertOk();
        $this->get(route('frontend.instructor.live.create'))->assertOk();
        $this->get(route('frontend.instructor.live.edit', ['session' => $session->getKey()]))->assertOk();

        $this->get(route('frontend.instructor.students.index'))->assertOk();
        $this->get(route('frontend.instructor.reports.index'))->assertOk();
    }
}
