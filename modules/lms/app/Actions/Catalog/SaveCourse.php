<?php

namespace Modules\Lms\Actions\Catalog;

use Digbly\Core\Auth\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseTranslation;
use Modules\Lms\Models\Tag;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;

/**
 * Creates or updates an instructor-owned course, its translations, tags,
 * pricing and core media images.
 */
class SaveCourse
{
    public function __construct(protected HandleMediaUpload $media) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(
        Course $course,
        array $data,
        User $instructor,
        ?UploadedFile $thumbnail = null,
        ?UploadedFile $cover = null
    ): Course {
        return DB::transaction(function () use ($course, $data, $instructor, $thumbnail, $cover): Course {
            $isNew = ! $course->exists;
            $baseCurrency = Currency::base();

            if ($isNew) {
                $course->instructor_id = $instructor->getKey();
                $course->status = Course::STATUS_DRAFT;
                $course->is_featured = false;
            }

            $attributes = [
                'category_id' => filled($data['category_id'] ?? null) ? (string) $data['category_id'] : null,
                'level' => in_array($data['level'] ?? null, ['beginner', 'intermediate', 'advanced', 'all'], true)
                    ? (string) $data['level']
                    : Course::LEVEL_ALL,
                'language' => filled($data['language'] ?? null) ? Str::lower(trim((string) $data['language'])) : 'en',
                'intro_video_url' => filled($data['intro_video_url'] ?? null) ? trim((string) $data['intro_video_url']) : null,
                'price' => $this->parseAmount($data['price'] ?? '0', $baseCurrency),
                'compare_at_price' => $this->parseNullableAmount($data['compare_at_price'] ?? null, $baseCurrency),
                'sale_price' => $this->parseNullableAmount($data['sale_price'] ?? null, $baseCurrency),
                'sale_starts_at' => filled($data['sale_starts_at'] ?? null) ? Carbon::parse((string) $data['sale_starts_at']) : null,
                'sale_ends_at' => filled($data['sale_ends_at'] ?? null) ? Carbon::parse((string) $data['sale_ends_at']) : null,
                'duration_minutes' => max(0, (int) ($data['duration_minutes'] ?? 0)),
                'requirements' => filled($data['requirements'] ?? null) ? (string) $data['requirements'] : null,
                'audience' => filled($data['audience'] ?? null) ? (string) $data['audience'] : null,
                'objectives' => $this->parseObjectives($data['objectives'] ?? null),
                'completion_conditions' => $this->parseCompletionConditions($data['completion_conditions'] ?? [], $course),
                'access_duration_days' => filled($data['access_duration_days'] ?? null) ? max(1, (int) $data['access_duration_days']) : null,
            ];

            if ($thumbnail !== null) {
                $item = $this->media->storeCore($thumbnail, 'Thumbnail: '.$this->translationName($data, 'Course'), (string) $instructor->getKey());
                $attributes['thumbnail_media_id'] = $item->getKey();
            } elseif (array_key_exists('thumbnail_media_id', $data)) {
                $attributes['thumbnail_media_id'] = filled($data['thumbnail_media_id']) ? (string) $data['thumbnail_media_id'] : null;
            }

            if ($cover !== null) {
                $item = $this->media->storeCore($cover, 'Cover: '.$this->translationName($data, 'Course'), (string) $instructor->getKey());
                $attributes['cover_media_id'] = $item->getKey();
            } elseif (array_key_exists('cover_media_id', $data)) {
                $attributes['cover_media_id'] = filled($data['cover_media_id']) ? (string) $data['cover_media_id'] : null;
            }

            $course->fill($attributes);
            $course->save();

            $this->syncTranslations($course, (array) ($data['translations'] ?? []));
            $this->syncTags($course, $data['tags'] ?? null);

            return $course->refresh()->load(['translations', 'tags']);
        });
    }

