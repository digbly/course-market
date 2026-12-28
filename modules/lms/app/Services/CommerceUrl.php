<?php

namespace Modules\Lms\Services;

use Throwable;

/**
 * Resolves frontend route URLs without failing when a sibling route file has
 * not been registered yet.
 */
class CommerceUrl
{
    /**
     * @param  mixed  $parameters
     */
    public static function route(string $name, $parameters = []): ?string
    {
        try {
            return lms_route($name, $parameters);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  mixed  $parameters
     */
    public static function routeOr(string $name, $parameters, string $fallback = '#'): string
    {
        return self::route($name, $parameters) ?? $fallback;
    }
}
