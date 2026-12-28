<?php

namespace Modules\Lms\Tests\Feature\Learning;

use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\LiveAttendance;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Services\Learning\LiveService;
use Modules\Lms\Support\LmsException;

class LiveServiceTest extends LearningTestCase
{
    public function test_student_can_join_only_inside_join_window(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $openSession = $this->makeSession($course, $instructor, [
            'starts_at' => now()->addMinutes(10),
            'ends_at' => now()->addMinutes(70),
            'join_opens_minutes' => 15,
        ]);

        $service = app(LiveService::class);

        $this->assertTrue($openSession->isJoinable());
        $result = $service->join($student, $openSession);

        $this->assertSame($openSession->join_url, $result['join_url']);
        $this->assertSame(LiveAttendance::STATUS_REGISTERED, $result['attendance']->status);
        $this->assertNotNull($result['attendance']->joined_at);

        $futureSession = $this->makeSession($course, $instructor, [
            'starts_at' => now()->addMinutes(60),
            'ends_at' => now()->addMinutes(120),
            'join_opens_minutes' => 15,
        ]);

        $this->assertFalse($futureSession->isJoinable());

        try {
            $service->join($student, $futureSession);
            $this->fail('Expected join window exception.');
        } catch (LmsException $exception) {
            $this->assertStringContainsString('not open', strtolower($exception->getMessage()));
        }

        // Cancelled sessions cannot be joined even inside the window.
        $openSession->update(['status' => LiveSession::STATUS_CANCELLED]);
        $this->assertFalse($openSession->fresh()->isJoinable());
    }

    public function test_attendance_is_partial_or_attended_based_on_threshold(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $service = app(LiveService::class);

        // 40 minute session (2400s), 70% threshold = 1680s.
        $partialSession = $this->makeSession($course, $instructor, [
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addMinutes(35),
            'attendance_threshold_percent' => 70,
        ]);

        $this->assertTrue($partialSession->isJoinable());
        $service->join($student, $partialSession);

        $this->travel(20)->minutes();
        $partial = $service->leave($student, $partialSession->fresh());

        $this->assertSame(LiveAttendance::STATUS_PARTIAL, $partial->status);
        $this->assertSame(1200, $partial->duration_seconds);
        $this->assertNotNull($partial->left_at);

        // 100 minute session (6000s), 70% threshold = 4200s.
        $attendedSession = $this->makeSession($course, $instructor, [
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addMinutes(95),
            'attendance_threshold_percent' => 70,
        ]);

        $this->assertTrue($attendedSession->isJoinable());
        $service->join($student, $attendedSession);

        $this->travel(75)->minutes();
        $attended = $service->leave($student, $attendedSession->fresh());

        $this->assertSame(LiveAttendance::STATUS_ATTENDED, $attended->status);
        $this->assertGreaterThanOrEqual(4500, $attended->duration_seconds);
    }

    public function test_manual_attendance_adjustment_is_audited_and_recording_is_gated(): void
    {
        $instructor = $this->makeInstructor();
        $student = $this->makeUser();
        $outsider = $this->makeUser();
        $course = $this->makeCourse($instructor);
        $this->enroll($student, $course);

        $completed = $this->makeSession($course, $instructor, [
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'status' => LiveSession::STATUS_COMPLETED,
            'recording_url' => 'https://example.com/recording/123',
        ]);

        $service = app(LiveService::class);

        $this->assertSame('https://example.com/recording/123', $service->recordingUrlFor($student, $completed));
        $this->assertNull($service->recordingUrlFor($outsider, $completed));

        $scheduled = $this->makeSession($course, $instructor, [
            'status' => LiveSession::STATUS_SCHEDULED,
            'recording_url' => 'https://example.com/recording/456',
        ]);
        $this->assertNull($service->recordingUrlFor($student, $scheduled));

        $attendance = $service->adjustAttendance($completed, $student, [
            'status' => LiveAttendance::STATUS_ATTENDED,
            'duration_seconds' => 2500,
            'note' => 'Attended in person',
        ], $instructor);

        $this->assertSame(LiveAttendance::STATUS_ATTENDED, $attendance->status);
        $this->assertSame(2500, $attendance->duration_seconds);
        $this->assertSame((string) $instructor->getKey(), (string) $attendance->adjusted_by);
        $this->assertSame('Attended in person', $attendance->adjustment_note);

        $log = AuditLog::query()->where('action', 'lms.live.attendance.adjusted')->first();
        $this->assertNotNull($log);
        $this->assertSame((string) $attendance->getKey(), (string) $log->subject_id);
        $this->assertSame('Attended in person', $log->properties['note'] ?? null);
    }
}
