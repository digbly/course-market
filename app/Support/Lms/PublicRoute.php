<?php

namespace App\Support\Lms;

use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Resolves LMS front-end route names while tolerating routes owned by sibling
 * domains that may not be registered yet. Falls back to the public URL helper.
 */
class PublicRoute
{
    public static function has(string $name): bool
    {
        try {
            return Route::has('frontend.'.$name) || Route::has('frontend.locale.'.$name);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public static function url(string $name, array $params = [], ?string $fallback = null): string
    {
        if (self::has($name)) {
            try {
                if (function_exists('lms_route')) {
                    return lms_route($name, $params);
                }

                $default = (string) setting('language', config('translatable.fallback_locale', 'en'));
                $prefixed = setting('multiple_language') === 'prefix' && app()->getLocale() !== $default;

                if ($prefixed) {
                    return route('frontend.locale.'.$name, ['locale' => app()->getLocale()] + $params);
                }

                return route('frontend.'.$name, $params);
            } catch (Throwable) {
                // Fall through to the path based fallback.
            }
        }

        if ($fallback !== null) {
            return home_url($fallback);
        }

        return home_url(str_replace('.', '/', $name));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public static function optionalUrl(string $name, array $params = [], ?string $fallback = null): ?string
    {
        return self::has($name) ? self::url($name, $params, $fallback) : null;
    }
}
