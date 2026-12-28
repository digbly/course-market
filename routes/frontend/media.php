<?php

use App\Http\Controllers\Lms\MediaStreamController;
use Illuminate\Support\Facades\Route;

// Lesson media is never linked to the raw storage path: access is checked on
// every request (free preview, ownership or active enrollment) and the file is
// streamed through the application with range support.
Route::get('/media/{media}', [MediaStreamController::class, 'show'])->name('media.stream');
