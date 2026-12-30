<?php

use App\Http\Controllers\Auth\LoginController;
use Digbly\Core\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

// Override the core login endpoint so each role lands in its own area
// (student / instructor / admin) instead of always opening the admin panel.
Route::post('/login', [LoginController::class, 'store'])
    ->middleware(['guest:web', 'throttle:login'])
    ->name('login.attempt');

/*
|--------------------------------------------------------------------------
| Public Front-end Routes
|--------------------------------------------------------------------------
|
| Every file under routes/frontend is loaded inside $frontendRoutes so it is
| registered both under the locale prefix and without it. public.php is loaded
| last because it ends with the catch-all page route.
|
*/

$frontendRoutes = function (): void {
    foreach (['media', 'growth', 'newsletter', 'commerce'] as $file) {
        if (is_file(__DIR__.'/frontend/'.$file.'.php')) {
            require __DIR__.'/frontend/'.$file.'.php';
        }
    }

    foreach (['student', 'instructor'] as $folder) {
        foreach (glob(__DIR__.'/frontend/'.$folder.'/*.php') ?: [] as $file) {
            require $file;
        }
    }

    require __DIR__.'/frontend/public.php';
};

// Locale-prefixed routes are registered first so a two-letter page slug can
// never shadow a language segment.
Route::prefix('{locale}')
    ->where(['locale' => '[A-Za-z]{2,3}([_-][A-Za-z]{2,4})?'])
    ->middleware(SetLocale::class)
    ->name('frontend.locale.')
    ->group(function () use ($frontendRoutes): void {
        require __DIR__.'/frontend/auth.php';
        $frontendRoutes();
    });

Route::middleware(SetLocale::class)
    ->name('frontend.')
    ->group($frontendRoutes);
