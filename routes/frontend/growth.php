<?php

use App\Http\Controllers\Lms\Growth\AffiliateRedirectController;
use App\Http\Controllers\Lms\Growth\PromotionController;
use Illuminate\Support\Facades\Route;

// Growth-owned frontend routes (promotion landing, affiliate redirect).
Route::get('/promotions/{slug}', [PromotionController::class, 'show'])->name('promotions.show');
Route::get('/r/{code}', AffiliateRedirectController::class)->name('affiliate.redirect');
