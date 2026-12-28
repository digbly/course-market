<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\InstructorController;

$can = fn (Permission $permission): string => RequireAdminPermission::class.':'.$permission->value;

Route::prefix('instructors')->name('instructors.')->group(function () use ($can): void {
    Route::get('/', [InstructorController::class, 'index'])
        ->middleware($can(Permission::InstructorsView))
        ->name('index');

    Route::get('{instructor}', [InstructorController::class, 'show'])
        ->middleware($can(Permission::InstructorsView))
        ->name('show');

    Route::put('{instructor}', [InstructorController::class, 'update'])
        ->middleware($can(Permission::InstructorsUpdate))
        ->name('update');
});
