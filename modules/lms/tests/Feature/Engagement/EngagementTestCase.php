<?php

namespace Modules\Lms\Tests\Feature\Engagement;

use Digbly\Core\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Str;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Lesson;
use Tests\TestCase;

abstract class EngagementTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Switching actingAs() users inside one test would otherwise trigger
        // AuthenticateSession's password-hash check and log the second user out.
        $this->withoutMiddleware(AuthenticateSession::class);
    }

    protected function user(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Test User',
            'email' => 'user-'.Str::lower(Str::random(10)).'@example.com',
            'password' => 'password',
        ], $attributes));
    }

    protected function admin(): User
    {
        return $this->user([
            'name' => 'Admin User',
            'is_super_admin' => true,
        ]);
    }

    protected function instructor(): User
    {
        $user = $this->user(['name' => 'Course Instructor']);

        InstructorProfile::query()->create([
            'user_id' => $user->getKey(),
            'slug' => 'instructor-'.Str::lower(Str::random(8)),
            'display_name' => $user->name,
            'status' => InstructorProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        return $user;
    }

    protected function course(User $instructor, array $attributes = [], string $name = 'Sample Course'): Course
    {
        $course = Course::query()->create(array_merge([
            'instructor_id' => $instructor->getKey(),
            'status' => Course::STATUS_PUBLISHED,
            'published_at' => now(),
            'price' => 1000,
            'language' => 'en',
        ], $attributes));

        $course->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'short_description' => 'Short description',
            'description' => 'Long description',
        ]);

        return $course->refresh();
    }

    protected function lesson(Course $course, string $title = 'First Lesson', array $attributes = []): Lesson
    {
        $lesson = Lesson::query()->create(array_merge([
            'course_id' => $course->getKey(),
            'type' => Lesson::TYPE_TEXT,
            'position' => 1,
            'is_published' => true,
        ], $attributes));

        $lesson->translations()->create([
            'locale' => 'en',
            'title' => $title,
            'description' => 'Lesson description',
            'content' => 'Lesson content',
        ]);

        return $lesson->refresh();
    }

    protected function enroll(User $user, Course $course, string $status = Enrollment::STATUS_ACTIVE): Enrollment
    {
        return Enrollment::query()->create([
            'user_id' => $user->getKey(),
            'course_id' => $course->getKey(),
            'source' => Enrollment::SOURCE_ADMIN,
            'status' => $status,
            'granted_at' => now(),
        ]);
    }
}
