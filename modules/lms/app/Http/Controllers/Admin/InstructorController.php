<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Actions\Catalog\ModerateInstructor;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\Admin\ModerateInstructorRequest;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Services\AuditLogger;

class InstructorController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(protected ModerateInstructor $moderate) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $profiles = InstructorProfile::query()
            ->with('user')
            ->when($status !== '' && $status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('display_name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhereHas('user', function (Builder $user) use ($search): void {
                            $user->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('lms::admin.instructors.index', [
            'title' => __('lms_catalog.admin.instructors.title'),
            'instructors' => $profiles,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'statuses' => [
                InstructorProfile::STATUS_DRAFT,
                InstructorProfile::STATUS_SUBMITTED,
                InstructorProfile::STATUS_UNDER_REVIEW,
                InstructorProfile::STATUS_APPROVED,
                InstructorProfile::STATUS_REJECTED,
                InstructorProfile::STATUS_SUSPENDED,
            ],
            'abilities' => [
                'update' => $this->allows($request, Permission::InstructorsUpdate->value),
            ],
        ]);
    }

    public function show(Request $request, InstructorProfile $instructor): View
    {
        $canViewPayments = $this->allows($request, Permission::InstructorsUpdate->value);
        $instructor->load(['user', 'histories.actor']);

        $paymentDetails = $canViewPayments && is_array($instructor->payment_details)
            ? $instructor->payment_details
            : null;

        if ($paymentDetails !== null) {
            app(AuditLogger::class)->log(
                'instructor.payment_details.viewed',
                $instructor,
                null,
                [],
                (string) ($request->user()?->getKey() ?? '')
            );
        }

        return view('lms::admin.instructors.show', [
            'title' => __('lms_catalog.admin.instructors.detail_title'),
            'instructor' => $instructor,
            'paymentDetails' => $paymentDetails,
            'canViewPayments' => $canViewPayments,
            'allowedActions' => $this->moderate->allowedActions($instructor),
            'abilities' => [
                'update' => $canViewPayments,
            ],
        ]);
    }

    public function update(ModerateInstructorRequest $request, InstructorProfile $instructor): RedirectResponse
    {
        $data = $request->validated();
        $action = (string) $data['action'];

        $this->moderate->handle($instructor, $action, $data, $request->user());

        $notice = match ($action) {
            ModerateInstructor::ACTION_APPROVE => 'approved',
            ModerateInstructor::ACTION_REJECT => 'rejected',
            ModerateInstructor::ACTION_SUSPEND => 'suspended',
            ModerateInstructor::ACTION_RESUME => 'resumed',
            ModerateInstructor::ACTION_UNDER_REVIEW => 'under_review',
            default => 'note_saved',
        };

        return redirect()
            ->route('admin.lms.instructors.show', $instructor)
            ->with('success', __('lms_catalog.admin.instructors.notices.'.$notice));
    }
}
