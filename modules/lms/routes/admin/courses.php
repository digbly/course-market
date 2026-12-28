<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\CourseController;

$can = fn (Permission $permission): string => RequireAdminPermission::class.':'.$permission->value;

Route::prefix('courses')->name('courses.')->group(function () use ($can): void {
    Route::get('/', [CourseController::class, 'index'])
        ->middleware($can(Permission::CoursesView))
        ->name('index');

    Route::get('{course}', [CourseController::class, 'show'])
        ->middleware($can(Permission::CoursesView))
        ->name('show');

    Route::put('{course}', [CourseController::class, 'update'])
        ->middleware($can(Permission::CoursesUpdate))
        ->name('update');

    Route::delete('{course}', [CourseController::class, 'destroy'])
        ->middleware($can(Permission::CoursesDelete))
        ->name('destroy');
});
