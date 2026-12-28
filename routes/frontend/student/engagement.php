<?php

use App\Http\Controllers\Lms\Student\AiTutorController;
use App\Http\Controllers\Lms\Student\CommunityController;
use App\Http\Controllers\Lms\Student\NotificationController;
use App\Http\Controllers\Lms\Student\ProfileController;
use App\Http\Controllers\Lms\Student\ReviewController;
use App\Http\Controllers\Lms\Student\SecurityController;
use App\Http\Controllers\Lms\Student\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| LMS Student Engagement Routes
|--------------------------------------------------------------------------
|
| Profile, security, notifications, reviews, wishlist, community/Q&A and the
| demo AI tutor. Registered under /student and the student.* name prefix.
|
*/

Route::middleware(['auth:web'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::match(['put', 'post'], 'profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('security', [SecurityController::class, 'index'])->name('security.index');
        Route::match(['put', 'post'], 'security/password', [SecurityController::class, 'updatePassword'])->name('security.password');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markSingle'])->name('notifications.read.single');
        Route::match(['put', 'post'], 'notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences');

        Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::post('reviews', [ReviewController::class, 'store'])->name('reviews.store');
        Route::match(['put', 'post'], 'reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
        Route::delete('reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

        Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('wishlist/{course}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

        Route::get('courses/{course}/qa', [CommunityController::class, 'qaIndex'])->name('qa.index');
        Route::post('courses/{course}/qa', [CommunityController::class, 'qaStore'])->name('qa.store');
        Route::post('qa/{question}/answer', [CommunityController::class, 'qaAnswer'])->name('qa.answer');
        Route::post('qa/{question}/accept/{answer}', [CommunityController::class, 'qaAccept'])->name('qa.accept');

        Route::get('courses/{course}/discussions', [CommunityController::class, 'discussionsIndex'])->name('discussions.index');
        Route::post('courses/{course}/discussions', [CommunityController::class, 'discussionsStore'])->name('discussions.store');
        Route::get('discussions/{discussion}', [CommunityController::class, 'discussionsShow'])->name('discussions.show');
        Route::post('discussions/{discussion}/reply', [CommunityController::class, 'discussionsReply'])->name('discussions.reply');

        Route::post('community/reactions/toggle', [CommunityController::class, 'reactionToggle'])->name('community.reaction.toggle');
        Route::post('community/reports', [CommunityController::class, 'report'])->name('community.report');
        Route::post('community/follows/toggle', [CommunityController::class, 'followToggle'])->name('community.follow.toggle');

        Route::get('ai-tutor', [AiTutorController::class, 'index'])->name('ai-tutor.index');
        Route::post('ai-tutor/message', [AiTutorController::class, 'message'])->name('ai-tutor.message');
    });
