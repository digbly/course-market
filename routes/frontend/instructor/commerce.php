<?php

use App\Http\Controllers\Lms\Instructor\BalanceController;
use App\Http\Controllers\Lms\Instructor\CommissionController;
use App\Http\Controllers\Lms\Instructor\PayoutController;
use App\Http\Controllers\Lms\Instructor\RevenueController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web', 'instructor'])->prefix('instructor')->name('instructor.')->group(function () {
    Route::get('revenue', [RevenueController::class, 'index'])->name('revenue.index');
    Route::get('commissions', [CommissionController::class, 'index'])->name('commissions.index');
    Route::get('balance', [BalanceController::class, 'index'])->name('balance.index');
    Route::get('payouts', [PayoutController::class, 'index'])->name('payouts.index');
    Route::post('payouts', [PayoutController::class, 'store'])->name('payouts.store');
    Route::get('payouts/{payout}', [PayoutController::class, 'show'])->name('payouts.show');
});
