<?php

namespace App\Http\Controllers\Auth;

use App\Support\LocaleUrl;
use Digbly\Core\Auth\Http\Controllers\Web\EmailVerificationController as CoreEmailVerificationController;
use Digbly\Core\Auth\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Locale-aware email verification endpoint used by the prefixed auth routes.
 */
class EmailVerificationController extends CoreEmailVerificationController
{
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        if ($request->user()?->is($user)) {
            return redirect()->intended(admin_url())->with('success', 'Your email has been verified.');
        }

        return redirect()->to(LocaleUrl::auth('login'))->with('success', 'Your email has been verified.');
    }
}
