<?php

namespace Modules\Lms\Tests\Feature\Learning;

use Illuminate\Support\Facades\Storage;
use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\CertificateTemplate;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Services\Learning\CertificateService;
use Modules\Lms\Services\Learning\ProgressService;

class CertificateTest extends LearningTestCase
{
    public function test_certificate_is_issued_once_with_pdf_generation_and_owner_download(): void
    {
        Storage::fake('local');

        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $other = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course, ['type' => Lesson::TYPE_TEXT, 'duration_seconds' => 0]);
        $this->enroll($student, $course);

        app(ProgressService::class)->record($student, $lesson, ['completed' => true]);

        $certificate = Certificate::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^CM-\d{4}-[A-Z0-9]{8}$/', $certificate->certificate_number);
        $this->assertNull($certificate->revoked_at);
        $this->assertNull($certificate->template_id);

        // Issuing again is idempotent.
        $again = app(CertificateService::class)->issue($student, $course);
        $this->assertSame((string) $certificate->getKey(), (string) $again?->getKey());
        $this->assertSame(1, Certificate::query()->count());

        $service = app(CertificateService::class);
        $bytes = $service->pdfBytes($certificate);
        $this->assertStringStartsWith('%PDF', $bytes);
        $this->assertTrue(Storage::disk('local')->exists('lms/certificates/'.$certificate->certificate_number.'.pdf'));

        $response = $this->actingAs($student, 'web')
            ->get(route('frontend.student.certificates.download', ['certificate' => $certificate->getKey()]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());

        $this->actingAs($other, 'web')
            ->get(route('frontend.student.certificates.download', ['certificate' => $certificate->getKey()]))
            ->assertForbidden();
    }

    public function test_ineligible_student_cannot_receive_certificate(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->makeLesson($course);
        $this->enroll($student, $course);

        $service = app(CertificateService::class);

        $this->assertFalse($service->isEligible($student, $course));
        $this->assertNull($service->issue($student, $course));
        $this->assertSame(0, Certificate::query()->count());
    }

    public function test_admin_can_revoke_certificate_with_reason_and_audit_log(): void
    {
        $admin = $this->makeUser(true);
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course, ['type' => Lesson::TYPE_TEXT, 'duration_seconds' => 0]);
        $this->enroll($student, $course);
        app(ProgressService::class)->record($student, $lesson, ['completed' => true]);

        $certificate = Certificate::query()->firstOrFail();

        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.certificates.destroy', ['certificate' => $certificate->getKey()]), [])
            ->assertSessionHasErrors('reason');

        $this->assertNull($certificate->fresh()->revoked_at);

        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.certificates.destroy', ['certificate' => $certificate->getKey()]), [
                'reason' => 'Issued in error',
            ])
            ->assertStatus(302);

        $certificate->refresh();
        $this->assertNotNull($certificate->revoked_at);
        $this->assertSame('Issued in error', $certificate->revoked_reason);

        $log = AuditLog::query()->where('action', 'lms.certificate.revoked')->first();
        $this->assertNotNull($log);
        $this->assertSame((string) $certificate->getKey(), (string) $log->subject_id);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.certificates.download', ['certificate' => $certificate->getKey()]))
            ->assertForbidden();
    }

    public function test_admin_certificate_template_crud_permissions_and_default_handling(): void
    {
        $admin = $this->makeUser(true);
        $regular = $this->makeUser();

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.certificates.templates.index'))
            ->assertOk();
        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.certificates.templates.create'))
            ->assertOk();

        $this->actingAs($regular, 'web')
            ->get(route('admin.lms.certificates.templates.index'))
            ->assertForbidden();
        $this->actingAs($regular, 'web')
            ->get(route('admin.lms.certificates.index'))
            ->assertForbidden();
        $this->actingAs($regular, 'web')
            ->post(route('admin.lms.certificates.templates.store'), [
                'name' => 'Nope',
                'title' => 'Nope',
                'body' => '<p>Nope</p>',
            ])
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->post(route('admin.lms.certificates.templates.store'), [
                'name' => 'Classic',
                'title' => 'Certificate :number',
                'body' => '<p>This certifies :student completed :course on :date with :instructor.</p>',
                'signature_name' => 'Program Director',
                'is_default' => '1',
            ])
            ->assertStatus(302);

        $first = CertificateTemplate::query()->where('name', 'Classic')->firstOrFail();
        $this->assertTrue($first->is_default);
        $this->assertTrue(AuditLog::query()->where('action', 'lms.certificate-template.created')->exists());

        $this->actingAs($admin, 'web')
            ->post(route('admin.lms.certificates.templates.store'), [
                'name' => 'Modern',
                'title' => 'Certificate of Achievement',
                'body' => '<p>Achievement for :student</p>',
                'is_default' => '1',
            ])
            ->assertStatus(302);

        $second = CertificateTemplate::query()->where('name', 'Modern')->firstOrFail();
        $this->assertTrue($second->is_default);
        $this->assertFalse($first->fresh()->is_default);

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.certificates.templates.edit', ['template' => $second->getKey()]))
            ->assertOk();

        $this->actingAs($admin, 'web')
            ->put(route('admin.lms.certificates.templates.update', ['template' => $second->getKey()]), [
                'name' => 'Modern v2',
                'title' => 'Certificate of Achievement',
                'body' => '<p>Updated body for :student</p>',
                'signature_name' => 'Registrar',
                'is_default' => '1',
            ])
            ->assertStatus(302);

        $second->refresh();
        $this->assertSame('Modern v2', $second->name);
        $this->assertSame('Registrar', $second->signature_name);
        $this->assertTrue($second->is_default);
        $this->assertTrue(AuditLog::query()->where('action', 'lms.certificate-template.updated')->exists());

        // Issued certificates reference the default template.
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $lesson = $this->makeLesson($course, ['type' => Lesson::TYPE_TEXT, 'duration_seconds' => 0]);
        $this->enroll($student, $course);
        app(ProgressService::class)->record($student, $lesson, ['completed' => true]);

        $certificate = Certificate::query()->firstOrFail();
        $this->assertSame((string) $second->getKey(), (string) $certificate->template_id);

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.certificates.index', ['status' => 'valid', 'search' => $certificate->certificate_number]))
            ->assertOk();

        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.certificates.templates.destroy', ['template' => $second->getKey()]))
            ->assertStatus(302);

        $this->assertNull(CertificateTemplate::query()->find($second->getKey()));
        $this->assertNull($certificate->fresh()->template_id);
        $this->assertTrue(AuditLog::query()->where('action', 'lms.certificate-template.deleted')->exists());

        $this->actingAs($regular, 'web')
            ->delete(route('admin.lms.certificates.destroy', ['certificate' => $certificate->getKey()]), ['reason' => 'No'])
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->delete(route('admin.lms.certificates.destroy', ['certificate' => $certificate->getKey()]), ['reason' => 'Cleanup'])
            ->assertStatus(302);
        $this->assertNotNull($certificate->fresh()->revoked_at);
    }
}
