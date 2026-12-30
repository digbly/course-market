<?php

namespace App\Http\Controllers\Auth;

use App\Support\LocaleUrl;
use Digbly\Core\Auth\Http\Controllers\Web\RegisterController as CoreRegisterController;
use Digbly\Core\Auth\Http\Requests\RegisterRequest;
use Digbly\Core\Auth\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Locale-aware registration endpoint used by the prefixed auth routes.
 */
class RegisterController extends CoreRegisterController
{
    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = apply_filters('auth.register.data', $request->safe()->all());

        /** @var User $user */
        $user = DB::transaction(function () use ($data): User {
            $user = new User;
            $user->fill(Arr::except($data, 'is_super_admin'));
            $user->save();

            do_action('auth.registered', $user, $data);

            return $user;
        });

        event(new Registered($user));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->to(LocaleUrl::auth('verification.notice'));
    }
}
