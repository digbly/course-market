<?php

namespace App\Http\Controllers\Auth;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Auth\Traits\HasSafeRedirect;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Lms\Models\InstructorProfile;

/**
 * Template login endpoint. It keeps the core authentication rules and hook
 * events but lands each role in the right area instead of always opening the
 * admin dashboard.
 */
class LoginController extends Controller
{
    use HasSafeRedirect;

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'redirect', 'remember'))
                ->withErrors(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::guard('web')->user();

        do_action('auth.login', $user);

        $redirect = $this->safeRedirect($request->input('redirect'));

        return redirect()->intended($redirect ?? $this->homeFor($user));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user !== null) {
            do_action('auth.logout', $user);
        }

        return redirect()->to(home_url());
    }

    protected function homeFor(User $user): string
    {
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return admin_url();
        }

        if (method_exists($user, 'permissionNames')) {
            $permissions = $user->permissionNames();

            if (in_array('*', $permissions, true)
                || in_array('lms.dashboard.view', $permissions, true)
                || in_array('dashboard.view', $permissions, true)) {
                return admin_url();
            }
        }

        if (InstructorProfile::query()->where('user_id', $user->getKey())->where('status', InstructorProfile::STATUS_APPROVED)->exists()) {
            return lms_route('instructor.dashboard');
        }

        return lms_route('student.dashboard');
    }
}
