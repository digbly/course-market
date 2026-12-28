<?php

use App\Http\Controllers\Lms\Commerce\CartController;
use App\Http\Controllers\Lms\Commerce\CheckoutController;
use Illuminate\Support\Facades\Route;

// Commerce-owned frontend routes (cart, checkout, payment result).
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'storeItem'])->name('cart.items.store');
Route::delete('/cart/items/{item}', [CartController::class, 'destroyItem'])->name('cart.items.destroy');
Route::post('/cart/coupon', [CartController::class, 'storeCoupon'])->name('cart.coupon.store');
Route::delete('/cart/coupon', [CartController::class, 'destroyCoupon'])->name('cart.coupon.destroy');
Route::post('/cart/currency', [CartController::class, 'currency'])->name('cart.currency');

Route::middleware(['auth:web'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/result/{order:number}', [CheckoutController::class, 'result'])->name('checkout.result');
    Route::get('/checkout/cancel/{order:number}', [CheckoutController::class, 'cancel'])->name('checkout.cancel');
    Route::post('/checkout/pay/{order:number}', [CheckoutController::class, 'pay'])->name('checkout.pay');
});
