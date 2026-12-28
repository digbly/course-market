<?php

use App\Http\Controllers\Lms\Instructor\CouponController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web', 'instructor'])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function (): void {
        Route::prefix('coupons')->name('coupons.')->group(function (): void {
            Route::get('/', [CouponController::class, 'index'])->name('index');
            Route::get('create', [CouponController::class, 'create'])->name('create');
            Route::post('/', [CouponController::class, 'store'])->name('store');
            Route::get('{coupon}/edit', [CouponController::class, 'edit'])->name('edit');
            Route::put('{coupon}', [CouponController::class, 'update'])->name('update');
            Route::delete('{coupon}', [CouponController::class, 'destroy'])->name('destroy');
        });
    });