    protected function parseAmount(mixed $value, string $currency): int
    {
        $value = trim((string) ($value ?? '0'));

        if ($value === '') {
            return 0;
        }

        try {
            return max(0, Money::toMinor($value, $currency));
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function parseNullableAmount(mixed $value, string $currency): ?int
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return null;
        }

        try {
            return max(0, Money::toMinor($value, $currency));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return list<string>|null
     */
    protected function parseObjectives(mixed $objectives): ?array
    {
        if (is_array($objectives)) {
            $lines = $objectives;
        } else {
            $lines = preg_split('/\r\n|\r|\n/', (string) ($objectives ?? '')) ?: [];
        }

        $clean = [];

        foreach ($lines as $line) {
            $line = trim((string) $line);

            if ($line !== '') {
                $clean[] = $line;
            }
        }

        return $clean !== [] ? array_values($clean) : null;
    }

    /**
     * @return array<string, bool>
     */
    protected function parseCompletionConditions(mixed $incoming, Course $course): array
    {
        $defaults = [
            'complete_lessons' => true,
            'pass_quizzes' => true,
            'submit_assignments' => true,
        ];

        $incoming = is_array($incoming) ? $incoming : [];

        $conditions = [];

        foreach ($defaults as $key => $default) {
            $conditions[$key] = array_key_exists($key, $incoming)
                ? filter_var($incoming[$key], FILTER_VALIDATE_BOOLEAN)
                : ($course->exists ? (bool) ($course->completionConditions()[$key] ?? $default) : $default);
        }

        return $conditions;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function syncTranslations(Course $course, array $rows): void
    {
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $locale = trim((string) ($row['locale'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));

            if ($locale === '' || $name === '') {
                continue;
            }

            $slug = trim((string) ($row['slug'] ?? ''));

            if ($slug === '') {
                $slug = Str::slug($name) ?: 'course';
            }

            $slug = $this->uniqueSlug($course, $locale, $slug);

            $course->translations()->updateOrCreate(
                ['locale' => $locale],
                [
                    'locale' => $locale,
                    'name' => $name,
                    'slug' => $slug,
                    'short_description' => filled($row['short_description'] ?? null) ? (string) $row['short_description'] : null,
                    'description' => filled($row['description'] ?? null) ? (string) $row['description'] : null,
                    'meta_title' => filled($row['meta_title'] ?? null) ? (string) $row['meta_title'] : null,
                    'meta_description' => filled($row['meta_description'] ?? null) ? (string) $row['meta_description'] : null,
                ]
            );
        }
    }

    protected function uniqueSlug(Course $course, string $locale, string $slug): string
    {
        $base = Str::limit(Str::slug($slug) ?: 'course', 170, '');
        $candidate = $base;
        $counter = 2;

        while (CourseTranslation::query()
            ->where('locale', $locale)
            ->where('slug', $candidate)
            ->when($course->exists, fn ($query) => $query->where('course_id', '!=', $course->getKey()))
            ->exists()) {
            $candidate = $base.'-'.$counter++;
        }

        return $candidate;
    }

    protected function syncTags(Course $course, mixed $tags): void
    {
        if (is_string($tags)) {
            $names = preg_split('/\s*,\s*/', trim($tags)) ?: [];
        } elseif (is_array($tags)) {
            $names = $tags;
        } else {
            $names = [];
        }

        $ids = [];

        foreach ($names as $name) {
            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            $tag = Tag::query()
                ->where('name', $name)
                ->orWhere('slug', Str::slug($name))
                ->first();

            if ($tag === null) {
                $tag = Tag::query()->create(['name' => $name]);
            }

            $ids[] = $tag->getKey();
        }

        $course->tags()->sync(array_values(array_unique($ids)));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function translationName(array $data, string $fallback): string
    {
        foreach ((array) ($data['translations'] ?? []) as $row) {
            if (is_array($row) && filled($row['name'] ?? null)) {
                return (string) $row['name'];
            }
        }

        return $fallback;
    }
}
