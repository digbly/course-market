<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Lms\Services\Engagement\AccountService;
use Modules\Lms\Services\Engagement\Concerns\ResolvesFrontendUrls;

class ProfileController extends Controller
{
    use ResolvesFrontendUrls;

    public function edit(Request $request, AccountService $accounts): View
    {
        $user = $request->user();

        return view('frontend.student.profile.edit', [
            'title' => __('lms_engagement.profile.title'),
            'user' => $user,
            'preference' => $accounts->preferenceFor($user),
            'locales' => $accounts->availableLocales(),
            'timezones' => $accounts->timezones(),
        ]);
    }

    public function update(Request $request, AccountService $accounts): RedirectResponse
    {
        $user = $request->user();
        $timezones = $accounts->timezones();
        $locales = $accounts->availableLocales();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'phone' => ['nullable', 'string', 'max:30'],
            'locale' => ['nullable', 'string', Rule::in($locales)],
            'timezone' => ['nullable', 'string', Rule::in($timezones)],
            'marketing_opt_out' => ['nullable', 'boolean'],
        ]);

        $data['marketing_opt_out'] = $request->boolean('marketing_opt_out');

        $accounts->updateProfile($user, $data, $request->file('avatar'));

        return $this->redirectToFrontend('student.profile.edit', [], __('lms_engagement.profile.updated'));
    }
}
