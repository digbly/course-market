<?php

use App\Http\Controllers\Lms\Engagement\NewsletterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| LMS Newsletter Subscription Route
|--------------------------------------------------------------------------
|
| Public newsletter signup used by the footer/newsletter forms. Loaded inside
| the locale-prefixed frontend route group; named newsletter.subscribe.
|
*/

Route::post('newsletter', [NewsletterController::class, 'subscribe'])
    ->middleware('throttle:10,1')
    ->name('newsletter.subscribe');
