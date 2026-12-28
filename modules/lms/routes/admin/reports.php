<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\ReportController;

$canReport = RequireAdminPermission::class.':'.Permission::ReportsView->value;

Route::prefix('reports')->name('reports.')->group(function () use ($canReport) {
    Route::get('/', [ReportController::class, 'index'])
        ->middleware($canReport)
        ->name('index');

    Route::get('export', [ReportController::class, 'export'])
        ->middleware($canReport)
        ->name('export');
});
