<?php

namespace Modules\Lms\Services\Learning;

use Barryvdh\DomPDF\Facade\Pdf;
use Digbly\Core\Auth\Models\User;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\CertificateTemplate;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\NotificationService;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Issues, renders and revokes course certificates.
 */
class CertificateService
{
    public const STORAGE_DIRECTORY = 'lms/certificates';

    public function __construct(
        protected LearningAccess $access,
        protected ProgressService $progress,
        protected NotificationService $notifications,
        protected AuditLogger $audit,
    ) {}

    public function isEligible(User|string $user, Course|string $course): bool
    {
        $userId = $user instanceof User ? (string) $user->getKey() : $user;
        $courseId = $course instanceof Course ? (string) $course->getKey() : $course;

        $progress = CourseProgress::query()
            ->where('user_id', $userId)
            ->where('course_id', $courseId)
            ->first();

        if ($progress !== null && $progress->completed_at !== null) {
            return true;
        }

        $userModel = $user instanceof User ? $user : User::query()->find($user);
        $courseModel = $course instanceof Course ? $course : Course::query()->find($course);

        if ($userModel === null || $courseModel === null) {
            return false;
        }

        if (! $this->access->isEnrolled($userModel, $courseModel)) {
            return false;
        }

        return $this->progress->completionState($userModel, $courseModel)['complete'];
    }

    public function issue(User $user, Course $course, ?CertificateTemplate $template = null): ?Certificate
    {
        $existing = Certificate::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->getKey())
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        if (! $this->isEligible($user, $course)) {
            return null;
        }

        $template ??= $this->defaultTemplate();
        $number = $this->generateNumber();
        $issuedAt = now();

        $certificate = Certificate::query()->create([
            'user_id' => (string) $user->getKey(),
            'course_id' => (string) $course->getKey(),
            'template_id' => $template?->getKey(),
            'certificate_number' => $number,
            'issued_at' => $issuedAt,
            'data' => [
                'student_name' => (string) ($user->name ?? ''),
                'student_email' => (string) ($user->email ?? ''),
                'course_name' => $course->displayName() ?: (string) $course->getKey(),
                'instructor_name' => (string) ($course->instructor?->name ?? ''),
                'certificate_number' => $number,
                'issued_at' => $issuedAt->toIso8601String(),
            ],
        ]);

        try {
            $this->notifications->send(
                (string) $user->getKey(),
                'certificate.issued',
                ['course' => $course->displayName() ?: (string) $course->getKey()],
                LearningLinks::route('student.certificates.index'),
                null,
                null,
                true
            );
        } catch (Throwable $exception) {
            report($exception);
        }

