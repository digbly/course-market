<?php

namespace Modules\Lms\Database\Seeders;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Seeder;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\NewsletterSubscriber;
use Modules\Lms\Models\Review;
use Modules\Lms\Models\UserPreference;
use Modules\Lms\Models\Wishlist;
use Modules\Lms\Services\Engagement\ReviewService;
use Throwable;

/**
 * Optional demo data for the engagement domain. Safe to run multiple times;
 * it only seeds records when an approved instructor and published course exist.
 */
class LmsEngagementDemoSeeder extends Seeder
{
    public function run(): void
    {
        $profile = InstructorProfile::query()->approved()->first();

        if ($profile === null) {
            return;
        }

        $instructor = User::query()->find($profile->user_id);

        if ($instructor === null) {
            return;
        }

        $course = Course::query()
            ->published()
            ->where('instructor_id', $instructor->getKey())
            ->first();

        if ($course === null) {
            return;
        }

        $student = User::query()->firstOrCreate(
            ['email' => 'engagement.demo@example.test'],
            [
                'name' => 'Engagement Demo Student',
                'password' => 'password',
            ]
        );

        UserPreference::query()->firstOrCreate(
            ['user_id' => $student->getKey()],
            ['locale' => 'en', 'timezone' => 'UTC', 'marketing_opt_out' => false]
        );

        Enrollment::query()->firstOrCreate(
            [
                'user_id' => $student->getKey(),
                'course_id' => $course->getKey(),
                'source' => Enrollment::SOURCE_ADMIN,
            ],
            [
                'source_id' => 'engagement-demo',
                'status' => Enrollment::STATUS_ACTIVE,
                'granted_at' => now(),
            ]
        );

        Wishlist::query()->firstOrCreate([
            'user_id' => $student->getKey(),
            'course_id' => $course->getKey(),
        ]);

        $lesson = $course->lessons()->where('is_published', true)->first();

        if ($lesson !== null) {
            LessonQuestion::query()->firstOrCreate(
                [
                    'course_id' => $course->getKey(),
                    'lesson_id' => $lesson->getKey(),
                    'user_id' => $student->getKey(),
                ],
                [
                    'title' => 'Demo question',
                    'body' => 'This is a demo question seeded for the community Q&A screen.',
                    'status' => LessonQuestion::STATUS_PUBLISHED,
                ]
            );
        }

        if (! Review::query()->where('user_id', $student->getKey())->where('course_id', $course->getKey())->exists()) {
            try {
                app(ReviewService::class)->create(
                    (string) $student->getKey(),
                    (string) $course->getKey(),
                    [
                        'rating' => 5,
                        'title' => 'Demo review',
                        'comment' => 'This is a demo review seeded for the engagement screens.',
                    ]
                );
            } catch (Throwable) {
                // Eligibility settings may block demo reviews; the seeder remains safe.
            }
        }

        NewsletterSubscriber::query()->firstOrCreate(
            ['email' => 'engagement.demo@example.test'],
            [
                'locale' => 'en',
                'subscribed_at' => now(),
            ]
        );
    }
}
