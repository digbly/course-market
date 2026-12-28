<?php

namespace Modules\Lms\Actions\Catalog\Concerns;

use Illuminate\Support\Facades\Route;
use Throwable;

trait ResolvesPortalUrls
{
    /**
     * Build a portal URL only when the route is registered. Front-end route
     * files may be loaded by a different domain (or absent in isolated tests).
     *
     * @param  mixed  $parameters
     */
    protected function portalUrl(string $name, $parameters = []): ?string
    {
        try {
            $full = 'frontend.'.$name;

            if (Route::has($full) || Route::has('frontend.locale.'.$name)) {
                return lms_route($name, $parameters);
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    protected function siteName(): string
    {
        return (string) (setting('site_name') ?: config('app.name', 'LMS'));
    }
}
