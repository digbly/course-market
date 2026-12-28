<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Tag;

/**
 * Idempotent demo catalog data: a small set of top-level categories with
 * English/Vietnamese translations and popular course tags.
 */
class LmsCatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'position' => 1,
                'en' => ['name' => 'Development', 'slug' => 'development', 'description' => 'Programming and software engineering courses.'],
                'vi' => ['name' => 'Lập trình', 'slug' => 'lap-trinh', 'description' => 'Các khóa học lập trình và kỹ thuật phần mềm.'],
            ],
            [
                'position' => 2,
                'en' => ['name' => 'Design', 'slug' => 'design', 'description' => 'UI, UX and graphic design courses.'],
                'vi' => ['name' => 'Thiết kế', 'slug' => 'thiet-ke', 'description' => 'Các khóa học thiết kế UI, UX và đồ họa.'],
            ],
            [
                'position' => 3,
                'en' => ['name' => 'Business', 'slug' => 'business', 'description' => 'Marketing, management and entrepreneurship.'],
                'vi' => ['name' => 'Kinh doanh', 'slug' => 'kinh-doanh', 'description' => 'Marketing, quản trị và khởi nghiệp.'],
            ],
        ];

        foreach ($categories as $entry) {
            $category = Category::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $entry['en']['slug']))
                ->first();

            if ($category === null) {
                $category = Category::query()->create([
                    'position' => $entry['position'],
                    'is_active' => true,
                ]);
            }

            foreach (['en', 'vi'] as $locale) {
                $category->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'locale' => $locale,
                        'name' => $entry[$locale]['name'],
                        'slug' => $entry[$locale]['slug'],
                        'description' => $entry[$locale]['description'],
                    ]
                );
            }
        }

        foreach (['Laravel', 'PHP', 'JavaScript', 'Design', 'Marketing', 'Productivity'] as $name) {
            $slug = Str::slug($name);

            if (! Tag::query()->where('slug', $slug)->exists()) {
                Tag::query()->create(['name' => $name, 'slug' => $slug]);
            }
        }
    }
}
