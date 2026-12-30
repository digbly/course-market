<?php

namespace App\Support;

use Digbly\Core\Models\Language;
use Illuminate\Support\Facades\Route;

/**
 * Locale-aware URL helpers for the public site.
 *
 * The template runs with `multiple_language = prefix`: the default language is
 * served unprefixed while every other configured language lives under its
 * `{locale}` segment.
 */
class LocaleUrl
{
    public static function defaultLocale(): string
    {
        return (string) setting('language', config('translatable.fallback_locale', 'en'));
    }

    public static function isPrefixMode(): bool
    {
        return setting('multiple_language') === 'prefix';
    }

    /**
     * The locale that applies to the current request, falling back to the first
     * path segment when the SetLocale middleware has not run yet.
     */
    public static function activeLocale(): string
    {
        if (self::isPrefixMode()) {
            $segment = request()->segment(1);

            if (is_string($segment) && $segment !== '' && Language::existsCode($segment)) {
                return $segment;
            }
        }

        return (string) app()->getLocale();
    }

    /**
     * Prefix a root-relative path with the active locale when needed.
     */
    public static function localizePath(?string $url): ?string
    {
        if (! is_string($url) || $url === '' || ! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return $url;
        }

        if (! self::isPrefixMode()) {
            return $url;
        }

        $locale = self::activeLocale();

        if ($locale === self::defaultLocale()) {
            return $url;
        }

        $prefix = '/'.$locale;

        if ($url === $prefix || str_starts_with($url, $prefix.'/') || str_starts_with($url, $prefix.'?') || str_starts_with($url, $prefix.'#')) {
            return $url;
        }

        return $prefix.$url;
    }

    /**
     * Whether a URL points to the current site (root-relative, anchor or same host).
     */
    public static function isInternal(?string $url): bool
    {
        if (! is_string($url) || $url === '') {
            return false;
        }

        if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== '' && strcasecmp($host, request()->getHost()) === 0;
    }

    /**
     * Named authentication route for the active locale, preferring the
     * locale-prefixed route registered by the template when available.
     *
     * @param  array<string, mixed>  $params
     */
    public static function auth(string $name, array $params = [], string $fallback = '#'): string
    {
        if (self::isPrefixMode()) {
            $locale = self::activeLocale();
            $prefixedName = 'frontend.locale.'.$name;

            if ($locale !== self::defaultLocale() && Route::has($prefixedName)) {
                return route($prefixedName, ['locale' => $locale] + $params);
            }
        }

        if (Route::has($name)) {
            return route($name, $params);
        }

        if (Route::has('frontend.'.$name)) {
            return route('frontend.'.$name, $params);
        }

        return $fallback;
    }

    /**
     * Build the equivalent URL for another language, preserving the current
     * path and query string.
     */
    public static function switchUrl(string $locale, ?string $path = null, ?string $query = null): string
    {
        if ($path === null) {
            $path = trim((string) request()->path(), '/');
        } else {
            $path = trim($path, '/');
        }

        $segments = $path === '' ? [] : explode('/', $path);

        if ($segments !== [] && in_array($segments[0], Language::codes(), true)) {
            array_shift($segments);
        }

        if ($locale !== self::defaultLocale()) {
            array_unshift($segments, $locale);
        }

        $url = $segments === [] ? url('/') : url('/'.implode('/', $segments));

        if ($query === null) {
            $query = request()->getQueryString();
        }

        if (is_string($query) && $query !== '') {
            $url .= '?'.$query;
        }

        return $url;
    }
}
