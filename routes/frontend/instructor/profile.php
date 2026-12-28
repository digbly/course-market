<?php

use App\Http\Controllers\Lms\Instructor\ApplyController;
use App\Http\Controllers\Lms\Instructor\DashboardController;
use App\Http\Controllers\Lms\Instructor\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web'])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function (): void {
        Route::get('apply', [ApplyController::class, 'index'])->name('apply');
        Route::post('apply', [ApplyController::class, 'store'])->name('apply.store');
    });

Route::middleware(['auth:web', 'instructor'])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    });
