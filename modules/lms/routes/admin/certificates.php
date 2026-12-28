<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\CertificateController;
use Modules\Lms\Http\Controllers\Admin\CertificateTemplateController;

$can = fn (Permission $permission): string => RequireAdminPermission::class.':'.$permission->value;

Route::prefix('certificates')->name('certificates.')->group(function () use ($can) {
    Route::get('/', [CertificateController::class, 'index'])
        ->middleware($can(Permission::CertificatesView))
        ->name('index');
    Route::delete('{certificate}', [CertificateController::class, 'destroy'])
        ->middleware($can(Permission::CertificatesDelete))
        ->name('destroy');

    Route::prefix('templates')->name('templates.')->group(function () use ($can) {
        Route::get('/', [CertificateTemplateController::class, 'index'])
            ->middleware($can(Permission::CertificatesView))
            ->name('index');
        Route::get('create', [CertificateTemplateController::class, 'create'])
            ->middleware($can(Permission::CertificatesCreate))
            ->name('create');
        Route::post('/', [CertificateTemplateController::class, 'store'])
            ->middleware($can(Permission::CertificatesCreate))
            ->name('store');
        Route::get('{template}/edit', [CertificateTemplateController::class, 'edit'])
            ->middleware($can(Permission::CertificatesUpdate))
            ->name('edit');
        Route::put('{template}', [CertificateTemplateController::class, 'update'])
            ->middleware($can(Permission::CertificatesUpdate))
            ->name('update');
        Route::delete('{template}', [CertificateTemplateController::class, 'destroy'])
            ->middleware($can(Permission::CertificatesDelete))
            ->name('destroy');
    });
});
