<?php

namespace App\Http\Controllers\Lms\Public;

use App\Http\Controllers\FrontendController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Certificate;
use Throwable;

class CertificateController extends FrontendController
{
    public function verify(Request $request): View
    {
        $code = trim((string) $request->query('code', ''));

        return $this->resultView($code);
    }

    public function show(string $code): View
    {
        return $this->resultView(trim($code));
    }

    protected function resultView(string $code): View
    {
        $certificate = null;
        $found = false;

        if ($code !== '') {
            try {
                if (class_exists(Certificate::class)) {
                    $certificate = Certificate::query()
                        ->where('certificate_number', $code)
                        ->with(['user', 'course.translations', 'course.instructor'])
                        ->first();
                }
            } catch (Throwable) {
                $certificate = null;
            }

            $found = $certificate !== null;
        }

        $valid = $found && ! $certificate->isRevoked();

        return $this->render('frontend.pages.certificate-verify', [
            'code' => $code,
            'certificate' => $certificate,
            'found' => $found,
            'valid' => $valid,
            'heading' => __('frontend.certificates_verify_title'),
            'metaTitle' => __('frontend.certificates_verify_title'),
            'metaDescription' => __('frontend.certificates_verify_subtitle'),
            'robots' => 'noindex, nofollow',
        ]);
    }
}
