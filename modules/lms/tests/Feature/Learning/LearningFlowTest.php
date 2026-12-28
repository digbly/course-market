<?php

namespace Modules\Lms\Tests\Feature\Learning;

use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonProgress;
use Modules\Lms\Models\Note;

class LearningFlowTest extends LearningTestCase
{
    public function test_learn_page_and_progress_endpoint_are_blocked_for_non_enrolled_students(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.learn', ['course' => $course->getKey(), 'lesson' => $lesson->getKey()]))
            ->assertForbidden();

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.lessons.progress', ['lesson' => $lesson->getKey()]), [
                'current_time' => 50,
                'duration' => 100,
            ])
            ->assertForbidden();

        $this->assertSame(0, LessonProgress::query()->count());
    }

    public function test_enrolled_student_can_save_progress_via_json_endpoint(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course, ['type' => Lesson::TYPE_VIDEO, 'duration_seconds' => 100]);
        $this->enroll($student, $course);

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.lessons.progress', ['lesson' => $lesson->getKey()]), [
                'current_time' => 50,
                'duration' => 100,
                'completed' => false,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('lesson.status', LessonProgress::STATUS_IN_PROGRESS)
            ->assertJsonPath('lesson.completed', false)
            ->assertJsonPath('lesson.percent', 50)
            ->assertJsonPath('course.completed', false);

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.lessons.progress', ['lesson' => $lesson->getKey()]), [
                'current_time' => 95,
                'duration' => 100,
            ])
            ->assertOk()
            ->assertJsonPath('lesson.status', LessonProgress::STATUS_COMPLETED)
            ->assertJsonPath('lesson.completed', true)
            ->assertJsonPath('course.percent', 100)
            ->assertJsonPath('course.completed', true);

        $this->assertSame(1, Certificate::query()->where('user_id', $student->getKey())->count());
    }

    public function test_progress_endpoint_never_completes_on_open_and_requires_lesson_of_course(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course, ['type' => Lesson::TYPE_TEXT, 'duration_seconds' => 0]);
        $this->enroll($student, $course);

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.lessons.progress', ['lesson' => $lesson->getKey()]), [
                'current_time' => 0,
                'completed' => false,
            ])
            ->assertOk()
            ->assertJsonPath('lesson.completed', false);

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.lessons.progress', ['lesson' => $lesson->getKey()]), [
                'completed' => true,
            ])
            ->assertOk()
            ->assertJsonPath('lesson.completed', true)
            ->assertJsonPath('course.completed', true);
    }

    public function test_student_bookmarks_toggle_and_notes_ownership(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $other = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course, ['type' => Lesson::TYPE_TEXT, 'duration_seconds' => 0]);
        $this->enroll($student, $course);

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.bookmarks.toggle', ['lesson' => $lesson->getKey()]))
            ->assertOk()
            ->assertJsonPath('bookmarked', true);

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.bookmarks.toggle', ['lesson' => $lesson->getKey()]))
            ->assertOk()
            ->assertJsonPath('bookmarked', false);

        $this->actingAs($other, 'web')
            ->postJson(route('frontend.student.bookmarks.toggle', ['lesson' => $lesson->getKey()]))
            ->assertForbidden();

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.notes.store'), [
                'lesson_id' => (string) $lesson->getKey(),
                'content' => 'Remember this',
                'timestamp_seconds' => 42,
            ])
            ->assertCreated()
            ->assertJsonPath('note.content', 'Remember this');

        $note = Note::query()->firstOrFail();

        $this->actingAs($other, 'web')
            ->putJson(route('frontend.student.notes.update', ['note' => $note->getKey()]), ['content' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($other, 'web')
            ->deleteJson(route('frontend.student.notes.destroy', ['note' => $note->getKey()]))
            ->assertForbidden();

        $this->actingAs($student, 'web')
            ->putJson(route('frontend.student.notes.update', ['note' => $note->getKey()]), ['content' => 'Updated note'])
            ->assertOk()
            ->assertJsonPath('note.content', 'Updated note');

        $this->actingAs($student, 'web')
            ->deleteJson(route('frontend.student.notes.destroy', ['note' => $note->getKey()]))
            ->assertOk();
    }
}
