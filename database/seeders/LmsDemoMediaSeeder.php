<?php

namespace Database\Seeders;

use Digbly\Core\Models\MediaItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;

/**
 * Imports the photos in database/seeders/demo/images into the media library
 * and attaches them to the demo records. Images picked in the admin panel are
 * never overwritten. Run after LmsDemoSeeder.
 */
class LmsDemoMediaSeeder extends Seeder
{
    protected const COURSES = [
        'course-laravel' => 'laravel-from-zero-to-production',
        'course-figma' => 'modern-ui-ux-design-with-figma',
        'course-free-web' => 'free-intro-to-web-development',
        'course-marketing' => 'digital-marketing-fundamentals',
        'course-javascript' => 'javascript-essentials-for-web-apps',
        'course-product' => 'product-management-growth-strategy',
    ];

    protected const CATEGORIES = [
        'development', 'design', 'business', 'web-development', 'ui-ux-design', 'digital-marketing',
    ];

    protected const BUNDLES = [
        'bundle-web-starter' => 'web-development-starter-bundle',
        'bundle-design-growth' => 'design-marketing-growth-bundle',
    ];

    protected const INSTRUCTORS = ['alex-morgan', 'mia-tran'];

    public function run(): void
    {
        foreach (self::COURSES as $image => $slug) {
            $course = $this->translated(Course::class, $slug);

            $this->attach($course, 'thumbnail_media_id', $image);
            $this->attach($course, 'cover_media_id', $image);
        }

        foreach (self::CATEGORIES as $slug) {
            $this->attach($this->translated(Category::class, $slug), 'image_media_id', 'category-'.$slug);
        }

        foreach (self::BUNDLES as $image => $slug) {
            $this->attach($this->translated(Bundle::class, $slug), 'thumbnail_media_id', $image);
        }

        foreach (self::INSTRUCTORS as $slug) {
            $profile = InstructorProfile::query()->where('slug', $slug)->first();

            $this->attach($profile, 'avatar_media_id', 'instructor-'.$slug);
            $this->attach($profile, 'cover_media_id', 'instructor-cover-'.$slug);
        }

        if (blank(theme_setting('hero_image')) && ($hero = $this->import('hero'))) {
            theme_setting()->set('hero_image', $hero->getKey());
        }
    }

    /**
     * @param  class-string<Model>  $model
     */
    protected function translated(string $model, string $slug): ?Model
    {
        return $model::query()
            ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $slug))
            ->first();
    }

    protected function attach(?Model $record, string $column, string $image): void
    {
        if ($record === null) {
            return;
        }

        $current = $record->getAttribute($column);

        // Keep an existing choice, but still restore our own file if it went missing.
        if (filled($current) && MediaItem::query()->whereKey($current)->value('title') !== $this->title($image)) {
            return;
        }

        if ($item = $this->import($image)) {
            $record->forceFill([$column => $item->getKey()])->save();
        }
    }

    protected function import(string $image): ?MediaItem
    {
        $path = database_path('seeders/demo/images/'.$image.'.jpg');

        if (! is_file($path)) {
            $this->command?->warn('Demo image missing: '.$path);

            return null;
        }

        $item = MediaItem::query()->firstOrCreate(
            ['title' => $this->title($image)],
            ['alt' => str($image)->replace('-', ' ')->ucfirst()->toString()]
        );

        $media = $item->getFirstMedia();

        // The database may have been copied to a machine without the uploads.
        if ($media === null || ! Storage::disk($media->disk)->exists($media->getPathRelativeToRoot())) {
            $item->addMedia($path)->preservingOriginal()->toMediaCollection('default');
        }

        return $item;
    }

    protected function title(string $image): string
    {
        return 'Demo: '.$image;
    }
}
