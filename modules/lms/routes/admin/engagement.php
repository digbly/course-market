<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\DiscussionController;
use Modules\Lms\Http\Controllers\Admin\NotificationController;
use Modules\Lms\Http\Controllers\Admin\ReviewController;

/*
|--------------------------------------------------------------------------
| LMS Admin Engagement Routes
|--------------------------------------------------------------------------
|
| Reviews moderation, community/Q&A moderation and in-app notification
| broadcasts, registered inside admin/lms with the admin.lms.* name prefix.
|
*/

$can = fn (Permission $permission): string => RequireAdminPermission::class.':'.$permission->value;

Route::prefix('reviews')->name('reviews.')->group(function () use ($can) {
    Route::get('/', [ReviewController::class, 'index'])
        ->middleware($can(Permission::ReviewsView))
        ->name('index');
    Route::put('{review}', [ReviewController::class, 'update'])
        ->middleware($can(Permission::ReviewsUpdate))
        ->name('update');
    Route::delete('{review}', [ReviewController::class, 'destroy'])
        ->middleware($can(Permission::ReviewsUpdate))
        ->name('destroy');
});

Route::prefix('discussions')->name('discussions.')->group(function () use ($can) {
    Route::get('/', [DiscussionController::class, 'index'])
        ->middleware($can(Permission::DiscussionsView))
        ->name('index');
    Route::put('/', [DiscussionController::class, 'update'])
        ->middleware($can(Permission::DiscussionsUpdate))
        ->name('update');
});

Route::prefix('notifications')->name('notifications.')->group(function () use ($can) {
    Route::get('/', [NotificationController::class, 'index'])
        ->middleware($can(Permission::NotificationsView))
        ->name('index');
    Route::post('/', [NotificationController::class, 'store'])
        ->middleware($can(Permission::NotificationsCreate))
        ->name('store');
});
