<?php

namespace Modules\Lms\Tests\Feature\Catalog;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Facades\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\InstructorProfile;

class InstructorModerationTest extends CatalogTestCase
{
    public function test_application_submission_and_admin_approval_flow(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user, 'web')->post(route('frontend.instructor.apply.store'), [
            'display_name' => 'Jane Teacher',
            'headline' => 'Laravel instructor',
            'bio' => 'Experienced developer',
            'expertise' => 'Laravel, PHP',
            'social_links' => [
                'website' => 'https://example.com',
                'linkedin' => 'https://linkedin.com/in/jane',
            ],
            'payment' => [
                'bank_name' => 'ACME Bank',
                'account_name' => 'Jane Teacher',
                'account_number' => '123456789',
                'notes' => 'Primary account',
            ],
            'is_organization' => 0,
            'accept_terms' => 1,
        ]);

        $response->assertRedirect();

        $profile = InstructorProfile::query()->where('user_id', $user->getKey())->firstOrFail();

        $this->assertSame(InstructorProfile::STATUS_SUBMITTED, $profile->status);
        $this->assertSame('jane-teacher', $profile->slug);
        $this->assertSame('123456789', $profile->payment_details['account_number']);
        $this->assertNotNull($profile->submitted_at);

        $this->assertDatabaseHas('lms_instructor_profile_histories', [
            'instructor_profile_id' => $profile->getKey(),
            'actor_id' => $user->getKey(),
        ]);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $user->getKey(),
            'event' => 'instructor.submitted',
        ]);
        $this->assertDatabaseHas('lms_audit_logs', [
            'action' => 'instructor.application.submitted',
        ]);

        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.instructors.update', $profile), [
                'action' => 'approve',
                'note' => 'Verified credentials',
            ])
            ->assertRedirect(route('admin.lms.instructors.show', $profile));

        $profile->refresh();

        $this->assertSame(InstructorProfile::STATUS_APPROVED, $profile->status);
        $this->assertNotNull($profile->approved_at);
        $this->assertSame('Verified credentials', $profile->review_notes);

        $this->assertDatabaseHas('lms_instructor_profile_histories', [
            'instructor_profile_id' => $profile->getKey(),
            'actor_id' => $admin->getKey(),
        ]);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $user->getKey(),
            'event' => 'instructor.approved',
        ]);
        $this->assertDatabaseHas('lms_audit_logs', [
            'action' => 'instructor.approve',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.instructors.show', $profile))
            ->assertOk()
            ->assertSee('Jane Teacher')
            ->assertSee('ACME Bank');
    }

    public function test_reject_requires_reason_and_suspend_resume_transitions(): void
    {
        [$user, $profile] = $this->makeInstructor([
            'status' => InstructorProfile::STATUS_SUBMITTED,
            'approved_at' => null,
        ]);

        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.instructors.update', $profile), ['action' => 'reject'])
            ->assertSessionHasErrors('reason');

        $profile->refresh();
        $this->assertSame(InstructorProfile::STATUS_SUBMITTED, $profile->status);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.instructors.update', $profile), [
                'action' => 'reject',
                'reason' => 'Incomplete payout details',
            ])
            ->assertRedirect(route('admin.lms.instructors.show', $profile));

        $profile->refresh();
        $this->assertSame(InstructorProfile::STATUS_REJECTED, $profile->status);
        $this->assertSame('Incomplete payout details', $profile->review_notes);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $user->getKey(),
            'event' => 'instructor.rejected',
        ]);

        // Invalid transition: rejected -> suspend.
        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.instructors.update', $profile), ['action' => 'suspend'])
            ->assertSessionHasErrors('action');

        // Approve, suspend and resume.
        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.instructors.update', $profile), ['action' => 'approve'])
            ->assertRedirect();
        $this->assertSame(InstructorProfile::STATUS_APPROVED, $profile->refresh()->status);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.instructors.update', $profile), [
                'action' => 'suspend',
                'reason' => 'Policy review',
            ])
            ->assertRedirect();
        $this->assertSame(InstructorProfile::STATUS_SUSPENDED, $profile->refresh()->status);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.instructors.update', $profile), [
                'action' => 'resume',
                'note' => 'Review complete',
            ])
            ->assertRedirect();
        $this->assertSame(InstructorProfile::STATUS_APPROVED, $profile->refresh()->status);
    }

    public function test_resubmission_reopens_rejected_application(): void
    {
        [$user, $profile] = $this->makeInstructor([
            'status' => InstructorProfile::STATUS_REJECTED,
            'approved_at' => null,
            'review_notes' => 'Missing details',
        ]);

        $this->actingAs($user, 'web')->post(route('frontend.instructor.apply.store'), [
            'display_name' => 'Updated Name',
            'payment' => [
                'bank_name' => 'ACME Bank',
                'account_name' => 'Updated Name',
                'account_number' => '987654321',
            ],
            'is_organization' => 0,
            'accept_terms' => 1,
        ])->assertRedirect();

        $profile->refresh();

        $this->assertSame(InstructorProfile::STATUS_SUBMITTED, $profile->status);
        $this->assertNull($profile->review_notes);
        $this->assertSame('Updated Name', $profile->display_name);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $user->getKey(),
            'event' => 'instructor.submitted',
        ]);
    }

    public function test_auto_approve_setting_approves_application_immediately(): void
    {
        Setting::set('lms_instructor_auto_approve', '1');
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user, 'web')->post(route('frontend.instructor.apply.store'), [
            'display_name' => 'Auto Instructor',
            'payment' => [
                'bank_name' => 'Bank',
                'account_name' => 'Auto Instructor',
                'account_number' => '111222333',
            ],
            'is_organization' => 0,
            'accept_terms' => 1,
        ])->assertRedirect(route('frontend.instructor.dashboard'));

        $profile = InstructorProfile::query()->where('user_id', $user->getKey())->firstOrFail();
        $this->assertSame(InstructorProfile::STATUS_APPROVED, $profile->status);
        $this->assertNotNull($profile->approved_at);
    }

    public function test_approved_instructor_can_update_profile_and_encrypted_payment_details(): void
    {
        [$user, $profile] = $this->makeInstructor();

        $this->actingAs($user, 'web')
            ->put(route('frontend.instructor.profile.update'), [
                'display_name' => 'Updated Instructor',
                'headline' => 'Updated headline',
                'bio' => 'Updated bio',
                'expertise' => 'PHP',
                'social_links' => ['website' => 'https://example.org'],
                'payment' => [
                    'bank_name' => 'New Bank',
                    'account_name' => 'Updated Instructor',
                    'account_number' => '555666777',
                    'notes' => 'New note',
                ],
                'is_organization' => 0,
            ])
            ->assertRedirect(route('frontend.instructor.profile.edit'));

        $profile->refresh();

        $this->assertSame('Updated Instructor', $profile->display_name);
        $this->assertSame(InstructorProfile::STATUS_APPROVED, $profile->status);
        $this->assertSame('555666777', $profile->payment_details['account_number']);
        $this->assertSame('https://example.org', $profile->social_links['website']);

        $raw = DB::table('lms_instructor_profiles')->where('id', $profile->getKey())->value('payment_details');
        $this->assertIsString($raw);
        $this->assertStringNotContainsString('555666777', $raw);

        $this->assertDatabaseHas('lms_instructor_profile_histories', [
            'instructor_profile_id' => $profile->getKey(),
            'actor_id' => $user->getKey(),
        ]);
    }

    public function test_instructor_can_upload_profile_avatar_and_cover_images(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        [$user, $profile] = $this->makeInstructor();

        $this->actingAs($user, 'web')
            ->post(route('frontend.instructor.profile.update'), [
                '_method' => 'PUT',
                'display_name' => 'Upload Instructor',
                'is_organization' => 0,
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
                'cover' => UploadedFile::fake()->image('cover.jpg', 600, 300),
            ])
            ->assertRedirect(route('frontend.instructor.profile.edit'));

        $profile->refresh();

        $this->assertNotNull($profile->avatar_media_id);
        $this->assertNotNull($profile->cover_media_id);
        $this->assertDatabaseHas('media_items', ['id' => $profile->avatar_media_id]);
        $this->assertDatabaseHas('media_items', ['id' => $profile->cover_media_id]);
        $this->assertNotNull(lms_media_url($profile->avatar_media_id));
    }
}
