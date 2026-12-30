<?php

namespace App\Http\Controllers\Auth;

use App\Support\LocaleUrl;
use Digbly\Core\Auth\Http\Controllers\Web\ResetPasswordController as CoreResetPasswordController;
use Digbly\Core\Auth\Http\Requests\ResetPasswordRequest;
use Digbly\Core\Auth\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Locale-aware password reset endpoint used by the prefixed auth routes.
 */
class ResetPasswordController extends CoreResetPasswordController
{
    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ]);
                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
        }

        return redirect()->to(LocaleUrl::auth('login'))->with('success', __($status));
    }
}
