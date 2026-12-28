<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\CategoryController;

$can = fn (Permission $permission): string => RequireAdminPermission::class.':'.$permission->value;

Route::prefix('categories')->name('categories.')->group(function () use ($can): void {
    Route::get('/', [CategoryController::class, 'index'])
        ->middleware($can(Permission::CategoriesView))
        ->name('index');

    Route::get('create', [CategoryController::class, 'create'])
        ->middleware($can(Permission::CategoriesCreate))
        ->name('create');

    Route::post('/', [CategoryController::class, 'store'])
        ->middleware($can(Permission::CategoriesCreate))
        ->name('store');

    Route::get('{category}/edit', [CategoryController::class, 'edit'])
        ->middleware($can(Permission::CategoriesUpdate))
        ->name('edit');

    Route::put('{category}', [CategoryController::class, 'update'])
        ->middleware($can(Permission::CategoriesUpdate))
        ->name('update');

    Route::delete('{category}', [CategoryController::class, 'destroy'])
        ->middleware($can(Permission::CategoriesDelete))
        ->name('destroy');

    Route::post('tags', [CategoryController::class, 'tagsStore'])
        ->middleware($can(Permission::CategoriesCreate))
        ->name('tags.store');

    Route::put('tags/{tag}', [CategoryController::class, 'tagsUpdate'])
        ->middleware($can(Permission::CategoriesUpdate))
        ->name('tags.update');

    Route::delete('tags/{tag}', [CategoryController::class, 'tagsDestroy'])
        ->middleware($can(Permission::CategoriesDelete))
        ->name('tags.destroy');
});
