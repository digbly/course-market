<?php

use App\Http\Controllers\Lms\Student\AffiliateController;
use App\Http\Controllers\Lms\Student\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web'])
    ->prefix('student')
    ->name('student.')
    ->group(function (): void {
        Route::get('subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
        Route::post('subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
        Route::post('subscription/renew', [SubscriptionController::class, 'renew'])->name('subscription.renew');

        Route::get('affiliate', [AffiliateController::class, 'index'])->name('affiliate.index');
        Route::post('affiliate', [AffiliateController::class, 'store'])->name('affiliate.store');
    });
