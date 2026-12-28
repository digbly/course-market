<?php

namespace Modules\Lms\Tests\Feature\Learning;

use Digbly\Core\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Models\QuizOption;
use Modules\Lms\Models\QuizQuestion;
use Tests\TestCase as BaseTestCase;

abstract class LearningTestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->app['view']->addLocation($this->rootPath().'/resources/views');
    }

    protected function rootPath(): string
    {
        return dirname(__DIR__, 5);
    }

    protected function makeUser(bool $admin = false): User
    {
        return User::factory()->create(['is_super_admin' => $admin]);
    }

    protected function makeInstructor(): User
    {
        $user = $this->makeUser();

        InstructorProfile::query()->create([
            'user_id' => (string) $user->getKey(),
            'slug' => 'instructor-'.Str::lower(Str::random(10)),
            'display_name' => $user->name,
            'status' => InstructorProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeCourse(User $instructor, array $attributes = []): Course
    {
        $course = Course::query()->create(array_merge([
            'instructor_id' => (string) $instructor->getKey(),
            'status' => Course::STATUS_PUBLISHED,
            'price' => 0,
            'published_at' => now(),
            'completion_conditions' => [
                'complete_lessons' => true,
                'pass_quizzes' => true,
                'submit_assignments' => true,
            ],
        ], $attributes));

        $course->translations()->create([
            'locale' => 'en',
            'name' => 'Course '.Str::upper(Str::random(5)),
            'slug' => 'course-'.Str::lower(Str::random(12)),
            'short_description' => 'Test course',
        ]);

        return $course;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeLesson(Course $course, array $attributes = []): Lesson
    {
        $position = (int) Lesson::query()->where('course_id', $course->getKey())->max('position');

        $lesson = Lesson::query()->create(array_merge([
            'course_id' => (string) $course->getKey(),
            'type' => Lesson::TYPE_VIDEO,
            'position' => $position + 1,
            'is_published' => true,
            'is_required' => true,
            'unlock_type' => Lesson::UNLOCK_IMMEDIATE,
            'duration_seconds' => 100,
        ], $attributes));

        $lesson->translations()->create([
            'locale' => 'en',
            'title' => 'Lesson '.Str::upper(Str::random(5)),
        ]);

        return $lesson;
    }

    protected function enroll(User $user, Course $course, array $attributes = []): Enrollment
    {
        return Enrollment::query()->create(array_merge([
            'user_id' => (string) $user->getKey(),
            'course_id' => (string) $course->getKey(),
            'source' => Enrollment::SOURCE_ADMIN,
            'status' => Enrollment::STATUS_ACTIVE,
            'granted_at' => now(),
        ], $attributes));
    }

    protected function makeQuiz(Course $course, array $attributes = []): Quiz
    {
        return Quiz::query()->create(array_merge([
            'course_id' => (string) $course->getKey(),
            'title' => 'Quiz '.Str::upper(Str::random(5)),
            'pass_percent' => 70,
            'shuffle_questions' => false,
            'show_answers' => true,
            'show_explanation' => true,
            'is_published' => true,
        ], $attributes));
    }

    /**
     * @param  list<string>  $optionContents
     * @param  list<int>  $correctIndexes
     * @param  array<string, mixed>  $attributes
     */
    protected function makeQuestion(
        Quiz $quiz,
        string $type = QuizQuestion::TYPE_SINGLE,
        array $attributes = [],
        array $optionContents = [],
        array $correctIndexes = []
    ): QuizQuestion {
        $question = QuizQuestion::query()->create(array_merge([
            'quiz_id' => (string) $quiz->getKey(),
            'type' => $type,
            'content' => 'Question '.Str::upper(Str::random(5)),
            'points' => 1,
            'position' => (int) QuizQuestion::query()->where('quiz_id', $quiz->getKey())->max('position') + 1,
        ], $attributes));

        foreach ($optionContents as $index => $content) {
            QuizOption::query()->create([
                'question_id' => (string) $question->getKey(),
                'content' => $content,
                'is_correct' => in_array($index, $correctIndexes, true),
                'position' => $index,
            ]);
        }

        return $question;
    }

    protected function makeAssignment(Course $course, array $attributes = []): Assignment
    {
        return Assignment::query()->create(array_merge([
            'course_id' => (string) $course->getKey(),
            'title' => 'Assignment '.Str::upper(Str::random(5)),
            'allow_text' => true,
            'allow_file' => true,
            'max_score' => 100,
            'allow_resubmit' => false,
        ], $attributes));
    }

    protected function makeSession(Course $course, User $instructor, array $attributes = []): LiveSession
    {
        return LiveSession::query()->create(array_merge([
            'course_id' => (string) $course->getKey(),
            'instructor_id' => (string) $instructor->getKey(),
            'title' => 'Live '.Str::upper(Str::random(5)),
            'provider' => 'external',
            'join_url' => 'https://example.com/live/'.Str::lower(Str::random(8)),
            'starts_at' => now()->addMinutes(10),
            'ends_at' => now()->addMinutes(70),
            'join_opens_minutes' => 15,
            'attendance_threshold_percent' => 70,
            'status' => LiveSession::STATUS_SCHEDULED,
        ], $attributes));
    }
}
