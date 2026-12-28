<?php

use App\Http\Controllers\Lms\Student\OrderController;
use App\Http\Controllers\Lms\Student\PaymentController;
use App\Http\Controllers\Lms\Student\RefundController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web'])->prefix('student')->name('student.')->group(function () {
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('refunds', [RefundController::class, 'index'])->name('refunds.index');
    Route::post('refunds', [RefundController::class, 'store'])->name('refunds.store');
});
