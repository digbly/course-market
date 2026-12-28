<?php

namespace Modules\Lms\Tests\Feature\Catalog;

use Digbly\Core\Auth\Models\User;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Lesson;

class InstructorPortalPagesTest extends CatalogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_apply_page_and_approved_guard(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user, 'web')
            ->get(route('frontend.instructor.apply'))
            ->assertOk()
            ->assertSee(__('lms_catalog.instructor.apply.title'));

        // Approved-only routes redirect unapproved users back to the application page.
        $this->actingAs($user, 'web')
            ->get(route('frontend.instructor.dashboard'))
            ->assertRedirect(route('frontend.instructor.apply'));

        // Pending application shows the status page.
        $pending = InstructorProfile::query()->create([
            'user_id' => $user->getKey(),
            'slug' => 'pending-instructor',
            'display_name' => 'Pending Instructor',
            'status' => InstructorProfile::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        $this->actingAs($user, 'web')
            ->get(route('frontend.instructor.apply'))
            ->assertOk()
            ->assertSee('Pending Instructor');
    }

    public function test_instructor_portal_pages_render(): void
    {
        [$instructor] = $this->makeInstructor();
        $course = $this->makeCourse($instructor, [], 'Portal Course');
        $this->addPublishedLesson($course, 'Portal Lesson');

        $chapter = $course->chapters()->first();
        $lesson = $course->lessons()->first();

        $this->actingAs($instructor, 'web')->get(route('frontend.instructor.dashboard'))->assertOk();
        $this->actingAs($instructor, 'web')->get(route('frontend.instructor.profile.edit'))->assertOk();
        $this->actingAs($instructor, 'web')->get(route('frontend.instructor.courses.index'))->assertOk();
        $this->actingAs($instructor, 'web')->get(route('frontend.instructor.courses.create'))->assertOk();
        $this->actingAs($instructor, 'web')->get(route('frontend.instructor.courses.edit', $course))->assertOk();
        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.courses.curriculum', $course))
            ->assertOk()
            ->assertSee('Portal Course');
        $this->actingAs($instructor, 'web')->get(route('frontend.instructor.courses.preview', $course))->assertOk();
        $this->actingAs($instructor, 'web')->get(route('frontend.instructor.media.index'))->assertOk();

        $this->assertNotNull($chapter);
        $this->assertNotNull($lesson);
        $this->assertSame(Lesson::TYPE_TEXT, $lesson->type);
    }
}
