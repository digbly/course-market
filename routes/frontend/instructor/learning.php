<?php

use App\Http\Controllers\Lms\Instructor\AssignmentController;
use App\Http\Controllers\Lms\Instructor\LiveSessionController;
use App\Http\Controllers\Lms\Instructor\QuizController;
use App\Http\Controllers\Lms\Instructor\QuizQuestionController;
use App\Http\Controllers\Lms\Instructor\ReportController;
use App\Http\Controllers\Lms\Instructor\StudentController;
use App\Http\Controllers\Lms\Instructor\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web', 'instructor'])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function () {
        Route::get('quizzes', [QuizController::class, 'index'])->name('quizzes.index');
        Route::get('quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
        Route::post('quizzes', [QuizController::class, 'store'])->name('quizzes.store');
        Route::get('quizzes/{quiz}/edit', [QuizController::class, 'edit'])->name('quizzes.edit');
        Route::put('quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update');
        Route::delete('quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');

        Route::post('quizzes/{quiz}/questions', [QuizQuestionController::class, 'store'])->name('quiz-questions.store');
        Route::put('quiz-questions/{question}', [QuizQuestionController::class, 'update'])->name('quiz-questions.update');
        Route::delete('quiz-questions/{question}', [QuizQuestionController::class, 'destroy'])->name('quiz-questions.destroy');

        Route::get('quiz-attempts', [QuizController::class, 'attempts'])->name('quiz-attempts.index');
        Route::put('quiz-attempts/{attempt}', [QuizController::class, 'updateAttempt'])->name('quiz-attempts.update');

        Route::get('assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('assignments/{assignment}/edit', [AssignmentController::class, 'edit'])->name('assignments.edit');
        Route::put('assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');

        Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::put('submissions/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');

        Route::get('live', [LiveSessionController::class, 'index'])->name('live.index');
        Route::get('live/create', [LiveSessionController::class, 'create'])->name('live.create');
        Route::post('live', [LiveSessionController::class, 'store'])->name('live.store');
        Route::get('live/{session}/edit', [LiveSessionController::class, 'edit'])->name('live.edit');
        Route::put('live/{session}', [LiveSessionController::class, 'update'])->name('live.update');
        Route::delete('live/{session}', [LiveSessionController::class, 'destroy'])->name('live.destroy');
        Route::put('live/{session}/attendance/{student}', [LiveSessionController::class, 'updateAttendance'])->name('live.attendance.update');

        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });
