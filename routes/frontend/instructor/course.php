<?php

use App\Http\Controllers\Lms\Instructor\CourseController;
use App\Http\Controllers\Lms\Instructor\CurriculumController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web', 'instructor'])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function (): void {
        Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('courses/create', [CourseController::class, 'create'])->name('courses.create');
        Route::post('courses', [CourseController::class, 'store'])->name('courses.store');

        Route::get('courses/{course}/edit', [CourseController::class, 'edit'])->name('courses.edit');
        Route::put('courses/{course}', [CourseController::class, 'update'])->name('courses.update');
        Route::delete('courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');
        Route::post('courses/{course}/submit', [CourseController::class, 'submit'])->name('courses.submit');
        Route::get('courses/{course}/curriculum', [CurriculumController::class, 'show'])->name('courses.curriculum');
        Route::get('courses/{course}/preview', [CourseController::class, 'preview'])->name('courses.preview');

        Route::post('courses/{course}/chapters', [CurriculumController::class, 'storeChapter'])->name('chapters.store');
        Route::post('courses/{course}/chapters/reorder', [CurriculumController::class, 'reorderChapters'])->name('chapters.reorder');
        Route::put('chapters/{chapter}', [CurriculumController::class, 'updateChapter'])->name('chapters.update');
        Route::delete('chapters/{chapter}', [CurriculumController::class, 'destroyChapter'])->name('chapters.destroy');

        Route::post('courses/{course}/lessons', [CurriculumController::class, 'storeLesson'])->name('lessons.store');
        Route::post('courses/{course}/lessons/reorder', [CurriculumController::class, 'reorderLessons'])->name('lessons.reorder');
        Route::put('lessons/{lesson}', [CurriculumController::class, 'updateLesson'])->name('lessons.update');
        Route::delete('lessons/{lesson}', [CurriculumController::class, 'destroyLesson'])->name('lessons.destroy');
    });
