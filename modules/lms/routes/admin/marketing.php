<?php

use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Controllers\Admin\AffiliateController;
use Modules\Lms\Http\Controllers\Admin\BundleController;
use Modules\Lms\Http\Controllers\Admin\CouponController;
use Modules\Lms\Http\Controllers\Admin\PromotionController;
use Modules\Lms\Http\Controllers\Admin\SubscriptionController;
use Modules\Lms\Http\Controllers\Admin\SubscriptionPlanController;

$can = fn (Permission $permission): string => RequireAdminPermission::class.':'.$permission->value;

Route::prefix('coupons')->name('coupons.')->group(function () use ($can): void {
    Route::get('/', [CouponController::class, 'index'])->middleware($can(Permission::CouponsView))->name('index');
    Route::get('create', [CouponController::class, 'create'])->middleware($can(Permission::CouponsCreate))->name('create');
    Route::post('/', [CouponController::class, 'store'])->middleware($can(Permission::CouponsCreate))->name('store');
    Route::get('{coupon}/edit', [CouponController::class, 'edit'])->middleware($can(Permission::CouponsUpdate))->name('edit');
    Route::put('{coupon}', [CouponController::class, 'update'])->middleware($can(Permission::CouponsUpdate))->name('update');
    Route::delete('{coupon}', [CouponController::class, 'destroy'])->middleware($can(Permission::CouponsDelete))->name('destroy');
});

Route::prefix('promotions')->name('promotions.')->group(function () use ($can): void {
    Route::get('/', [PromotionController::class, 'index'])->middleware($can(Permission::PromotionsView))->name('index');
    Route::get('create', [PromotionController::class, 'create'])->middleware($can(Permission::PromotionsCreate))->name('create');
    Route::post('/', [PromotionController::class, 'store'])->middleware($can(Permission::PromotionsCreate))->name('store');
    Route::get('{promotion}/edit', [PromotionController::class, 'edit'])->middleware($can(Permission::PromotionsUpdate))->name('edit');
    Route::put('{promotion}', [PromotionController::class, 'update'])->middleware($can(Permission::PromotionsUpdate))->name('update');
    Route::delete('{promotion}', [PromotionController::class, 'destroy'])->middleware($can(Permission::PromotionsDelete))->name('destroy');
});

Route::prefix('bundles')->name('bundles.')->group(function () use ($can): void {
    Route::get('/', [BundleController::class, 'index'])->middleware($can(Permission::BundlesView))->name('index');
    Route::get('create', [BundleController::class, 'create'])->middleware($can(Permission::BundlesCreate))->name('create');
    Route::post('/', [BundleController::class, 'store'])->middleware($can(Permission::BundlesCreate))->name('store');
    Route::get('{bundle}/edit', [BundleController::class, 'edit'])->middleware($can(Permission::BundlesUpdate))->name('edit');
    Route::put('{bundle}', [BundleController::class, 'update'])->middleware($can(Permission::BundlesUpdate))->name('update');
    Route::delete('{bundle}', [BundleController::class, 'destroy'])->middleware($can(Permission::BundlesDelete))->name('destroy');
});

Route::prefix('affiliates')->name('affiliates.')->group(function () use ($can): void {
    Route::get('/', [AffiliateController::class, 'index'])->middleware($can(Permission::AffiliatesView))->name('index');
    Route::put('{affiliate}', [AffiliateController::class, 'update'])->middleware($can(Permission::AffiliatesUpdate))->name('update');
});

Route::prefix('subscription-plans')->name('subscription-plans.')->group(function () use ($can): void {
    Route::get('/', [SubscriptionPlanController::class, 'index'])->middleware($can(Permission::SubscriptionPlansView))->name('index');
    Route::get('create', [SubscriptionPlanController::class, 'create'])->middleware($can(Permission::SubscriptionPlansCreate))->name('create');
    Route::post('/', [SubscriptionPlanController::class, 'store'])->middleware($can(Permission::SubscriptionPlansCreate))->name('store');
    Route::get('{plan}/edit', [SubscriptionPlanController::class, 'edit'])->middleware($can(Permission::SubscriptionPlansUpdate))->name('edit');
    Route::put('{plan}', [SubscriptionPlanController::class, 'update'])->middleware($can(Permission::SubscriptionPlansUpdate))->name('update');
    Route::delete('{plan}', [SubscriptionPlanController::class, 'destroy'])->middleware($can(Permission::SubscriptionPlansDelete))->name('destroy');
});

Route::prefix('subscriptions')->name('subscriptions.')->group(function () use ($can): void {
    Route::get('/', [SubscriptionController::class, 'index'])->middleware($can(Permission::SubscriptionsView))->name('index');
    Route::get('{subscription}', [SubscriptionController::class, 'show'])->middleware($can(Permission::SubscriptionsView))->name('show');
    Route::put('{subscription}', [SubscriptionController::class, 'update'])->middleware($can(Permission::SubscriptionsUpdate))->name('update');
});
