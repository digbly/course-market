<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\MediaController;

$can = fn (Permission $permission): string => RequireAdminPermission::class.':'.$permission->value;

Route::prefix('media')->name('media.')->group(function () use ($can): void {
    Route::get('/', [MediaController::class, 'index'])
        ->middleware($can(Permission::MediaView))
        ->name('index');

    Route::delete('{media}', [MediaController::class, 'destroy'])
        ->middleware($can(Permission::MediaDelete))
        ->name('destroy');
});
