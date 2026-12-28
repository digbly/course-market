<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\RoleController;

$canView = RequireAdminPermission::class.':'.Permission::RolesView->value;
$canUpdate = RequireAdminPermission::class.':'.Permission::RolesUpdate->value;

Route::prefix('roles')->name('roles.')->group(function () use ($canView, $canUpdate) {
    Route::get('/', [RoleController::class, 'index'])
        ->middleware($canView)
        ->name('index');

    Route::get('create', [RoleController::class, 'create'])
        ->middleware($canUpdate)
        ->name('create');

    Route::post('/', [RoleController::class, 'store'])
        ->middleware($canUpdate)
        ->name('store');

    Route::get('{role}/edit', [RoleController::class, 'edit'])
        ->middleware($canUpdate)
        ->name('edit');

    Route::put('{role}', [RoleController::class, 'update'])
        ->middleware($canUpdate)
        ->name('update');

    Route::delete('{role}', [RoleController::class, 'destroy'])
        ->middleware($canUpdate)
        ->name('destroy');
});
