<?php

namespace Modules\Lms\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'Lms';

    public function map(): void
    {
        $this->mapWebRoutes();

        if (is_file(module_path($this->name, 'routes/webhooks.php'))) {
            Route::group([], module_path($this->name, 'routes/webhooks.php'));
        }
    }

    protected function mapWebRoutes(): void
    {
        Route::middleware('web')->group(module_path($this->name, '/routes/web.php'));
    }
}
