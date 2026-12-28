<?php

namespace Modules\Lms\Tests\Feature\Engagement;

use Digbly\Core\Facades\Setting;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Review;
use Modules\Lms\Services\Engagement\ReviewService;

class ReviewServiceTest extends EngagementTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_review_requires_enrollment_and_enforces_completion_setting(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $course = $this->course($instructor);
        $service = $this->app->make(ReviewService::class);

        try {
            $service->create((string) $student->getKey(), (string) $course->getKey(), [
                'rating' => 5,
                'comment' => 'Great course',
            ]);
            $this->fail('Expected validation exception for non-enrolled review.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('course_id', $exception->errors());
        }

        $this->enroll($student, $course);

        Setting::set('lms_review_require_completion', '1');

        try {
            $service->create((string) $student->getKey(), (string) $course->getKey(), [
                'rating' => 4,
                'comment' => 'Still studying',
            ]);
            $this->fail('Expected completion requirement failure.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('course_id', $exception->errors());
        }

        CourseProgress::query()->create([
            'user_id' => $student->getKey(),
            'course_id' => $course->getKey(),
            'progress_percent' => 100,
            'completed_at' => now(),
        ]);

        $review = $service->create((string) $student->getKey(), (string) $course->getKey(), [
            'rating' => 5,
            'title' => 'Excellent',
            'comment' => 'Loved it',
        ]);

        $this->assertSame(Review::STATUS_APPROVED, $review->status);
        $this->assertTrue($review->is_verified);
        $this->assertNotNull($review->enrollment_id);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $instructor->getKey(),
            'event' => 'review.new',
        ]);
    }

    public function test_one_review_per_user_and_course(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $course = $this->course($instructor);
        $this->enroll($student, $course);
        $service = $this->app->make(ReviewService::class);

        $service->create((string) $student->getKey(), (string) $course->getKey(), ['rating' => 5]);

        $this->expectException(ValidationException::class);

        $service->create((string) $student->getKey(), (string) $course->getKey(), ['rating' => 4]);
    }

    public function test_aggregates_update_on_create_update_delete_and_moderation(): void
    {
        $instructor = $this->instructor();
        $first = $this->user();
        $second = $this->user();
        $course = $this->course($instructor);
        $this->enroll($first, $course);
        $this->enroll($second, $course);
        $service = $this->app->make(ReviewService::class);

        $reviewOne = $service->create((string) $first->getKey(), (string) $course->getKey(), [
            'rating' => 5,
            'comment' => 'Five',
        ]);
        $reviewTwo = $service->create((string) $second->getKey(), (string) $course->getKey(), [
            'rating' => 3,
            'comment' => 'Three',
        ]);

        $course->refresh();
        $this->assertSame(2, $course->rating_count);
        $this->assertSame(4.0, (float) $course->rating_avg);

        $service->update($reviewOne, (string) $first->getKey(), ['rating' => 1, 'comment' => 'Updated']);
        $course->refresh();
        $this->assertSame(2, $course->rating_count);
        $this->assertSame(2.0, (float) $course->rating_avg);

        $service->updateStatus($reviewOne, Review::STATUS_HIDDEN);
        $course->refresh();
        $this->assertSame(1, $course->rating_count);
        $this->assertSame(3.0, (float) $course->rating_avg);

        try {
            $service->delete($reviewTwo, (string) $first->getKey());
            $this->fail('Expected ownership exception.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $service->delete($reviewTwo, (string) $second->getKey());
        $course->refresh();
        $this->assertSame(0, $course->rating_count);
        $this->assertSame(0.0, (float) $course->rating_avg);
    }

    public function test_instructor_can_approve_review_and_admin_delete_recomputes(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $course = $this->course($instructor);
        $this->enroll($student, $course);
        $service = $this->app->make(ReviewService::class);

        $review = $service->create((string) $student->getKey(), (string) $course->getKey(), ['rating' => 5]);

        $service->hide($review);
        $this->assertSame(0, $course->refresh()->rating_count);

        $service->approve($review->fresh());
        $this->assertSame(1, $course->refresh()->rating_count);

        $service->deleteAsAdmin($review->fresh());
        $this->assertSame(0, $course->refresh()->rating_count);
        $this->assertSame(0, Review::query()->count());
    }
}
