<?php

namespace Modules\Lms\Services\Engagement\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Throwable;

trait ResolvesFrontendUrls
{
    /**
     * Build a frontend URL only when the route is registered. Module tests do
     * not boot the public route files, so callers receive null instead of an
     * exception when the target route is unavailable.
     *
     * @param  array<string, mixed>  $params
     */
    protected function frontendUrl(string $name, array $params = []): ?string
    {
        try {
            if (Route::has('frontend.'.$name) || Route::has('frontend.locale.'.$name)) {
                return lms_route($name, $params);
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function redirectToFrontend(
        string $name,
        array $params = [],
        ?string $message = null,
        string $flashKey = 'success'
    ): RedirectResponse {
        $url = $this->frontendUrl($name, $params);
        $response = $url !== null ? redirect()->to($url) : back();

        return $message !== null ? $response->with($flashKey, $message) : $response;
    }
}
