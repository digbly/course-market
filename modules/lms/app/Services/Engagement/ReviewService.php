<?php

namespace Modules\Lms\Services\Engagement;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Review;
use Modules\Lms\Services\Engagement\Concerns\ResolvesFrontendUrls;
use Modules\Lms\Services\NotificationService;
use Throwable;

/**
 * Course review lifecycle: eligibility checks, CRUD by students, moderation
 * status transitions and aggregate recalculation.
 */
class ReviewService
{
    use ResolvesFrontendUrls;

    public function __construct(
        protected NotificationService $notifications,
        protected ?EnrollmentAccess $enrollmentAccess = null
    ) {
        $this->enrollmentAccess ??= app(EnrollmentAccess::class);
    }

    /**
     * @param  array{rating?: int|string, title?: string|null, comment?: string|null}  $data
     */
    public function create(string $userId, string $courseId, array $data): Review
    {
        $course = Course::query()->findOrFail($courseId);

        $rating = (int) ($data['rating'] ?? 0);

        if ($rating < 1 || $rating > 5) {
            throw ValidationException::withMessages([
                'rating' => __('lms_engagement.reviews.invalid_rating'),
            ]);
        }

        $enrollment = $this->eligibleEnrollment($userId, $courseId);

        if ($enrollment === null && ! $this->hasCourseAccess($userId, $courseId)) {
            throw ValidationException::withMessages([
                'course_id' => __('lms_engagement.reviews.not_enrolled'),
            ]);
        }

        if ($this->requiresCompletion() && ! $this->hasCompletedCourse($userId, $courseId)) {
            throw ValidationException::withMessages([
                'course_id' => __('lms_engagement.reviews.completion_required'),
            ]);
        }

        $existing = Review::query()
            ->where('user_id', $userId)
            ->where('course_id', $courseId)
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'course_id' => __('lms_engagement.reviews.already_reviewed'),
            ]);
        }

        $review = Review::query()->create([
            'course_id' => $courseId,
            'user_id' => $userId,
            'enrollment_id' => $enrollment?->getKey(),
            'rating' => $rating,
            'title' => $this->cleanString($data['title'] ?? null),
            'comment' => $this->cleanString($data['comment'] ?? null),
            'status' => Review::STATUS_APPROVED,
            'is_verified' => true,
        ]);

        $this->recompute($courseId);

        $this->notifyInstructor($review, $course);

        return $review->refresh();
    }

    /**
     * Update the student's own review.
     *
     * @param  array{rating?: int|string, title?: string|null, comment?: string|null}  $data
     */
    public function update(Review $review, string $userId, array $data): Review
    {
        if ((string) $review->user_id !== $userId) {
            throw new AuthorizationException(__('lms_engagement.reviews.not_owner'));
        }

        if (array_key_exists('rating', $data)) {
            $rating = (int) $data['rating'];

            if ($rating < 1 || $rating > 5) {
                throw ValidationException::withMessages([
                    'rating' => __('lms_engagement.reviews.invalid_rating'),
                ]);
            }

            $review->rating = $rating;
        }

        if (array_key_exists('title', $data)) {
            $review->title = $this->cleanString($data['title']);
        }

        if (array_key_exists('comment', $data)) {
            $review->comment = $this->cleanString($data['comment']);
        }

        $review->save();

        $this->recompute((string) $review->course_id);

        return $review->refresh();
    }

    public function delete(Review $review, string $userId): void
    {
        if ((string) $review->user_id !== $userId) {
            throw new AuthorizationException(__('lms_engagement.reviews.not_owner'));
        }

        $courseId = (string) $review->course_id;
        $review->delete();

        $this->recompute($courseId);
    }

    /**
     * Admin moderation: move the review to a new status and refresh aggregates.
     */
    public function updateStatus(Review $review, string $status, ?string $note = null): Review
    {
        if (! in_array($status, [
            Review::STATUS_PENDING,
            Review::STATUS_APPROVED,
            Review::STATUS_REJECTED,
            Review::STATUS_HIDDEN,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => __('lms_engagement.reviews.invalid_status'),
            ]);
        }

        $review->status = $status;
        $review->save();

        $this->recompute((string) $review->course_id);

        return $review->refresh();
    }

    public function approve(Review $review): Review
    {
        return $this->updateStatus($review, Review::STATUS_APPROVED);
    }

    public function reject(Review $review): Review
    {
        return $this->updateStatus($review, Review::STATUS_REJECTED);
    }

    public function hide(Review $review): Review
    {
        return $this->updateStatus($review, Review::STATUS_HIDDEN);
    }

    /**
     * Admin hard delete: remove the review and recalculate the course rating.
     */
    public function deleteAsAdmin(Review $review): void
    {
        $courseId = (string) $review->course_id;
        $review->delete();

        $this->recompute($courseId);
    }

    /**
     * Recalculate rating_avg / rating_count from approved reviews only.
     *
     * @return array{average: float, count: int}
     */
    public function recompute(string $courseId): array
    {
        $row = Review::query()
            ->where('course_id', $courseId)
            ->where('status', Review::STATUS_APPROVED)
            ->selectRaw('COUNT(*) as aggregate_count, AVG(rating) as aggregate_average')
            ->first();

        $count = (int) ($row?->aggregate_count ?? 0);
        $average = $count > 0 ? round((float) $row->aggregate_average, 2) : 0.0;

        DB::table('lms_courses')
            ->where('id', $courseId)
            ->update([
                'rating_avg' => $average,
                'rating_count' => $count,
            ]);

        return ['average' => $average, 'count' => $count];
    }

    /**
     * Alias kept for parity with the ecommerce review service.
     *
     * @return array{average: float, count: int}
     */
    public function recalculateRating(string $courseId): array
    {
        return $this->recompute($courseId);
    }

    public function eligibleEnrollment(string $userId, string $courseId): ?Enrollment
    {
        return Enrollment::query()
            ->forUserCourse($userId, $courseId)
            ->where(function ($query): void {
                $query->where('status', Enrollment::STATUS_COMPLETED)
                    ->orWhere(function ($query): void {
                        $query->where('status', Enrollment::STATUS_ACTIVE)
                            ->where(function ($query): void {
                                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                            });
                    });
            })
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('granted_at')
            ->first();
    }

    public function hasCourseAccess(string $userId, string $courseId): bool
    {
        if ($this->eligibleEnrollment($userId, $courseId) !== null) {
            return true;
        }

        try {
            return $this->enrollmentAccess->hasAccess($userId, $courseId);
        } catch (Throwable) {
            return false;
        }
    }

    public function requiresCompletion(): bool
    {
        return filter_var(setting('lms_review_require_completion', 0), FILTER_VALIDATE_BOOLEAN);
    }

    public function hasCompletedCourse(string $userId, string $courseId): bool
    {
        return CourseProgress::query()
            ->where('user_id', $userId)
            ->where('course_id', $courseId)
            ->whereNotNull('completed_at')
            ->exists();
    }

    protected function notifyInstructor(Review $review, Course $course): void
    {
        $instructorId = $course->instructor_id;

        if (! $instructorId || (string) $instructorId === (string) $review->user_id) {
            return;
        }

        $slug = $course->displaySlug();
        $url = $slug !== '' ? $this->frontendUrl('courses.show', ['slug' => $slug]) : null;

        $this->notifications->send(
            (string) $instructorId,
            'review.new',
            ['course' => $course->displayName()],
            $url
        );
    }

    protected function cleanString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
