<?php

namespace Modules\Lms\Tests\Feature\Engagement;

use Illuminate\Support\Facades\Mail;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\ModerationReport;
use Modules\Lms\Models\Review;
use Modules\Lms\Services\Engagement\CommunityService;
use Modules\Lms\Services\Engagement\ReviewService;

class InstructorEngagementTest extends EngagementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_instructor_qa_lists_and_answers_questions_for_own_courses(): void
    {
        $instructor = $this->instructor();
        $otherInstructor = $this->instructor();
        $student = $this->user(['name' => 'Curious Student']);
        $course = $this->course($instructor, [], 'Instructor QA Course');
        $lesson = $this->lesson($course, 'QA Lesson');
        $this->enroll($student, $course);
        $community = $this->app->make(CommunityService::class);

        $question = $community->askQuestion((string) $student->getKey(), $course, $lesson, 'Need help', 'Explain the lesson please.');
        $foreignCourse = $this->course($otherInstructor, [], 'Foreign Course');
        $foreignLesson = $this->lesson($foreignCourse, 'Foreign Lesson');
        LessonQuestion::query()->create([
            'course_id' => $foreignCourse->getKey(),
            'lesson_id' => $foreignLesson->getKey(),
            'user_id' => $this->user()->getKey(),
            'title' => 'Foreign',
            'body' => 'Foreign question',
            'status' => LessonQuestion::STATUS_PUBLISHED,
        ]);

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.qa.index'))
            ->assertOk()
            ->assertSee('Need help')
            ->assertDontSee('Foreign question');

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.qa.answer', $question), [
                'body' => 'Instructor explanation.',
            ])
            ->assertRedirect();

        $answer = LessonAnswer::query()->where('question_id', $question->getKey())->firstOrFail();
        $this->assertTrue($answer->is_instructor);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $student->getKey(),
            'event' => 'qa.answered',
        ]);

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.qa.answer', $question), [
                'body' => 'Second instructor explanation.',
            ])
            ->assertRedirect();
        $this->assertSame(2, LessonAnswer::query()->where('question_id', $question->getKey())->count());
    }

    public function test_instructor_cannot_answer_question_outside_their_courses(): void
    {
        $owner = $this->instructor();
        $stranger = $this->instructor();
        $student = $this->user();
        $course = $this->course($owner);
        $lesson = $this->lesson($course);
        $this->enroll($student, $course);
        $community = $this->app->make(CommunityService::class);
        $question = $community->askQuestion((string) $student->getKey(), $course, $lesson, 'Help', 'Question body');

        $this->actingAs($stranger, 'web')
            ->post(route('frontend.instructor.qa.answer', $question), ['body' => 'Not allowed'])
            ->assertForbidden();
    }

    public function test_instructor_discussions_list_and_reply_as_instructor(): void
    {
        $instructor = $this->instructor();
        $student = $this->user(['name' => 'Student Author']);
        $course = $this->course($instructor, [], 'Instructor Discussion Course');
        $this->enroll($student, $course);
        $community = $this->app->make(CommunityService::class);

        $discussion = $community->createDiscussion((string) $student->getKey(), (string) $course->getKey(), [
            'title' => 'Instructor discussion topic',
            'body' => 'Please advise on the assignment.',
        ]);

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.discussions.index'))
            ->assertOk()
            ->assertSee('Instructor discussion topic');

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.discussions.reply', $discussion), [
                'body' => 'Instructor reply text.',
            ])
            ->assertRedirect();

        $reply = $discussion->replies()->where('user_id', $instructor->getKey())->firstOrFail();
        $this->assertTrue($reply->is_instructor);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $student->getKey(),
            'event' => 'discussion.reply',
        ]);

        $discussion->forceFill(['is_locked' => true])->save();

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.discussions.reply', $discussion), [
                'body' => 'Should be blocked.',
            ])
            ->assertSessionHasErrors('body');
    }

    public function test_instructor_reviews_list_reply_and_report(): void
    {
        $instructor = $this->instructor();
        $student = $this->user(['name' => 'Reviewer Student']);
        $course = $this->course($instructor, [], 'Instructor Review Course');
        $this->enroll($student, $course);
        $review = $this->app->make(ReviewService::class)->create(
            (string) $student->getKey(),
            (string) $course->getKey(),
            ['rating' => 4, 'title' => 'Good course', 'comment' => 'Nice content']
        );

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.reviews.index'))
            ->assertOk()
            ->assertSee('Good course');

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.reviews.reply', $review), [
                'instructor_reply' => 'Thank you for the feedback!',
            ])
            ->assertRedirect();

        $review->refresh();
        $this->assertSame('Thank you for the feedback!', $review->instructor_reply);
        $this->assertNotNull($review->replied_at);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $student->getKey(),
            'event' => 'review.reply',
        ]);

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.reviews.report', $review), [
                'reason' => 'Review violates policy',
            ])
            ->assertRedirect();

        $report = ModerationReport::query()->where('reportable_type', Review::class)->firstOrFail();
        $this->assertSame((string) $review->getKey(), (string) $report->reportable_id);
        $this->assertSame(ModerationReport::STATUS_OPEN, $report->status);
    }

    public function test_ai_course_assistant_returns_deterministic_demo_payload_for_each_mode(): void
    {
        $instructor = $this->instructor();
        $otherInstructor = $this->instructor();
        $course = $this->course($instructor, [], 'AI Assistant Course');
        $this->lesson($course, 'AI Assistant Lesson');
        $foreign = $this->course($otherInstructor, [], 'Foreign Assistant Course');

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.ai-assistant.index'))
            ->assertOk()
            ->assertSee('AI Assistant Course');

        foreach (['outline', 'description', 'objectives', 'quiz', 'seo'] as $mode) {
            $response = $this->actingAs($instructor, 'web')
                ->postJson(route('frontend.instructor.ai-assistant.generate'), [
                    'course_id' => $course->getKey(),
                    'mode' => $mode,
                    'topic' => 'Practical design',
                ])
                ->assertOk()
                ->assertJsonPath('demo', true)
                ->assertJsonPath('mode', $mode)
                ->assertJsonPath('course_id', $course->getKey());

            $payload = $response->json();
            $this->assertStringContainsString('AI Assistant Course', $payload['result']);
            $this->assertStringContainsString('Practical design', $payload['result']);
        }

        $this->actingAs($instructor, 'web')
            ->postJson(route('frontend.instructor.ai-assistant.generate'), [
                'course_id' => $foreign->getKey(),
                'mode' => 'outline',
            ])
            ->assertForbidden();

        $this->actingAs($instructor, 'web')
            ->from(route('frontend.instructor.ai-assistant.index'))
            ->post(route('frontend.instructor.ai-assistant.generate'), [
                'course_id' => $course->getKey(),
                'mode' => 'seo',
                'topic' => 'No JS fallback',
            ])
            ->assertRedirect(route('frontend.instructor.ai-assistant.index'))
            ->assertSessionHas('ai_result');
    }
}
