<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\CommissionController;
use Modules\Lms\Http\Controllers\Admin\PaymentController;
use Modules\Lms\Http\Controllers\Admin\PaymentMethodController;
use Modules\Lms\Http\Controllers\Admin\PayoutController;
use Modules\Lms\Http\Controllers\Admin\RefundController;
use Modules\Lms\Http\Controllers\Admin\WalletController;

Route::prefix('payments')->name('payments.')->group(function () {
    Route::get('/', [PaymentController::class, 'index'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PaymentsView->value)
        ->name('index');
});

Route::prefix('payment-methods')->name('payment-methods.')->group(function () {
    Route::get('/', [PaymentMethodController::class, 'index'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PaymentMethodsView->value)
        ->name('index');
    Route::get('create', [PaymentMethodController::class, 'create'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PaymentMethodsCreate->value)
        ->name('create');
    Route::post('/', [PaymentMethodController::class, 'store'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PaymentMethodsCreate->value)
        ->name('store');
    Route::get('{method}/edit', [PaymentMethodController::class, 'edit'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PaymentMethodsView->value)
        ->name('edit');
    Route::put('{method}', [PaymentMethodController::class, 'update'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PaymentMethodsUpdate->value)
        ->name('update');
    Route::delete('{method}', [PaymentMethodController::class, 'destroy'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PaymentMethodsDelete->value)
        ->name('destroy');
});

Route::prefix('refunds')->name('refunds.')->group(function () {
    Route::get('/', [RefundController::class, 'index'])
        ->middleware(RequireAdminPermission::class.':'.Permission::RefundsView->value)
        ->name('index');
    Route::get('{refund}', [RefundController::class, 'show'])
        ->middleware(RequireAdminPermission::class.':'.Permission::RefundsView->value)
        ->name('show');
    Route::put('{refund}', [RefundController::class, 'update'])
        ->middleware(RequireAdminPermission::class.':'.Permission::RefundsUpdate->value)
        ->name('update');
});

Route::prefix('commissions')->name('commissions.')->group(function () {
    Route::get('/', [CommissionController::class, 'index'])
        ->middleware(RequireAdminPermission::class.':'.Permission::CommissionsView->value)
        ->name('index');
    Route::put('/', [CommissionController::class, 'update'])
        ->middleware(RequireAdminPermission::class.':'.Permission::CommissionsUpdate->value)
        ->name('update');
});

Route::prefix('wallets')->name('wallets.')->group(function () {
    Route::get('/', [WalletController::class, 'index'])
        ->middleware(RequireAdminPermission::class.':'.Permission::WalletsView->value)
        ->name('index');
    Route::get('{wallet}', [WalletController::class, 'show'])
        ->middleware(RequireAdminPermission::class.':'.Permission::WalletsView->value)
        ->name('show');
});

Route::prefix('payouts')->name('payouts.')->group(function () {
    Route::get('/', [PayoutController::class, 'index'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PayoutsView->value)
        ->name('index');
    Route::get('{payout}', [PayoutController::class, 'show'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PayoutsView->value)
        ->name('show');
    Route::put('{payout}', [PayoutController::class, 'update'])
        ->middleware(RequireAdminPermission::class.':'.Permission::PayoutsUpdate->value)
        ->name('update');
});
