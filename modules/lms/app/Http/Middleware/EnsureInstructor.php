<?php

namespace Modules\Lms\Http\Middleware;

use App\Support\LocaleUrl;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Models\InstructorProfile;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureInstructor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->to(LocaleUrl::auth('login'));
        }

        $isApproved = InstructorProfile::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->where('status', InstructorProfile::STATUS_APPROVED)
            ->exists();

        if ($isApproved) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, __('lms.errors.forbidden'));
        }

        $applyUrl = $this->applyUrl();

        if ($applyUrl !== null) {
            return redirect()->to($applyUrl);
        }

        return redirect()->to(LocaleUrl::auth('login'));
    }

    protected function applyUrl(): ?string
    {
        try {
            if (Route::has('frontend.instructor.apply') || Route::has('frontend.locale.instructor.apply')) {
                return lms_route('instructor.apply');
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }
}
