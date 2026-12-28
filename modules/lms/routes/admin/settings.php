<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\AuditLogController;
use Modules\Lms\Http\Controllers\Admin\SettingsController;

$canSettings = RequireAdminPermission::class.':'.Permission::SettingsUpdate->value;
$canAuditLogs = RequireAdminPermission::class.':'.Permission::AuditLogsView->value;

Route::get('settings', [SettingsController::class, 'edit'])
    ->middleware($canSettings)
    ->name('settings.edit');

Route::put('settings', [SettingsController::class, 'update'])
    ->middleware($canSettings)
    ->name('settings.update');

Route::post('settings/currencies', [SettingsController::class, 'storeCurrency'])
    ->middleware($canSettings)
    ->name('currencies.store');

Route::put('settings/currencies/{code}', [SettingsController::class, 'updateCurrency'])
    ->middleware($canSettings)
    ->name('currencies.update');

Route::delete('settings/currencies/{code}', [SettingsController::class, 'destroyCurrency'])
    ->middleware($canSettings)
    ->name('currencies.destroy');

Route::get('audit-logs', [AuditLogController::class, 'index'])
    ->middleware($canAuditLogs)
    ->name('audit-logs.index');
