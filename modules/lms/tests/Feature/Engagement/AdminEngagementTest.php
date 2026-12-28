<?php

namespace Modules\Lms\Tests\Feature\Engagement;

use Illuminate\Support\Facades\Mail;
use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\Discussion;
use Modules\Lms\Models\ModerationReport;
use Modules\Lms\Models\Review;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\Engagement\CommunityService;
use Modules\Lms\Services\Engagement\ReviewService;

class AdminEngagementTest extends EngagementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_review_moderation_permissions_updates_aggregates_and_audits(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $plainUser = $this->user();
        $admin = $this->admin();
        $course = $this->course($instructor);
        $this->enroll($student, $course);
        $review = $this->app->make(ReviewService::class)->create(
            (string) $student->getKey(),
            (string) $course->getKey(),
            ['rating' => 5, 'comment' => 'Great']
        );

        $this->actingAs($plainUser, 'web')
            ->get(route('admin.lms.reviews.index'))
            ->assertForbidden();

        $this->actingAs($plainUser, 'web')
            ->put(route('admin.lms.reviews.update', $review), ['status' => 'hidden'])
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.reviews.index'))
            ->assertOk()
            ->assertSee('Great');

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.reviews.update', $review), [
                'status' => 'hidden',
                'note' => 'Does not follow guidelines',
            ])
            ->assertRedirect();

        $this->assertSame(Review::STATUS_HIDDEN, $review->fresh()->status);
        $this->assertSame(0, $course->fresh()->rating_count);
        $this->assertDatabaseHas('lms_audit_logs', [
            'action' => 'review.update',
            'subject_type' => Review::class,
            'subject_id' => $review->getKey(),
        ]);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.reviews.update', $review), ['status' => 'approved'])
            ->assertRedirect();

        $this->assertSame(1, $course->fresh()->rating_count);
        $this->assertSame(5.0, (float) $course->fresh()->rating_avg);

        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.reviews.destroy', $review))
            ->assertRedirect();

        $this->assertSame(0, Review::query()->count());
        $this->assertSame(0, $course->fresh()->rating_count);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'review.delete']);
    }

    public function test_discussion_moderation_permissions_reports_and_audit(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $plainUser = $this->user();
        $admin = $this->admin();
        $course = $this->course($instructor);
        $this->enroll($student, $course);
        $service = $this->app->make(CommunityService::class);

        $discussion = $service->createDiscussion((string) $student->getKey(), (string) $course->getKey(), [
            'title' => 'Moderation target',
            'body' => 'Body text',
        ]);
        $report = $service->report((string) $student->getKey(), Discussion::class, (string) $discussion->getKey(), 'Bad behavior');

        $this->actingAs($plainUser, 'web')
            ->get(route('admin.lms.discussions.index'))
            ->assertForbidden();

        $this->actingAs($plainUser, 'web')
            ->put(route('admin.lms.discussions.update'), [
                'target_type' => 'discussion',
                'target_id' => $discussion->getKey(),
                'action' => 'hide',
            ])
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.discussions.index'))
            ->assertOk()
            ->assertSee('Moderation target');

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.discussions.update'), [
                'target_type' => 'discussion',
                'target_id' => $discussion->getKey(),
                'action' => 'hide',
            ])
            ->assertRedirect();

        $this->assertSame('hidden', $discussion->fresh()->status);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.discussions.update'), [
                'target_type' => 'report',
                'target_id' => $report->getKey(),
                'action' => 'resolve',
                'note' => 'Resolved by admin',
            ])
            ->assertRedirect();

        $this->assertSame(ModerationReport::STATUS_RESOLVED, $report->fresh()->status);
        $this->assertSame((string) $admin->getKey(), (string) $report->fresh()->resolved_by);
        $this->assertGreaterThanOrEqual(2, AuditLog::query()->where('action', 'discussion.moderate')->count());
    }

    public function test_admin_notifications_listing_broadcast_and_permissions(): void
    {
        $plainUser = $this->user();
        $admin = $this->admin();
        $target = $this->user(['email' => 'target@example.test', 'name' => 'Target User']);

        $this->actingAs($plainUser, 'web')
            ->get(route('admin.lms.notifications.index'))
            ->assertForbidden();

        $this->actingAs($plainUser, 'web')
            ->post(route('admin.lms.notifications.store'), [
                'target' => 'user',
                'user_email' => $target->email,
                'title' => 'Forbidden',
                'body' => 'Should not send',
            ])
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->post(route('admin.lms.notifications.store'), [
                'target' => 'user',
                'user_email' => 'TARGET@example.test',
                'title' => 'Welcome notice',
                'body' => 'Important message',
                'url' => '/student',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $target->getKey(),
            'event' => 'admin.broadcast',
            'title' => 'Welcome notice',
            'body' => 'Important message',
            'url' => '/student',
        ]);
        $this->assertSame(1, UserNotification::query()->where('user_id', $target->getKey())->count());
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'notification.broadcast']);

        $other = $this->user(['email' => 'other@example.test']);
        $this->actingAs($admin, 'web')
            ->post(route('admin.lms.notifications.store'), [
                'target' => 'all',
                'title' => 'Everyone',
                'body' => 'Hello all',
            ])
            ->assertRedirect();

        $this->assertSame(1, UserNotification::query()->where('user_id', $other->getKey())->where('event', 'admin.broadcast')->count());

        $this->actingAs($admin, 'web')
            ->post(route('admin.lms.notifications.store'), [
                'target' => 'user',
                'user_email' => 'missing@example.test',
                'title' => 'Nobody',
                'body' => 'Should fail',
            ])
            ->assertSessionHasErrors('user_email');

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.notifications.index'))
            ->assertOk()
            ->assertSee('Welcome notice')
            ->assertSee('admin.broadcast');
    }
}
