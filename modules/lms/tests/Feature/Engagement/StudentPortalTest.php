<?php

namespace Modules\Lms\Tests\Feature\Engagement;

use Digbly\Core\Http\Middleware\ShareAdminViewData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\Discussion;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\LoginHistory;
use Modules\Lms\Models\NotificationPreference;
use Modules\Lms\Models\Review;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Models\UserPreference;

class StudentPortalTest extends EngagementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ShareAdminViewData::class);
        Mail::fake();
    }

    public function test_profile_edit_and_update_with_preferences(): void
    {
        $student = $this->user(['name' => 'Old Name', 'email' => 'old@example.test']);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.profile.edit'))
            ->assertOk()
            ->assertSee('Old Name')
            ->assertSee('old@example.test');

        $this->actingAs($student, 'web')
            ->put(route('frontend.student.profile.update'), [
                'name' => 'New Name',
                'email' => 'new@example.test',
                'phone' => '+15551234',
                'locale' => 'vi',
                'timezone' => 'Asia/Ho_Chi_Minh',
                'marketing_opt_out' => '1',
            ])
            ->assertRedirect(route('frontend.student.profile.edit'));

        $student->refresh();
        $this->assertSame('New Name', $student->name);
        $this->assertSame('new@example.test', $student->email);

        $preference = UserPreference::query()->where('user_id', $student->getKey())->firstOrFail();
        $this->assertSame('+15551234', $preference->phone);
        $this->assertSame('vi', $preference->locale);
        $this->assertSame('Asia/Ho_Chi_Minh', $preference->timezone);
        $this->assertTrue($preference->marketing_opt_out);

        // Keeping the same email is allowed when it ignores the current user.
        $this->actingAs($student, 'web')
            ->put(route('frontend.student.profile.update'), [
                'name' => 'Same Email',
                'email' => 'new@example.test',
                'timezone' => 'UTC',
            ])
            ->assertSessionHasNoErrors();

        $other = $this->user(['email' => 'taken@example.test']);

        $this->actingAs($student, 'web')
            ->put(route('frontend.student.profile.update'), [
                'name' => 'Taken Email',
                'email' => $other->email,
                'timezone' => 'UTC',
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($student, 'web')
            ->put(route('frontend.student.profile.update'), [
                'name' => 'Bad Locale',
                'email' => 'new@example.test',
                'locale' => 'xx',
                'timezone' => 'UTC',
            ])
            ->assertSessionHasErrors('locale');
    }

    public function test_profile_avatar_upload_uses_core_media_collection(): void
    {
        Storage::fake('public');
        config()->set('media-library.disk_name', 'public');

        $student = $this->user();

        $this->actingAs($student, 'web')
            ->put(route('frontend.student.profile.update'), [
                'name' => $student->name,
                'email' => $student->email,
                'timezone' => 'UTC',
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 120, 120),
            ])
            ->assertSessionHasNoErrors();

        $this->assertNotEmpty($student->fresh()->getMedia('avatar'));
        $this->assertNotNull($student->fresh()->avatarUrl());
    }

    public function test_security_page_updates_password_and_shows_login_history(): void
    {
        $student = $this->user();
        $student->forceFill(['password' => 'old-password'])->save();

        LoginHistory::query()->create([
            'user_id' => $student->getKey(),
            'ip' => '127.0.0.1',
            'user_agent' => 'PHPUnit Agent',
            'logged_in_at' => now()->subDay(),
        ]);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.security.index'))
            ->assertOk()
            ->assertSee('127.0.0.1')
            ->assertSee('PHPUnit Agent');

        $this->actingAs($student, 'web')
            ->put(route('frontend.student.security.password'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($student, 'web')
            ->put(route('frontend.student.security.password'), [
                'current_password' => 'old-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password-1', $student->fresh()->password));
    }

    public function test_notifications_listing_mark_read_and_preferences(): void
    {
        $student = $this->user();
        $other = $this->user();

        $unread = UserNotification::query()->create([
            'user_id' => $student->getKey(),
            'group' => UserNotification::GROUP_COMMUNITY,
            'event' => 'qa.new_answer',
            'title' => 'Unread notification',
            'body' => 'Body copy',
        ]);
        $second = UserNotification::query()->create([
            'user_id' => $student->getKey(),
            'group' => UserNotification::GROUP_ACCOUNT,
            'event' => 'account.registered',
            'title' => 'Second notification',
            'body' => null,
        ]);
        $otherNotification = UserNotification::query()->create([
            'user_id' => $other->getKey(),
            'group' => UserNotification::GROUP_SYSTEM,
            'event' => 'admin.broadcast',
            'title' => 'Other user only',
            'body' => null,
        ]);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.notifications.index'))
            ->assertOk()
            ->assertSee('Unread notification')
            ->assertDontSee('Other user only');

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('Unread notification');

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.notifications.read'), ['id' => $unread->getKey()])
            ->assertRedirect();

        $this->assertNotNull($unread->fresh()->read_at);

        // Cannot mark another user's notification.
        $this->actingAs($student, 'web')
            ->post(route('frontend.student.notifications.read'), ['id' => $otherNotification->getKey()])
            ->assertNotFound();

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.notifications.read'), ['all' => '1'])
            ->assertRedirect();

        $this->assertNotNull($second->fresh()->read_at);

        $this->actingAs($student, 'web')
            ->put(route('frontend.student.notifications.preferences'), [
                'groups' => [
                    'account' => ['in_app' => '1', 'email' => '0'],
                    'learning' => ['in_app' => '0', 'email' => '1'],
                    'marketing' => ['in_app' => '0', 'email' => '0'],
                ],
            ])
            ->assertRedirect();

        $accountPref = NotificationPreference::query()
            ->where('user_id', $student->getKey())
            ->where('group', 'account')
            ->firstOrFail();
        $this->assertTrue($accountPref->in_app);
        $this->assertFalse($accountPref->email);

        $marketingPref = NotificationPreference::query()
            ->where('user_id', $student->getKey())
            ->where('group', 'marketing')
            ->firstOrFail();
        $this->assertFalse($marketingPref->in_app);
        $this->assertFalse($marketingPref->email);
    }

    public function test_student_review_routes_create_update_and_delete(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $course = $this->course($instructor);
        $this->enroll($student, $course);

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.reviews.store'), [
                'course_id' => $course->getKey(),
                'rating' => 4,
                'title' => 'Solid course',
                'comment' => 'Learned a lot',
            ])
            ->assertSessionHasNoErrors();

        $review = Review::query()->where('user_id', $student->getKey())->firstOrFail();

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.reviews.index'))
            ->assertOk()
            ->assertSee('Solid course');

        $this->actingAs($student, 'web')
            ->put(route('frontend.student.reviews.update', $review), [
                'rating' => 5,
                'title' => 'Excellent course',
                'comment' => 'Even better on replay',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(5, $review->fresh()->rating);
        $this->assertSame(5.0, (float) $course->fresh()->rating_avg);

        $intruder = $this->user();
        $this->actingAs($intruder, 'web')
            ->put(route('frontend.student.reviews.update', $review), ['rating' => 1])
            ->assertForbidden();

        $this->actingAs($student, 'web')
            ->delete(route('frontend.student.reviews.destroy', $review))
            ->assertRedirect();

        $this->assertSame(0, Review::query()->count());
        $this->assertSame(0, $course->fresh()->rating_count);
    }

    public function test_student_community_pages_and_actions(): void
    {
        $instructor = $this->instructor();
        $student = $this->user(['name' => 'Student One']);
        $peer = $this->user(['name' => 'Student Two']);
        $outsider = $this->user();
        $course = $this->course($instructor, [], 'Community Course');
        $lesson = $this->lesson($course, 'Welcome Lesson');
        $this->enroll($student, $course);
        $this->enroll($peer, $course);

        $this->actingAs($outsider, 'web')
            ->get(route('frontend.student.qa.index', $course))
            ->assertForbidden();

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.qa.index', $course))
            ->assertOk()
            ->assertSee('Welcome Lesson');

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.qa.store', $course), [
                'lesson_id' => $lesson->getKey(),
                'title' => 'Question title',
                'body' => 'How does this work?',
            ])
            ->assertSessionHasNoErrors();

        $question = LessonQuestion::query()->where('user_id', $student->getKey())->firstOrFail();

        $this->actingAs($peer, 'web')
            ->post(route('frontend.student.qa.answer', $question), ['body' => 'Here is an answer'])
            ->assertSessionHasNoErrors();

        $answer = LessonAnswer::query()->where('question_id', $question->getKey())->firstOrFail();
        $this->assertFalse($answer->is_instructor);

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.qa.accept', [$question, $answer]))
            ->assertSessionHasNoErrors();

        $this->assertSame((string) $answer->getKey(), (string) $question->fresh()->accepted_answer_id);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.qa.index', $course))
            ->assertOk()
            ->assertSee('Question title')
            ->assertSee('Here is an answer')
            ->assertSee('Accepted answer');
    }

    public function test_student_discussion_pages_and_reply_actions(): void
    {
        $instructor = $this->instructor();
        $student = $this->user(['name' => 'Topic Starter']);
        $peer = $this->user(['name' => 'Replier User']);
        $course = $this->course($instructor, [], 'Discussion Course');
        $this->enroll($student, $course);
        $this->enroll($peer, $course);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.discussions.index', $course))
            ->assertOk();

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.discussions.store', $course), [
                'title' => 'First topic',
                'body' => 'Let us discuss the lessons.',
            ])
            ->assertRedirect();

        $discussion = Discussion::query()->where('course_id', $course->getKey())->firstOrFail();

        $this->actingAs($peer, 'web')
            ->post(route('frontend.student.discussions.reply', $discussion), [
                'body' => 'Great idea, I am in.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.discussions.show', $discussion))
            ->assertOk()
            ->assertSee('First topic')
            ->assertSee('Great idea, I am in.');

        $this->actingAs($peer, 'web')
            ->postJson(route('frontend.student.community.reaction.toggle'), [
                'reactable_type' => 'discussion',
                'reactable_id' => $discussion->getKey(),
            ])
            ->assertOk()
            ->assertJson(['active' => true, 'count' => 1]);

        $this->actingAs($peer, 'web')
            ->postJson(route('frontend.student.community.follow.toggle'), [
                'followable_type' => 'discussion',
                'followable_id' => $discussion->getKey(),
            ])
            ->assertOk()
            ->assertJson(['following' => true]);

        $this->actingAs($peer, 'web')
            ->postJson(route('frontend.student.community.report'), [
                'reportable_type' => 'discussion',
                'reportable_id' => $discussion->getKey(),
                'reason' => 'Testing report flow',
            ])
            ->assertOk()
            ->assertJson(['status' => 'open']);
    }

    public function test_student_ai_tutor_demo_json_and_no_js_fallback(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $course = $this->course($instructor, [], 'AI Tutor Course');
        $this->lesson($course, 'AI Lesson One');
        $this->enroll($student, $course);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.ai-tutor.index'))
            ->assertOk()
            ->assertSee('AI Tutor (Demo)');

        $response = $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.ai-tutor.message'), [
                'message' => 'How do quizzes work?',
                'course_id' => $course->getKey(),
            ])
            ->assertOk()
            ->assertJsonPath('demo', true)
            ->assertJsonPath('intent', 'quiz')
            ->assertJsonPath('course_id', $course->getKey());

        $payload = $response->json();
        $this->assertStringContainsString('AI Tutor Course', $payload['answer']);
        $this->assertSame(['AI Lesson One'], $payload['lessons']);
        $this->assertNotEmpty($payload['suggestions']);

        $otherCourse = $this->course($instructor, [], 'Locked Course');

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.ai-tutor.message'), [
                'message' => 'Hello',
                'course_id' => $otherCourse->getKey(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('course_id');

        $this->actingAs($student, 'web')
            ->from(route('frontend.student.ai-tutor.index'))
            ->post(route('frontend.student.ai-tutor.message'), [
                'message' => 'Tell me about the lessons',
                'course_id' => $course->getKey(),
            ])
            ->assertRedirect(route('frontend.student.ai-tutor.index'))
            ->assertSessionHas('ai_answer');
    }
}
