<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Actions\Catalog\UpdateInstructorProfile;
use Modules\Lms\Http\Requests\Instructor\UpdateInstructorProfileRequest;
use Modules\Lms\Models\InstructorProfile;

class ProfileController extends Controller
{
    public function __construct(protected UpdateInstructorProfile $updateProfile) {}

    public function edit(Request $request): View
    {
        $profile = InstructorProfile::query()
            ->with('user')
            ->where('user_id', $request->user()->getKey())
            ->firstOrFail();

        return view('frontend.instructor.profile.edit', [
            'title' => __('lms_catalog.instructor.profile.title'),
            'profile' => $profile,
            'paymentDetails' => $profile->payment_details ?? [],
            'socialLinks' => $profile->social_links ?? [],
        ]);
    }

    public function update(UpdateInstructorProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $profile = InstructorProfile::query()
            ->where('user_id', $user->getKey())
            ->firstOrFail();

        $this->updateProfile->handle(
            $profile,
            $user,
            $request->validated(),
            $request->file('avatar'),
            $request->file('cover')
        );

        return redirect()
            ->to(lms_route('instructor.profile.edit'))
            ->with('success', __('lms_catalog.instructor.profile.notices.updated'));
    }
}
