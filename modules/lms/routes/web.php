<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| LMS Admin Routes
|--------------------------------------------------------------------------
|
| Every file under routes/admin/ declares its routes inside the group below:
| auth:web middleware, admin prefix + /lms, and the admin.lms.* route name.
|
| Sub-resource middleware still guards each action with
| RequireAdminPermission::class.':'.Permission::...->value.
|
*/

Route::middleware(['auth:web'])
    ->prefix(config('app.admin_prefix', 'admin').'/lms')
    ->name('admin.lms.')
    ->group(function () {
        foreach (glob(__DIR__.'/admin/*.php') as $file) {
            require $file;
        }
    });
