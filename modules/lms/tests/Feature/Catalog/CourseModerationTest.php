<?php

namespace Modules\Lms\Tests\Feature\Catalog;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseRevision;
use Modules\Lms\Models\CourseStatusHistory;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\MediaAsset;

class CourseModerationTest extends CatalogTestCase
{
    public function test_instructor_creates_course_and_submits_for_review(): void
    {
        $category = $this->makeCategory('Programming');
        [$instructor] = $this->makeInstructor();

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.courses.store'), [
                'translations' => [[
                    'locale' => 'en',
                    'name' => 'Laravel 101',
                    'slug' => '',
                    'short_description' => 'Learn Laravel',
                    'description' => 'A deep dive into Laravel',
                    'meta_title' => 'Laravel course',
                    'meta_description' => 'Learn Laravel fast',
                ]],
                'category_id' => $category->getKey(),
                'tags' => 'PHP, Laravel',
                'level' => 'beginner',
                'language' => 'en',
                'price' => '29.99',
                'compare_at_price' => '49.99',
                'sale_price' => '',
                'duration_minutes' => 120,
                'requirements' => 'Basic PHP',
                'audience' => 'Developers',
                'objectives' => "Build applications\nWrite tests",
                'completion_conditions' => [
                    'complete_lessons' => 1,
                    'pass_quizzes' => 0,
                    'submit_assignments' => 1,
                ],
            ])
            ->assertRedirect();

        $course = Course::query()->where('instructor_id', $instructor->getKey())->firstOrFail();

        $this->assertSame(2999, $course->price);
        $this->assertSame(4999, $course->compare_at_price);
        $this->assertNull($course->sale_price);
        $this->assertSame('Laravel 101', $course->displayName());
        $this->assertNotEmpty($course->displaySlug());
        $this->assertSame(['complete_lessons' => true, 'pass_quizzes' => false, 'submit_assignments' => true], $course->completionConditions());
        $this->assertSame(['Build applications', 'Write tests'], $course->objectives);
        $this->assertEqualsCanonicalizing(['PHP', 'Laravel'], $course->tags->pluck('name')->all());

        // Submission fails without a published lesson.
        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.courses.submit', $course))
            ->assertSessionHasErrors('lessons');

        $this->assertSame(Course::STATUS_DRAFT, $course->refresh()->status);

        $chapter = $course->chapters()->create(['position' => 0, 'is_published' => true]);
        $chapter->translations()->create(['locale' => 'en', 'title' => 'Getting started', 'description' => null]);
        $lesson = $course->lessons()->create([
            'chapter_id' => $chapter->getKey(),
            'type' => Lesson::TYPE_TEXT,
            'position' => 0,
            'is_published' => true,
        ]);
        $lesson->translations()->create([
            'locale' => 'en',
            'title' => 'Intro',
            'description' => null,
            'content' => '<p>Hello</p>',
        ]);

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.courses.submit', $course))
            ->assertRedirect(route('frontend.instructor.courses.edit', $course));

        $course->refresh();

        $this->assertSame(Course::STATUS_SUBMITTED, $course->status);
        $this->assertNotNull($course->submitted_at);
        $this->assertDatabaseHas('lms_course_status_histories', [
            'course_id' => $course->getKey(),
            'from_status' => Course::STATUS_DRAFT,
            'to_status' => Course::STATUS_SUBMITTED,
            'actor_id' => $instructor->getKey(),
        ]);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $instructor->getKey(),
            'event' => 'course.submitted',
        ]);
    }

    public function test_admin_moderation_lifecycle_and_revisions(): void
    {
        [$instructor] = $this->makeInstructor();
        $course = $this->makeCourse($instructor, ['status' => Course::STATUS_SUBMITTED, 'submitted_at' => now()]);
        $this->addPublishedLesson($course);
        $admin = $this->admin();

        // Request changes requires a note.
        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), ['action' => 'request_changes'])
            ->assertSessionHasErrors('note');

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), [
                'action' => 'request_changes',
                'note' => 'Please add a lesson',
            ])
            ->assertRedirect(route('admin.lms.courses.show', $course));

        $course->refresh();
        $this->assertSame(Course::STATUS_CHANGES_REQUESTED, $course->status);
        $this->assertSame('Please add a lesson', $course->review_notes);
        $this->assertDatabaseHas('lms_notifications', ['user_id' => $instructor->getKey(), 'event' => 'course.changes_requested']);

        // Instructor resubmits and admin rejects (reason required), then resubmits again.
        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.courses.submit', $course))
            ->assertRedirect();
        $this->assertSame(Course::STATUS_SUBMITTED, $course->refresh()->status);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), ['action' => 'reject'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), [
                'action' => 'reject',
                'reason' => 'Not enough content',
            ])
            ->assertRedirect();

        $course->refresh();
        $this->assertSame(Course::STATUS_REJECTED, $course->status);
        $this->assertSame('Not enough content', $course->review_notes);
        $this->assertDatabaseHas('lms_notifications', ['user_id' => $instructor->getKey(), 'event' => 'course.rejected']);

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.courses.submit', $course))
            ->assertRedirect();
        $this->assertSame(Course::STATUS_SUBMITTED, $course->refresh()->status);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), ['action' => 'under_review'])
            ->assertRedirect();
        $this->assertSame(Course::STATUS_UNDER_REVIEW, $course->refresh()->status);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), ['action' => 'approve', 'note' => 'Good'])
            ->assertRedirect();

        $course->refresh();
        $this->assertSame(Course::STATUS_APPROVED, $course->status);
        $this->assertNotNull($course->approved_at);
        $this->assertSame(1, CourseRevision::query()->where('course_id', $course->getKey())->count());
        $this->assertDatabaseHas('lms_notifications', ['user_id' => $instructor->getKey(), 'event' => 'course.approved']);

        // Publish from approved.
        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), ['action' => 'publish'])
            ->assertRedirect();

        $course->refresh();
        $this->assertSame(Course::STATUS_PUBLISHED, $course->status);
        $this->assertNotNull($course->published_at);
        $this->assertSame(2, CourseRevision::query()->where('course_id', $course->getKey())->count());

        $revision = CourseRevision::query()->where('course_id', $course->getKey())->latest()->firstOrFail();
        $this->assertSame($course->getKey(), $revision->snapshot['course']['id']);

        // Suspend, archive, restore.
        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), ['action' => 'suspend', 'reason' => 'Policy'])
            ->assertRedirect();
        $this->assertSame(Course::STATUS_SUSPENDED, $course->refresh()->status);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), ['action' => 'archive'])
            ->assertRedirect();
        $this->assertSame(Course::STATUS_ARCHIVED, $course->refresh()->status);

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $course), ['action' => 'restore'])
            ->assertRedirect();
        $this->assertSame(Course::STATUS_DRAFT, $course->refresh()->status);

        $this->assertGreaterThanOrEqual(8, CourseStatusHistory::query()->where('course_id', $course->getKey())->count());
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'course.approve']);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'course.publish']);
    }

    public function test_invalid_transitions_and_delete_rules(): void
    {
        [$instructor] = $this->makeInstructor();
        $draft = $this->makeCourse($instructor, ['status' => Course::STATUS_DRAFT], 'Draft Course');
        $published = $this->makeCourse($instructor, [
            'status' => Course::STATUS_PUBLISHED,
            'published_at' => now(),
            'review_notes' => 'Internal note',
        ], 'Published Course');
        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.courses.update', $draft), ['action' => 'approve'])
            ->assertSessionHasErrors('action');
        $this->assertSame(Course::STATUS_DRAFT, $draft->refresh()->status);

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.courses.show', $published))
            ->assertOk()
            ->assertSee('Published Course')
            ->assertSee('Internal note');

        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.courses.destroy', $published))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('lms_courses', ['id' => $published->getKey()]);

        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.courses.destroy', $draft))
            ->assertRedirect(route('admin.lms.courses.index'));
        $this->assertDatabaseMissing('lms_courses', ['id' => $draft->getKey()]);
    }

    public function test_instructor_cannot_access_another_instructors_course(): void
    {
        [$owner] = $this->makeInstructor();
        [$other] = $this->makeInstructor();
        $course = $this->makeCourse($owner);
        $chapter = $course->chapters()->create(['position' => 0, 'is_published' => true]);
        $chapter->translations()->create(['locale' => 'en', 'title' => 'Chapter']);
        $lesson = $course->lessons()->create([
            'chapter_id' => $chapter->getKey(),
            'type' => Lesson::TYPE_TEXT,
            'position' => 0,
            'is_published' => true,
        ]);
        $lesson->translations()->create(['locale' => 'en', 'title' => 'Lesson', 'content' => '<p>Hi</p>']);

        $this->actingAs($other, 'web')->get(route('frontend.instructor.courses.edit', $course))->assertForbidden();
        $this->actingAs($other, 'web')->get(route('frontend.instructor.courses.curriculum', $course))->assertForbidden();
        $this->actingAs($other, 'web')
            ->put(route('frontend.instructor.courses.update', $course), [
                'translations' => [['locale' => 'en', 'name' => 'Stolen', 'slug' => 'stolen']],
            ])
            ->assertForbidden();
        $this->actingAs($other, 'web')
            ->post(route('frontend.instructor.courses.submit', $course))
            ->assertForbidden();
        $this->actingAs($other, 'web')
            ->delete(route('frontend.instructor.courses.destroy', $course))
            ->assertForbidden();
        $this->actingAs($other, 'web')
            ->post(route('frontend.instructor.chapters.store', $course), [
                'translations' => [['locale' => 'en', 'title' => 'Hacked']],
            ])
            ->assertForbidden();
        $this->actingAs($other, 'web')
            ->put(route('frontend.instructor.lessons.update', $lesson), [
                'type' => 'text',
                'translations' => [['locale' => 'en', 'title' => 'Hacked', 'content' => 'x']],
            ])
            ->assertForbidden();

        $this->assertSame(1, $course->chapters()->count());
        $this->assertSame($owner->getKey(), $course->refresh()->instructor_id);
    }

    public function test_curriculum_chapter_lesson_crud_and_reorder(): void
    {
        [$instructor] = $this->makeInstructor();
        $course = $this->makeCourse($instructor);

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.chapters.store', $course), [
                'translations' => [['locale' => 'en', 'title' => 'Chapter One', 'description' => 'First']],
            ])
            ->assertRedirect(route('frontend.instructor.courses.curriculum', $course));

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.chapters.store', $course), [
                'translations' => [['locale' => 'en', 'title' => 'Chapter Two']],
            ])
            ->assertRedirect();

        $chapters = $course->chapters()->orderBy('position')->get();
        $this->assertCount(2, $chapters);
        $this->assertSame('Chapter One', $chapters[0]->displayTitle());
        $this->assertSame([0, 1], $chapters->pluck('position')->all());

        // Reorder chapters.
        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.chapters.reorder', $course), [
                'ids' => [$chapters[1]->getKey(), $chapters[0]->getKey()],
            ])
            ->assertRedirect(route('frontend.instructor.courses.curriculum', $course));

        $this->assertSame(0, $chapters[1]->refresh()->position);
        $this->assertSame(1, $chapters[0]->refresh()->position);

        // Update chapter.
        $this->actingAs($instructor, 'web')
            ->put(route('frontend.instructor.chapters.update', $chapters[0]), [
                'translations' => [['locale' => 'en', 'title' => 'Chapter One Updated']],
                'is_published' => 0,
            ])
            ->assertRedirect();
        $this->assertSame('Chapter One Updated', $chapters[0]->refresh()->displayTitle());
        $this->assertFalse($chapters[0]->is_published);

        // Create text and external link lessons.
        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.lessons.store', $course), [
                'chapter_id' => $chapters[0]->getKey(),
                'type' => Lesson::TYPE_TEXT,
                'is_published' => 0,
                'translations' => [['locale' => 'en', 'title' => 'Intro Lesson', 'content' => '<p>Hello world</p>']],
            ])
            ->assertRedirect(route('frontend.instructor.courses.curriculum', $course));

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.lessons.store', $course), [
                'chapter_id' => $chapters[0]->getKey(),
                'type' => Lesson::TYPE_EXTERNAL_LINK,
                'external_url' => 'https://example.com/resource',
                'translations' => [['locale' => 'en', 'title' => 'External Lesson']],
            ])
            ->assertRedirect();

        $lessons = $course->lessons()->orderBy('position')->get();
        $this->assertCount(2, $lessons);
        $this->assertSame('Intro Lesson', $lessons[0]->displayTitle());
        $this->assertStringContainsString('Hello world', (string) $lessons[0]->displayContent());
        $this->assertSame('https://example.com/resource', $lessons[1]->external_url);

        // Missing content for text lesson fails.
        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.lessons.store', $course), [
                'chapter_id' => $chapters[0]->getKey(),
                'type' => Lesson::TYPE_TEXT,
                'translations' => [['locale' => 'en', 'title' => 'No Content']],
            ])
            ->assertSessionHasErrors('translations');

        // Missing video source fails.
        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.lessons.store', $course), [
                'chapter_id' => $chapters[0]->getKey(),
                'type' => Lesson::TYPE_VIDEO,
                'translations' => [['locale' => 'en', 'title' => 'Video Lesson']],
            ])
            ->assertSessionHasErrors('video_url');

        // Reorder lessons.
        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.lessons.reorder', $course), [
                'chapter_id' => $chapters[0]->getKey(),
                'ids' => [$lessons[1]->getKey(), $lessons[0]->getKey()],
            ])
            ->assertRedirect();
        $this->assertSame(0, $lessons[1]->refresh()->position);
        $this->assertSame(1, $lessons[0]->refresh()->position);

        // Update lesson.
        $this->actingAs($instructor, 'web')
            ->put(route('frontend.instructor.lessons.update', $lessons[0]), [
                'chapter_id' => $chapters[0]->getKey(),
                'type' => Lesson::TYPE_TEXT,
                'is_free_preview' => 1,
                'downloadable' => 1,
                'translations' => [['locale' => 'en', 'title' => 'Intro Updated', 'content' => '<p>Updated</p>']],
            ])
            ->assertRedirect();
        $lessons[0]->refresh();
        $this->assertSame('Intro Updated', $lessons[0]->displayTitle());
        $this->assertTrue($lessons[0]->is_free_preview);
        $this->assertTrue($lessons[0]->downloadable);

        // Delete lesson and chapter.
        $this->actingAs($instructor, 'web')
            ->delete(route('frontend.instructor.lessons.destroy', $lessons[1]))
            ->assertRedirect();
        $this->assertDatabaseMissing('lms_lessons', ['id' => $lessons[1]->getKey()]);

        $this->actingAs($instructor, 'web')
            ->delete(route('frontend.instructor.chapters.destroy', $chapters[0]))
            ->assertRedirect();
        $this->assertDatabaseMissing('lms_chapters', ['id' => $chapters[0]->getKey()]);
    }

    public function test_instructor_media_upload_validation_and_lesson_file_upload(): void
    {
        Storage::fake('local');

        [$instructor] = $this->makeInstructor();
        [$other] = $this->makeInstructor();

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.media.store'), [
                'title' => 'Intro video',
                'file' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
            ])
            ->assertRedirect(route('frontend.instructor.media.index'));

        $asset = MediaAsset::query()->where('owner_id', $instructor->getKey())->firstOrFail();
        $this->assertSame(MediaAsset::TYPE_VIDEO, $asset->type);
        $this->assertSame(MediaAsset::STATUS_READY, $asset->status);
        $this->assertStringStartsWith('lms/media/'.$instructor->getKey().'/', $asset->path);
        Storage::disk('local')->assertExists($asset->path);

        // Unsupported file type.
        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.media.store'), [
                'file' => UploadedFile::fake()->create('malware.exe', 1, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors('file');
        $this->assertSame(1, MediaAsset::query()->where('owner_id', $instructor->getKey())->count());

        // Another instructor cannot delete the asset.
        $this->actingAs($other, 'web')
            ->delete(route('frontend.instructor.media.destroy', $asset))
            ->assertForbidden();
        $this->assertSame(MediaAsset::STATUS_READY, $asset->refresh()->status);

        // Owner can delete (marks deleted, removes the stored file).
        $this->actingAs($instructor, 'web')
            ->delete(route('frontend.instructor.media.destroy', $asset))
            ->assertRedirect(route('frontend.instructor.media.index'));
        $this->assertSame(MediaAsset::STATUS_DELETED, $asset->refresh()->status);
        Storage::disk('local')->assertMissing($asset->path);

        // Lesson PDF upload creates a MediaAsset and assigns media_id.
        $course = $this->makeCourse($instructor);
        $chapter = $course->chapters()->create(['position' => 0, 'is_published' => true]);
        $chapter->translations()->create(['locale' => 'en', 'title' => 'Resources']);

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.lessons.store', $course), [
                'chapter_id' => $chapter->getKey(),
                'type' => Lesson::TYPE_PDF,
                'media_file' => UploadedFile::fake()->create('guide.pdf', 20, 'application/pdf'),
                'translations' => [['locale' => 'en', 'title' => 'Guide PDF']],
            ])
            ->assertRedirect(route('frontend.instructor.courses.curriculum', $course));

        $lesson = $course->lessons()->firstOrFail();
        $this->assertNotNull($lesson->media_id);
        $pdf = MediaAsset::query()->findOrFail($lesson->media_id);
        $this->assertSame(MediaAsset::TYPE_PDF, $pdf->type);
        $this->assertSame($instructor->getKey(), $pdf->owner_id);
    }
}
