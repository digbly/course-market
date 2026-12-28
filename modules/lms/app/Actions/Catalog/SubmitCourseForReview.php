<?php

namespace Modules\Lms\Actions\Catalog;

use Digbly\Core\Auth\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Actions\Catalog\Concerns\ResolvesPortalUrls;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseStatusHistory;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\NotificationService;

/**
 * Submits an instructor's own course for admin review after validating the
 * minimal completeness requirements.
 */
class SubmitCourseForReview
{
    use ResolvesPortalUrls;

    public function __construct(
        protected NotificationService $notifications,
        protected AuditLogger $audit
    ) {}

    public function handle(Course $course, User $instructor): Course
    {
        if ((string) $course->instructor_id !== (string) $instructor->getKey()) {
            throw new AuthorizationException(__('lms.errors.forbidden'));
        }

        $submittable = [
            Course::STATUS_DRAFT,
            Course::STATUS_CHANGES_REQUESTED,
            Course::STATUS_REJECTED,
        ];

        if (! in_array($course->status, $submittable, true)) {
            throw ValidationException::withMessages([
                'status' => __('lms_catalog.instructor.courses.errors.submit_invalid_state'),
            ]);
        }

        $errors = [];

        if (blank($course->category_id)) {
            $errors['category_id'] = __('lms_catalog.instructor.courses.errors.submit_requires_category');
        }

        $hasDescription = $course->translations()
            ->whereNotNull('short_description')
            ->where('short_description', '!=', '')
            ->exists();

        if (! $hasDescription) {
            $errors['translations'] = __('lms_catalog.instructor.courses.errors.submit_requires_description');
        }

        $hasPublishedLesson = $course->lessons()->where('is_published', true)->exists();

        if (! $hasPublishedLesson) {
            $errors['lessons'] = __('lms_catalog.instructor.courses.errors.submit_requires_lesson');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($course, $instructor): Course {
            $from = (string) $course->status;

            $course->status = Course::STATUS_SUBMITTED;
            $course->submitted_at = now();
            $course->review_notes = null;
            $course->save();

            CourseStatusHistory::query()->create([
                'course_id' => $course->getKey(),
                'from_status' => $from,
                'to_status' => $course->status,
                'actor_id' => $instructor->getKey(),
                'note' => null,
            ]);

            $this->audit->log(
                'course.submitted',
                $course,
                null,
                ['from' => $from, 'to' => $course->status],
                (string) $instructor->getKey()
            );

            $this->notifications->send(
                (string) $course->instructor_id,
                'course.submitted',
                [
                    'course' => $course->displayName(),
                    'site' => $this->siteName(),
                ],
                $this->portalUrl('instructor.courses.curriculum', $course)
            );

            return $course->refresh();
        });
    }
}
