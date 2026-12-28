<?php

namespace Modules\Lms\Services\Learning;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Throwable;

/**
 * Resolves learning access for students and instructor ownership for
 * instructor-facing learning tools.
 */
class LearningAccess
{
    public function isEnrolled(User|string $user, Course|string $course): bool
    {
        $userId = $user instanceof User ? (string) $user->getKey() : $user;
        $courseId = $course instanceof Course ? (string) $course->getKey() : $course;

        return Enrollment::query()
            ->forUserCourse($userId, $courseId)
            ->whereIn('status', [Enrollment::STATUS_ACTIVE, Enrollment::STATUS_COMPLETED])
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now())
                    ->orWhere('status', Enrollment::STATUS_COMPLETED);
            })
            ->exists();
    }

    /**
     * Whether the student has any non-revoked enrollment record (used by the
     * course overview page for expired/completed courses).
     */
    public function hasEnrollmentRecord(User|string $user, Course|string $course): bool
    {
        $userId = $user instanceof User ? (string) $user->getKey() : $user;
        $courseId = $course instanceof Course ? (string) $course->getKey() : $course;

        return Enrollment::query()
            ->forUserCourse($userId, $courseId)
            ->whereNull('revoked_at')
            ->whereNotIn('status', [Enrollment::STATUS_REVOKED])
            ->exists();
    }

    public function canAccess(User|string $user, Course|string $course): bool
    {
        return $this->isEnrolled($user, $course) || $this->ownsCourse($user, $course);
    }

    public function ownsCourse(User|string $user, Course|string $course): bool
    {
        $userId = $user instanceof User ? (string) $user->getKey() : $user;
        $courseId = $course instanceof Course ? (string) $course->getKey() : $course;

        $course = Course::query()->find($courseId);

        if ($course === null) {
            return false;
        }

        if ((string) $course->instructor_id === $userId) {
            return true;
        }

        try {
            if (Schema::hasTable('lms_course_instructors')) {
                return DB::table('lms_course_instructors')
                    ->where('course_id', $courseId)
                    ->where('user_id', $userId)
                    ->exists();
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function ownedCourseIds(User|string $user): array
    {
        $userId = $user instanceof User ? (string) $user->getKey() : $user;

        $direct = Course::query()->where('instructor_id', $userId)->pluck('id')->all();

        $collaborating = [];

        try {
            if (Schema::hasTable('lms_course_instructors')) {
                $collaborating = DB::table('lms_course_instructors')
                    ->where('user_id', $userId)
                    ->pluck('course_id')
                    ->all();
            }
        } catch (Throwable) {
            $collaborating = [];
        }

        return array_values(array_unique(array_map('strval', array_merge($direct, $collaborating))));
    }

    /**
     * @return list<string>
     */
    public function enrolledCourseIds(User|string $user): array
    {
        $userId = $user instanceof User ? (string) $user->getKey() : $user;

        return Enrollment::query()
            ->where('user_id', $userId)
            ->whereIn('status', [Enrollment::STATUS_ACTIVE, Enrollment::STATUS_COMPLETED])
            ->whereNull('revoked_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now())
                    ->orWhere('status', Enrollment::STATUS_COMPLETED);
            })
            ->distinct()
            ->pluck('course_id')
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all();
    }
}
