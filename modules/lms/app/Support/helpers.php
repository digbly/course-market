<?php

use Digbly\Core\Models\MediaItem;
use Modules\Lms\Support\Money;

if (! function_exists('lms_money')) {
    /**
     * Format an integer minor-unit amount in the given currency (base currency
     * when none is passed).
     */
    function lms_money(int|float|null $amount, ?string $currency = null): string
    {
        return Money::format((int) ($amount ?? 0), $currency);
    }
}

if (! function_exists('lms_media_url')) {
    /**
     * Resolve a core media-library id to a public URL.
     */
    function lms_media_url(mixed $mediaId, ?string $fallback = null): ?string
    {
        if (! is_string($mediaId) || $mediaId === '') {
            return $fallback;
        }

        if (str_starts_with($mediaId, '/') || str_starts_with($mediaId, 'http')) {
            return $mediaId;
        }

        try {
            return MediaItem::query()->find($mediaId)?->getFirstMedia()?->getUrl() ?: $fallback;
        } catch (Throwable) {
            return $fallback;
        }
    }
}

if (! function_exists('lms_route')) {
    /**
     * Generate a named frontend route, keeping the locale segment in prefix
     * mode. The name is given without the leading "frontend." (for example
     * "student.dashboard").
     *
     * @param  mixed  $parameters
     */
    function lms_route(string $name, $parameters = [], bool $absolute = true): string
    {
        $default = (string) setting('language', config('translatable.fallback_locale', 'en'));

        if (setting('multiple_language') === 'prefix' && app()->getLocale() !== $default) {
            $params = is_array($parameters) ? $parameters : ($parameters === null ? [] : [$parameters]);
            $params = ['locale' => app()->getLocale()] + $params;

            return route('frontend.locale.'.$name, $params, $absolute);
        }

        return route('frontend.'.$name, $parameters, $absolute);
    }
}

if (! function_exists('lms_duration')) {
    /**
     * Human readable duration from minutes (e.g. 95 -> "1h 35m").
     */
    function lms_duration(int $minutes): string
    {
        if ($minutes <= 0) {
            return __('lms.common.duration_none');
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours <= 0) {
            return __('lms.common.duration_minutes', ['count' => $rest]);
        }

        if ($rest === 0) {
            return __('lms.common.duration_hours', ['count' => $hours]);
        }

        return __('lms.common.duration_hours_minutes', ['hours' => $hours, 'minutes' => $rest]);
    }
}
