<?php

use App\Support\LocaleUrl;
use Digbly\Core\Http\Middleware\ShareAdminViewData;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Modules\Lms\Http\Middleware\EnsureInstructor;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'instructor' => EnsureInstructor::class,
        ]);

        $middleware->web(append: [
            AuthenticateSession::class,
            ShareAdminViewData::class,
        ]);

        $middleware->redirectGuestsTo(
            fn (Request $request): string => LocaleUrl::auth('login')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
