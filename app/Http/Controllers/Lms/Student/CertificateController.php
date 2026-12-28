<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Certificate;
use Modules\Lms\Services\Learning\CertificateService;
use Symfony\Component\HttpFoundation\Response;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $certificates = Certificate::query()
            ->where('user_id', $request->user()->getKey())
            ->with(['course.translations', 'template'])
            ->latest('issued_at')
            ->get();

        return view('frontend.student.certificates.index', [
            'title' => __('lms_learning.student.certificates.title'),
            'certificates' => $certificates,
        ]);
    }

    public function download(Request $request, Certificate $certificate, CertificateService $certificates): Response
    {
        if ((string) $certificate->user_id !== (string) $request->user()->getKey()) {
            abort(403, __('lms.errors.forbidden'));
        }

        if ($certificate->isRevoked()) {
            abort(403, __('lms_learning.errors.certificate_revoked'));
        }

        return $certificates->downloadResponse($certificate);
    }
}
