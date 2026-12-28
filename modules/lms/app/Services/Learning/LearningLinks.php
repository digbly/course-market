<?php

namespace Modules\Lms\Services\Learning;

use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Resolves optional links to routes owned by other frontend domains without
 * breaking when those route files are not installed yet.
 */
class LearningLinks
{
    /**
     * @param  mixed  $parameters
     */
    public static function route(string $name, $parameters = []): ?string
    {
        $name = ltrim($name, '.');
        $name = str_starts_with($name, 'frontend.') ? $name : 'frontend.'.$name;

        try {
            if (! Route::has($name) && ! Route::has('frontend.locale.'.ltrim($name, 'frontend.'))) {
                return null;
            }

            return lms_route(ltrim($name, 'frontend.'), $parameters);
        } catch (Throwable) {
            return null;
        }
    }

    public static function exists(string $name): bool
    {
        $name = ltrim($name, '.');
        $name = str_starts_with($name, 'frontend.') ? $name : 'frontend.'.$name;

        try {
            return Route::has($name) || Route::has('frontend.locale.'.ltrim($name, 'frontend.'));
        } catch (Throwable) {
            return false;
        }
    }
}
