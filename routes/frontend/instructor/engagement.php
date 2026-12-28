<?php

use App\Http\Controllers\Lms\Instructor\AiAssistantController;
use App\Http\Controllers\Lms\Instructor\DiscussionController;
use App\Http\Controllers\Lms\Instructor\QaController;
use App\Http\Controllers\Lms\Instructor\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| LMS Instructor Engagement Routes
|--------------------------------------------------------------------------
|
| Q&A, discussion replies, review replies/reports and the demo AI course
| assistant. Registered under /instructor and the instructor.* name prefix.
|
*/

Route::middleware(['auth:web', 'instructor'])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function () {
        Route::get('qa', [QaController::class, 'index'])->name('qa.index');
        Route::post('qa/{question}/answer', [QaController::class, 'answer'])->name('qa.answer');

        Route::get('discussions', [DiscussionController::class, 'index'])->name('discussions.index');
        Route::post('discussions/{discussion}/reply', [DiscussionController::class, 'reply'])->name('discussions.reply');

        Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::post('reviews/{review}/reply', [ReviewController::class, 'reply'])->name('reviews.reply');
        Route::post('reviews/{review}/report', [ReviewController::class, 'report'])->name('reviews.report');

        Route::get('ai-assistant', [AiAssistantController::class, 'index'])->name('ai-assistant.index');
        Route::post('ai-assistant/generate', [AiAssistantController::class, 'generate'])->name('ai-assistant.generate');
    });
