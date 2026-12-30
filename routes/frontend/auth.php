<?php

use App\Http\Controllers\Auth\LoginController as TemplateLoginController;
use Digbly\Core\Auth\Http\Controllers\Web\EmailVerificationController;
use Digbly\Core\Auth\Http\Controllers\Web\ForgotPasswordController;
use Digbly\Core\Auth\Http\Controllers\Web\LoginController;
use Digbly\Core\Auth\Http\Controllers\Web\RegisterController;
use Digbly\Core\Auth\Http\Controllers\Web\ResetPasswordController;
use Digbly\Core\Auth\Http\Controllers\Web\SocialLoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Locale-prefixed authentication routes
|--------------------------------------------------------------------------
|
| Loaded inside the `{locale}` route group (with SetLocale middleware) before
| the public catch-all route, so `/vi/login`, `/vi/register` and the related
| auth screens render in Vietnamese and keep the prefix through the flow.
|
*/

Route::middleware('guest:web')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [TemplateLoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.attempt');

    Route::get('register', [RegisterController::class, 'show'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])
        ->middleware('throttle:auth')
        ->name('register.store');

    Route::get('forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:auth')
        ->name('password.email');

    Route::get('reset-password/{token}', [ResetPasswordController::class, 'show'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])
        ->middleware('throttle:auth')
        ->name('password.update');

    Route::get('auth/social/{driver}/redirect', [SocialLoginController::class, 'redirect'])
        ->name('social.redirect');
    Route::get('auth/social/{driver}/callback', [SocialLoginController::class, 'callback'])
        ->name('social.callback');
});

Route::post('logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('auth:web')->group(function () {
    Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify.web');