        return $certificate;
    }

    public function defaultTemplate(): ?CertificateTemplate
    {
        return CertificateTemplate::query()->where('is_default', true)->first()
            ?? CertificateTemplate::query()->latest('created_at')->first();
    }

    public function revoke(Certificate $certificate, string $reason, ?string $actorId = null): Certificate
    {
        $certificate->fill([
            'revoked_at' => $certificate->revoked_at ?? now(),
            'revoked_reason' => $reason,
        ]);
        $certificate->save();

        try {
            $this->audit->log(
                'lms.certificate.revoked',
                $certificate,
                'Certificate revoked: '.$certificate->certificate_number,
                ['reason' => $reason, 'certificate_number' => $certificate->certificate_number],
                $actorId
            );
        } catch (Throwable $exception) {
            report($exception);
        }

        return $certificate->fresh();
    }

    /**
     * Render the certificate PDF bytes, generating and storing the file when
     * it does not exist yet.
     */
    public function pdfBytes(Certificate $certificate): string
    {
        $path = $this->storagePath($certificate);

        try {
            if (Storage::disk('local')->exists($path)) {
                return (string) Storage::disk('local')->get($path);
            }
        } catch (Throwable) {
            // Fall through and regenerate.
        }

        $bytes = $this->generatePdf($certificate);

        try {
            Storage::disk('local')->put($path, $bytes);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $bytes;
    }

    public function downloadResponse(Certificate $certificate): Response
    {
        $bytes = $this->pdfBytes($certificate);
        $filename = $certificate->certificate_number.'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function storagePath(Certificate $certificate): string
    {
        return self::STORAGE_DIRECTORY.'/'.$certificate->certificate_number.'.pdf';
    }

    protected function generatePdf(Certificate $certificate): string
    {
        $html = $this->renderHtml($certificate);

        try {
            $pdf = Pdf::loadHTML($html)->setPaper('a4', 'landscape');

            $output = $pdf->output();

            if ($output !== '') {
                return $output;
            }
        } catch (Throwable) {
            // The standalone Dompdf class works even when the facade binding is
            // unavailable (for example in lightweight test harnesses).
        }

        $dompdf = new Dompdf;
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function renderHtml(Certificate $certificate): string
    {
        $certificate->loadMissing(['user', 'course.translations', 'course.instructor', 'template']);

        $studentName = (string) ($certificate->user?->name ?? '');
        $courseName = $certificate->course?->displayName() ?: (string) $certificate->course_id;
        $instructorName = (string) ($certificate->course?->instructor?->name ?? '');
        $issuedAt = $certificate->issued_at?->format('Y-m-d') ?? now()->format('Y-m-d');
        $number = (string) $certificate->certificate_number;

        $template = $certificate->template;

        $titleTemplate = $template?->title ?: (string) __('lms_learning.certificate.default_title');
        $bodyTemplate = $template?->body ?: (string) __('lms_learning.certificate.default_body');
        $signatureName = $template?->signature_name ?: $instructorName;

        $replacements = [
            ':student' => e($studentName),
            ':course' => e($courseName),
            ':instructor' => e($instructorName),
            ':date' => e($issuedAt),
            ':number' => e($number),
        ];

        $title = str_replace(array_keys($replacements), array_values($replacements), $titleTemplate);
        $body = str_replace(array_keys($replacements), array_values($replacements), $bodyTemplate);

        $data = [
            'certificate' => $certificate,
            'title' => strip_tags($title),
            'body' => $body,
            'studentName' => $studentName,
            'courseName' => $courseName,
            'instructorName' => $instructorName,
            'signatureName' => $signatureName,
            'issuedAt' => $issuedAt,
            'number' => $number,
        ];

        try {
            return view('frontend.student.certificates.pdf', $data)->render();
        } catch (Throwable) {
            return $this->fallbackHtml($data);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function fallbackHtml(array $data): string
    {
        $title = e((string) $data['title']);
        $body = (string) $data['body'];
        $student = e((string) $data['studentName']);
        $course = e((string) $data['courseName']);
        $signature = e((string) $data['signatureName']);
        $date = e((string) $data['issuedAt']);
        $number = e((string) $data['number']);

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{$title}</title>
<style>
    @page { margin: 24px; }
    body { font-family: DejaVu Sans, sans-serif; color: #1e293b; text-align: center; }
    .frame { border: 6px solid #4f46e5; padding: 48px; }
    h1 { color: #312e81; font-size: 34px; margin: 0 0 16px; }
    .body { font-size: 16px; line-height: 1.6; }
    .meta { margin-top: 36px; font-size: 13px; color: #475569; }
</style>
</head>
<body>
<div class="frame">
    <h1>{$title}</h1>
    <div class="body">{$body}</div>
    <p><strong>{$student}</strong> — {$course}</p>
    <div class="meta">{$date} · {$number} · {$signature}</div>
</div>
</body>
</html>
HTML;
    }

    protected function generateNumber(): string
    {
        $year = now()->format('Y');

        foreach (range(1, 20) as $attempt) {
            $candidate = 'CM-'.$year.'-'.strtoupper(substr(bin2hex(random_bytes(8)), 0, 8));

            if (! Certificate::query()->where('certificate_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'CM-'.$year.'-'.strtoupper(substr(bin2hex(random_bytes(8)), 0, 8));
    }
}
