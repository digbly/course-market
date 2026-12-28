<?php

namespace App\Support;

use Digbly\Core\Models\MediaItem;

/**
 * Resolves theme-setting images (stored as media ids) and bundled theme
 * artwork under public/images/course-market to public URLs.
 */
class ThemeMedia
{
    /** @var array<string, string|null> */
    protected static array $cache = [];

    public static function url(mixed $mediaId, ?string $fallback = null): ?string
    {
        if (! is_string($mediaId) || $mediaId === '') {
            return $fallback;
        }

        if (array_key_exists($mediaId, self::$cache)) {
            return self::$cache[$mediaId] ?? $fallback;
        }

        // A seeder or setting may hold a root-relative path or absolute URL.
        if (str_starts_with($mediaId, '/') || str_starts_with($mediaId, 'http')) {
            self::$cache[$mediaId] = $mediaId;

            return $mediaId;
        }

        try {
            $media = MediaItem::query()->find($mediaId)?->getFirstMedia();
            self::$cache[$mediaId] = $media?->getUrl();
        } catch (\Throwable) {
            self::$cache[$mediaId] = null;
        }

        return self::$cache[$mediaId] ?? $fallback;
    }

    public static function setting(string $key, ?string $fallback = null): ?string
    {
        $value = theme_setting($key);

        if (is_string($value) && $value !== '') {
            $resolved = self::url($value, null);

            if ($resolved !== null) {
                return $resolved;
            }
        }

        return $fallback;
    }

    public static function asset(string $path): string
    {
        $base = (string) config('frontend.media_path', 'images/course-market');

        return asset($base.'/'.ltrim($path, '/'));
    }

    /**
     * Pick a bundled category icon for a category slug.
     */
    public static function categoryIcon(?string $slug): string
    {
        $slug = strtolower((string) $slug);

        $map = [
            'programming' => ['programming', 'code', 'web', 'developer', 'software', 'laravel', 'php', 'javascript', 'python', 'data', 'it'],
            'design' => ['design', 'ux', 'ui', 'graphic', 'figma', 'art', 'illustration', 'creative'],
            'business' => ['business', 'marketing', 'finance', 'management', 'entrepreneur', 'startup', 'sales'],
            'language' => ['language', 'english', 'vietnamese', 'spanish', 'japanese', 'ielts', 'toeic'],
            'photography' => ['photo', 'video', 'film', 'camera', 'editing'],
            'personal' => ['personal', 'health', 'lifestyle', 'mindfulness', 'yoga', 'cooking'],
        ];

        foreach ($map as $icon => $keywords) {
            foreach ($keywords as $keyword) {
                if ($slug !== '' && str_contains($slug, $keyword)) {
                    return 'category-icons/'.$icon.'.svg';
                }
            }
        }

        return 'category-icons/default.svg';
    }

    /**
     * Pick a deterministic bundled course thumbnail placeholder.
     */
    public static function coursePlaceholder(?string $slug): string
    {
        $index = ($slug !== null && $slug !== '')
            ? (crc32($slug) % 4) + 1
            : 1;

        return self::asset('courses/course-placeholder-'.$index.'.svg');
    }
}
