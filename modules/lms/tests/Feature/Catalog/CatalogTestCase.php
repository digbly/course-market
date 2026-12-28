<?php

namespace Modules\Lms\Tests\Feature\Catalog;

use Digbly\Core\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Lesson;
use Tests\TestCase;

abstract class CatalogTestCase extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create([
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return array{0: User, 1: InstructorProfile}
     */
    protected function makeInstructor(array $profile = [], ?User $user = null): array
    {
        $user ??= User::factory()->create(['email_verified_at' => now()]);

        $instructor = InstructorProfile::query()->create(array_merge([
            'user_id' => $user->getKey(),
            'slug' => 'instructor-'.Str::lower(Str::random(8)),
            'display_name' => $user->name,
            'status' => InstructorProfile::STATUS_APPROVED,
            'submitted_at' => now(),
            'reviewed_at' => now(),
            'approved_at' => now(),
        ], $profile));

        return [$user, $instructor];
    }

    protected function makeCategory(string $name = 'Category'): Category
    {
        $category = Category::query()->create([
            'position' => 0,
            'is_active' => true,
        ]);

        $category->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => null,
        ]);

        return $category->refresh();
    }

    public function addPublishedLesson(Course $course, string $title = 'Lesson'): Lesson
    {
        $chapter = $course->chapters()->first();

        if ($chapter === null) {
            $chapter = $course->chapters()->create(['position' => 0, 'is_published' => true]);
            $chapter->translations()->create(['locale' => 'en', 'title' => 'Chapter']);
        }

        $lesson = $course->lessons()->create([
            'chapter_id' => $chapter->getKey(),
            'type' => Lesson::TYPE_TEXT,
            'position' => $course->lessons()->count(),
            'is_published' => true,
        ]);

        $lesson->translations()->create([
            'locale' => 'en',
            'title' => $title,
            'description' => null,
            'content' => '<p>Lesson body</p>',
        ]);

        return $lesson;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function makeCourse(User $instructor, array $attributes = [], string $name = 'Test Course'): Course
    {
        if (! array_key_exists('category_id', $attributes)) {
            $attributes['category_id'] = $this->makeCategory('General '.Str::lower(Str::random(4)))->getKey();
        }

        $course = Course::query()->create(array_merge([
            'instructor_id' => $instructor->getKey(),
            'status' => Course::STATUS_DRAFT,
            'level' => Course::LEVEL_ALL,
            'language' => 'en',
            'price' => 0,
            'duration_minutes' => 0,
        ], $attributes));

        $course->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'short_description' => 'Short description',
            'description' => 'Long description',
        ]);

        return $course->refresh();
    }
}
