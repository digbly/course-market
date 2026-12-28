<?php

use App\Http\Controllers\Lms\Student\AssignmentController;
use App\Http\Controllers\Lms\Student\BookmarkController;
use App\Http\Controllers\Lms\Student\CertificateController;
use App\Http\Controllers\Lms\Student\CourseController;
use App\Http\Controllers\Lms\Student\DashboardController;
use App\Http\Controllers\Lms\Student\LearnController;
use App\Http\Controllers\Lms\Student\LiveController;
use App\Http\Controllers\Lms\Student\NoteController;
use App\Http\Controllers\Lms\Student\QuizController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('courses/{course}', [CourseController::class, 'show'])->name('courses.show');
        Route::get('courses/{course}/learn/{lesson?}', [LearnController::class, 'show'])->name('learn');
        Route::post('lessons/{lesson}/progress', [LearnController::class, 'progress'])
            ->middleware('throttle:120,1')
            ->name('lessons.progress');

        Route::get('live', [LiveController::class, 'index'])->name('live.index');
        Route::get('live/{session}', [LiveController::class, 'show'])->name('live.show');
        Route::post('live/{session}/join', [LiveController::class, 'join'])->name('live.join');
        Route::post('live/{session}/leave', [LiveController::class, 'leave'])->name('live.leave');

        Route::get('quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
        Route::post('quizzes/{quiz}/attempts', [QuizController::class, 'storeAttempt'])->name('quiz-attempts.store');
        Route::get('quiz-attempts/{attempt}', [QuizController::class, 'showAttempt'])->name('quiz-attempts.show');
        Route::post('quiz-attempts/{attempt}/submit', [QuizController::class, 'submitAttempt'])->name('quiz-attempts.submit');

        Route::get('assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
        Route::post('assignments/{assignment}/submit', [AssignmentController::class, 'submit'])->name('assignments.submit');

        Route::get('notes', [NoteController::class, 'index'])->name('notes.index');
        Route::post('notes', [NoteController::class, 'store'])->name('notes.store');
        Route::put('notes/{note}', [NoteController::class, 'update'])->name('notes.update');
        Route::delete('notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');

        Route::get('bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
        Route::post('bookmarks/{lesson}', [BookmarkController::class, 'toggle'])->name('bookmarks.toggle');

        Route::get('certificates', [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('certificates/{certificate}/download', [CertificateController::class, 'download'])->name('certificates.download');
    });
