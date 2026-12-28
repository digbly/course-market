<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\DashboardController;

Route::get('/', [DashboardController::class, 'index'])
    ->middleware(RequireAdminPermission::class.':'.Permission::DashboardView->value)
    ->name('dashboard');
