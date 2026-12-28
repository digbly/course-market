<?php

namespace Modules\Lms\Tests\Feature\Engagement;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Models\Discussion;
use Modules\Lms\Models\DiscussionReply;
use Modules\Lms\Models\Follow;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\ModerationReport;
use Modules\Lms\Models\Reaction;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\Engagement\CommunityService;

class CommunityServiceTest extends EngagementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_qa_ask_answer_accept_permissions_and_notifications(): void
    {
        $instructor = $this->instructor();
        $asker = $this->user(['name' => 'Asker Student']);
        $answerer = $this->user(['name' => 'Answer Student']);
        $outsider = $this->user(['name' => 'Outsider']);
        $course = $this->course($instructor);
        $lesson = $this->lesson($course, 'Intro Lesson');
        $this->enroll($asker, $course);
        $this->enroll($answerer, $course);
        $service = $this->app->make(CommunityService::class);

        try {
            $service->askQuestion((string) $outsider->getKey(), $course, $lesson, 'Help', 'Please explain');
            $this->fail('Expected access exception.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $question = $service->askQuestion(
            (string) $asker->getKey(),
            $course,
            $lesson,
            'What is this?',
            'Please explain this lesson.'
        );

        $this->assertSame(LessonQuestion::STATUS_PUBLISHED, $question->status);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $instructor->getKey(),
            'event' => 'qa.answered',
        ]);

        $answer = $service->answerQuestion((string) $answerer->getKey(), $question, 'Here is the answer.');
        $this->assertFalse($answer->is_instructor);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $asker->getKey(),
            'event' => 'qa.new_answer',
        ]);

        try {
            $service->acceptAnswer((string) $answerer->getKey(), $question, $answer);
            $this->fail('Expected acceptance permission failure.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $accepted = $service->acceptAnswer((string) $asker->getKey(), $question->fresh(), $answer);
        $this->assertTrue($accepted->is_accepted);
        $this->assertSame((string) $answer->getKey(), (string) $question->fresh()->accepted_answer_id);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $answerer->getKey(),
            'event' => 'qa.answered',
        ]);
        $this->assertGreaterThanOrEqual(3, UserNotification::query()->count());

        $secondAnswer = $service->answerQuestion((string) $asker->getKey(), $question->fresh(), 'Follow up');
        $acceptedAgain = $service->acceptAnswer((string) $instructor->getKey(), $question->fresh(), $secondAnswer);
        $this->assertTrue($acceptedAgain->is_accepted);
        $this->assertSame((string) $secondAnswer->getKey(), (string) $question->fresh()->accepted_answer_id);
        $this->assertFalse((bool) LessonAnswer::query()->find($answer->getKey())->is_accepted);
    }

    public function test_discussion_enrollment_lock_instructor_flag_and_notification(): void
    {
        $instructor = $this->instructor();
        $author = $this->user(['name' => 'Discussion Author']);
        $student = $this->user(['name' => 'Replying Student']);
        $outsider = $this->user();
        $course = $this->course($instructor);
        $this->enroll($author, $course);
        $this->enroll($student, $course);
        $service = $this->app->make(CommunityService::class);

        try {
            $service->createDiscussion((string) $outsider->getKey(), (string) $course->getKey(), [
                'title' => 'Blocked',
                'body' => 'Should fail',
            ]);
            $this->fail('Expected access exception.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $discussion = $service->createDiscussion((string) $author->getKey(), (string) $course->getKey(), [
            'title' => 'Study group',
            'body' => 'Who wants to study together?',
        ]);

        $studentReply = $service->replyToDiscussion((string) $student->getKey(), $discussion, 'Me too!');
        $this->assertFalse($studentReply->is_instructor);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $author->getKey(),
            'event' => 'discussion.reply',
        ]);

        $instructorReply = $service->replyToDiscussion((string) $instructor->getKey(), $discussion, 'Welcome everyone.');
        $this->assertTrue($instructorReply->is_instructor);

        $discussion->forceFill(['is_locked' => true])->save();

        try {
            $service->replyToDiscussion((string) $student->getKey(), $discussion->fresh(), 'Locked reply');
            $this->fail('Expected locked discussion validation failure.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('body', $exception->errors());
        }

        $this->assertSame(2, DiscussionReply::query()->where('discussion_id', $discussion->getKey())->count());
    }

    public function test_reaction_and_follow_toggles_are_unique_and_reports_can_be_moderated(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $course = $this->course($instructor);
        $lesson = $this->lesson($course);
        $this->enroll($student, $course);
        $service = $this->app->make(CommunityService::class);

        $question = $service->askQuestion((string) $student->getKey(), $course, $lesson, 'Like me', 'Please');

        $first = $service->toggleReaction((string) $student->getKey(), 'question', (string) $question->getKey());
        $this->assertTrue($first['active']);
        $this->assertSame(1, $first['count']);
        $this->assertSame(1, Reaction::query()->count());

        $second = $service->toggleReaction((string) $student->getKey(), 'question', (string) $question->getKey());
        $this->assertFalse($second['active']);
        $this->assertSame(0, $second['count']);
        $this->assertSame(0, Reaction::query()->count());

        $following = $service->toggleFollow((string) $student->getKey(), 'question', (string) $question->getKey());
        $this->assertTrue($following['following']);
        $this->assertSame(1, Follow::query()->count());
        $unfollowed = $service->toggleFollow((string) $student->getKey(), 'question', (string) $question->getKey());
        $this->assertFalse($unfollowed['following']);

        $report = $service->report((string) $student->getKey(), 'question', (string) $question->getKey(), 'Spam content');
        $this->assertSame(ModerationReport::STATUS_OPEN, $report->status);
        $duplicate = $service->report((string) $student->getKey(), 'question', (string) $question->getKey(), 'Spam again');
        $this->assertSame((string) $report->getKey(), (string) $duplicate->getKey());
        $this->assertSame(1, ModerationReport::query()->count());

        $admin = $this->admin();
        $moderated = $service->moderate('report', (string) $report->getKey(), 'resolve', (string) $admin->getKey(), 'Handled');
        $this->assertSame(ModerationReport::STATUS_RESOLVED, $moderated->status);
        $this->assertSame((string) $admin->getKey(), (string) $moderated->resolved_by);
        $this->assertSame('Handled', $moderated->note);

        $hiddenQuestion = $service->moderate('question', (string) $question->getKey(), 'hide');
        $this->assertSame(LessonQuestion::STATUS_HIDDEN, $hiddenQuestion->status);

        $discussion = $service->createDiscussion((string) $student->getKey(), (string) $course->getKey(), [
            'title' => 'Moderate me',
            'body' => 'Some body',
        ]);
        $pinned = $service->moderate('discussion', (string) $discussion->getKey(), 'pin');
        $this->assertTrue($pinned->is_pinned);
        $locked = $service->moderate(Discussion::class, (string) $discussion->getKey(), 'lock');
        $this->assertTrue($locked->is_locked);
    }

    public function test_global_discussion_can_be_replied_to_by_any_authenticated_user(): void
    {
        $user = $this->user();
        $service = $this->app->make(CommunityService::class);

        $discussion = $service->createDiscussion((string) $user->getKey(), null, [
            'title' => 'Global topic',
            'body' => 'Hello everyone',
        ]);

        $other = $this->user();
        $reply = $service->replyToDiscussion((string) $other->getKey(), $discussion, 'General reply');
        $this->assertSame((string) $discussion->getKey(), (string) $reply->discussion_id);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $user->getKey(),
            'event' => 'discussion.reply',
        ]);
    }
}
