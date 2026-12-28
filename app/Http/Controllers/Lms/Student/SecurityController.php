<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Lms\Services\Engagement\AccountService;
use Modules\Lms\Services\Engagement\Concerns\ResolvesFrontendUrls;

class SecurityController extends Controller
{
    use ResolvesFrontendUrls;

    public function index(Request $request, AccountService $accounts): View
    {
        $user = $request->user();

        return view('frontend.student.security.index', [
            'title' => __('lms_engagement.security.title'),
            'user' => $user,
            'histories' => $accounts->loginHistory((string) $user->getKey()),
            'currentIp' => $request->ip(),
            'currentUserAgent' => (string) $request->userAgent(),
        ]);
    }

    public function updatePassword(Request $request, AccountService $accounts): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $accounts->updatePassword($user, (string) $request->input('current_password'), (string) $request->input('password'));

        Auth::guard('web')->logoutOtherDevices((string) $request->input('password'));

        return back()->with('success', __('lms_engagement.security.password_updated'));
    }
}
