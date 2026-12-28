<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Actions\Catalog\SubmitInstructorApplication;
use Modules\Lms\Http\Requests\Instructor\StoreInstructorApplicationRequest;
use Modules\Lms\Models\InstructorProfile;

class ApplyController extends Controller
{
    public function __construct(protected SubmitInstructorApplication $submit) {}

    public function index(Request $request): View|RedirectResponse
    {
        $profile = InstructorProfile::query()
            ->with('user')
            ->where('user_id', $request->user()->getKey())
            ->first();

        if ($profile !== null && $profile->isApproved()) {
            return redirect()->to(lms_route('instructor.dashboard'));
        }

        return view('frontend.instructor.apply.index', [
            'profile' => $profile,
            'paymentDetails' => $profile?->payment_details ?? [],
            'socialLinks' => $profile?->social_links ?? [],
            'title' => __('lms_catalog.instructor.apply.title'),
        ]);
    }

    public function store(StoreInstructorApplicationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $existing = InstructorProfile::query()->where('user_id', $user->getKey())->first();

        if ($existing !== null && $existing->isApproved()) {
            return redirect()
                ->to(lms_route('instructor.dashboard'))
                ->with('success', __('lms_catalog.instructor.apply.notices.already_approved'));
        }

        $profile = $this->submit->handle($user, $request->validated());

        if ($profile->isApproved()) {
            return redirect()
                ->to(lms_route('instructor.dashboard'))
                ->with('success', __('lms_catalog.instructor.apply.notices.auto_approved'));
        }

        return redirect()
            ->to(lms_route('instructor.apply'))
            ->with('success', __(
                'lms_catalog.instructor.apply.notices.'.($existing !== null ? 'resubmitted' : 'submitted')
            ));
    }
}
