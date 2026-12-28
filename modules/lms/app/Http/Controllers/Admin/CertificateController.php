<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\Course;
use Modules\Lms\Services\Learning\CertificateService;

class CertificateController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $courseId = (string) $request->query('course_id', '');

        $status = in_array($status, ['valid', 'revoked'], true) ? $status : '';

        $query = Certificate::query()
            ->with(['user', 'course.translations', 'template'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('certificate_number', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status === 'valid', fn ($query) => $query->whereNull('revoked_at'))
            ->when($status === 'revoked', fn ($query) => $query->whereNotNull('revoked_at'))
            ->when($courseId !== '', fn ($query) => $query->where('course_id', $courseId));

        return view('lms::admin.certificates.index', [
            'title' => __('lms_learning.admin.certificates.title'),
            'certificates' => $query->latest('issued_at')->paginate(20)->withQueryString(),
            'courses' => Course::query()->with('translations')->orderBy('id')->get(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'course_id' => $courseId,
            ],
            'abilities' => [
                'update' => $this->allows($request, Permission::CertificatesUpdate->value),
                'delete' => $this->allows($request, Permission::CertificatesDelete->value),
                'templates' => $this->allows($request, Permission::CertificatesView->value),
            ],
        ]);
    }

    public function destroy(Request $request, Certificate $certificate, CertificateService $certificates): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [], [
            'reason' => __('lms_learning.fields.reason'),
        ]);

        $certificates->revoke($certificate, (string) $validated['reason'], (string) $request->user()?->getKey());

        return back()->with('success', __('lms_learning.admin.certificates.revoked'));
    }
}
