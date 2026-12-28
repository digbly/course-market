<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Lms\Public\BlogController;
use App\Http\Controllers\Lms\Public\BundleController;
use App\Http\Controllers\Lms\Public\CategoryController as LmsCategoryController;
use App\Http\Controllers\Lms\Public\CertificateController;
use App\Http\Controllers\Lms\Public\CourseController;
use App\Http\Controllers\Lms\Public\InstructorController;
use App\Http\Controllers\Lms\Public\PricingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public template routes (owned by the UI-Public domain)
|--------------------------------------------------------------------------
|
| Home, course catalogue, course detail, instructors, pricing, blog,
| certificate verification and static pages. The catch-all page route must
| stay last so it never shadows a reserved public route.
|
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [HomeController::class, 'search'])->name('search');

Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{slug}', [CourseController::class, 'show'])->name('courses.show');

Route::get('/categories/{slug}', [LmsCategoryController::class, 'show'])->name('categories.show');

Route::get('/instructors', [InstructorController::class, 'index'])->name('instructors.index');
Route::get('/instructors/{slug}', [InstructorController::class, 'show'])->name('instructors.show');

Route::get('/bundles', [BundleController::class, 'index'])->name('bundles.index');
Route::get('/bundles/{slug}', [BundleController::class, 'show'])->name('bundles.show');

Route::get('/pricing', [PricingController::class, 'index'])->name('pricing');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/categories/{slug}', [CategoryController::class, 'show'])->name('blog-categories.show');
Route::get('/posts/{slug}', [PostController::class, 'show'])->name('posts.show');

Route::post('/posts/{post}/comments', [CommentController::class, 'store'])
    ->name('comments.store')
    ->middleware('throttle:20,1');

Route::get('/certificates/verify', [CertificateController::class, 'verify'])->name('certificates.verify');
Route::get('/certificates/verify/{code}', [CertificateController::class, 'show'])->name('certificates.verify.show');

// Static pages resolve last so they never shadow the reserved routes above.
Route::get('/{slug}', [PageController::class, 'show'])->name('pages.show');
