<?php

namespace Tests\Feature\Lms;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Facades\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\MediaAsset;
use Tests\TestCase;

class MediaStreamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        Setting::set('multiple_language', 'none');
        Setting::set('language', 'en');
        app()->setLocale('en');
    }

    protected function makeCourse(User $instructor, bool $published = true): Course
    {
        $course = Course::query()->create([
            'instructor_id' => $instructor->getKey(),
            'status' => $published ? Course::STATUS_PUBLISHED : Course::STATUS_DRAFT,
            'published_at' => $published ? now()->subDay() : null,
            'price' => 1000,
        ]);

        $course->translations()->create([
            'locale' => 'en',
            'name' => 'Test course',
            'slug' => 'test-course-'.$course->id,
            'short_description' => 'Test',
        ]);

        return $course;
    }

    protected function makeMedia(string $name = 'lesson.pdf'): MediaAsset
    {
        $path = 'lms/media/demo/'.$name.'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 demo');

        return MediaAsset::query()->create([
            'owner_id' => User::factory()->create()->getKey(),
            'type' => MediaAsset::TYPE_PDF,
            'title' => 'Lesson file',
            'original_name' => $name,
            'path' => $path,
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'size' => 14,
            'status' => MediaAsset::STATUS_READY,
        ]);
    }

    protected function makeLesson(Course $course, MediaAsset $media, array $attributes = []): Lesson
    {
        $lesson = Lesson::query()->create(array_merge([
            'course_id' => $course->getKey(),
            'type' => Lesson::TYPE_PDF,
            'position' => 0,
            'is_published' => true,
            'is_free_preview' => false,
            'media_id' => $media->getKey(),
        ], $attributes));

        $lesson->translations()->create([
            'locale' => 'en',
            'title' => 'Lesson',
            'content' => '<p>Content</p>',
        ]);

        return $lesson;
    }

    protected function makeInstructor(): User
    {
        $user = User::factory()->create();

        InstructorProfile::query()->create([
            'user_id' => $user->getKey(),
            'slug' => 'instructor-'.uniqid(),
            'display_name' => 'Instructor',
            'status' => InstructorProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        return $user;
    }

    public function test_guests_cannot_stream_locked_lesson_media(): void
    {
        $course = $this->makeCourse($this->makeInstructor());
        $media = $this->makeMedia();
        $this->makeLesson($course, $media);

        $this->get(route('frontend.media.stream', ['media' => $media->getKey()]))
            ->assertForbidden();
    }

    public function test_free_preview_media_is_available_to_guests(): void
    {
        $course = $this->makeCourse($this->makeInstructor());
        $media = $this->makeMedia('preview.pdf');
        $this->makeLesson($course, $media, ['is_free_preview' => true]);

        $this->get(route('frontend.media.stream', ['media' => $media->getKey()]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_enrolled_student_can_stream_and_download_but_outsider_is_forbidden(): void
    {
        $instructor = $this->makeInstructor();
        $course = $this->makeCourse($instructor);
        $media = $this->makeMedia('locked.pdf');
        $lesson = $this->makeLesson($course, $media);

        $student = User::factory()->create();
        $outsider = User::factory()->create();

        app(EnrollmentAccess::class)->grant((string) $student->getKey(), (string) $course->getKey(), 'order', 'item-1');

        $url = route('frontend.media.stream', ['media' => $media->getKey()]);

        $this->actingAs($student, 'web')->get($url)->assertOk();
        $this->actingAs($student, 'web')->get($url.'?download=1')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="locked.pdf"');
        $this->actingAs($outsider, 'web')->get($url)->assertForbidden();
        $this->actingAs($instructor, 'web')->get($url)->assertOk();

        // A draft course does not unlock media for guests via a preview lesson.
        $draft = $this->makeCourse($instructor, false);
        $previewMedia = $this->makeMedia('draft-preview.pdf');
        $this->makeLesson($draft, $previewMedia, ['is_free_preview' => true]);

        auth()->logout();
        $this->get(route('frontend.media.stream', ['media' => $previewMedia->getKey()]))
            ->assertForbidden();
    }
}
