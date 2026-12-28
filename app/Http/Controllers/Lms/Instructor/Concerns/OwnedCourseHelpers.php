<?php

namespace App\Http\Controllers\Lms\Instructor\Concerns;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Services\Learning\LearningAccess;

trait OwnedCourseHelpers
{
    protected function learningAccess(): LearningAccess
    {
        return app(LearningAccess::class);
    }

    protected function ownedCourses(User $user): Collection
    {
        $ids = $this->learningAccess()->ownedCourseIds($user);

        if ($ids === []) {
            return new Collection;
        }

        return Course::query()
            ->whereIn('id', $ids)
            ->with('translations')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    protected function ownedCourseIds(User $user): array
    {
        return $this->learningAccess()->ownedCourseIds($user);
    }

    protected function assertOwnsCourse(User $user, mixed $courseId): void
    {
        abort_unless(
            $this->learningAccess()->ownsCourse($user, (string) $courseId),
            403,
            __('lms.errors.forbidden')
        );
    }

    protected function validateLessonLink(mixed $lessonId, string $courseId, string $type): ?Lesson
    {
        if ($lessonId === null || $lessonId === '') {
            return null;
        }

        $lesson = Lesson::query()
            ->where('id', (string) $lessonId)
            ->where('course_id', $courseId)
            ->where('type', $type)
            ->first();

        if ($lesson === null) {
            throw ValidationException::withMessages([
                'lesson_id' => __('lms_learning.errors.invalid_lesson'),
            ]);
        }

        return $lesson;
    }
}
