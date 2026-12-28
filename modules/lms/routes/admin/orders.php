<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\OrderController;

Route::prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])
        ->middleware(RequireAdminPermission::class.':'.Permission::OrdersView->value)
        ->name('index');

    Route::get('{order}', [OrderController::class, 'show'])
        ->middleware(RequireAdminPermission::class.':'.Permission::OrdersView->value)
        ->name('show');

    Route::put('{order}', [OrderController::class, 'update'])
        ->middleware(RequireAdminPermission::class.':'.Permission::OrdersUpdate->value)
        ->name('update');
});
