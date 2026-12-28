<?php

namespace Modules\Lms\Services\Learning;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LiveAttendance;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Support\LmsException;
use Throwable;

/**
 * Live session management, joining, attendance calculation and manual
 * attendance adjustments.
 */
class LiveService
{
    public function __construct(
        protected LearningAccess $access,
        protected ProgressService $progress,
        protected AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $instructor, array $data): LiveSession
    {
        $course = $this->ownedCourseOrFail($instructor, (string) ($data['course_id'] ?? ''));

        $session = DB::transaction(function () use ($instructor, $data, $course): LiveSession {
            $session = LiveSession::query()->create($this->payload($data, $instructor, $course->getKey()));
            $this->syncLessonLink($session, $data['lesson_id'] ?? null);

            return $session;
        });

        return $session->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(LiveSession $session, array $data): LiveSession
    {
        $oldLessonId = $session->lesson_id;

        DB::transaction(function () use ($session, $data, $oldLessonId): void {
            $session->fill($this->payload($data, null, (string) $session->course_id, true));
            $session->save();

            if ($oldLessonId !== null && $oldLessonId !== $session->lesson_id) {
                Lesson::query()
                    ->where('id', $oldLessonId)
                    ->where('live_session_id', $session->getKey())
                    ->update(['live_session_id' => null, 'updated_at' => now()]);
            }

            $this->syncLessonLink($session, $session->lesson_id);
        });

        return $session->fresh();
    }

    public function delete(LiveSession $session): void
    {
        DB::transaction(function () use ($session): void {
            Lesson::query()
                ->where('live_session_id', $session->getKey())
                ->update(['live_session_id' => null, 'updated_at' => now()]);

            $session->delete();
        });
    }

    /**
     * @return array{attendance: LiveAttendance, join_url: string}
     */
    public function join(User $user, LiveSession $session): array
    {
        if (! $this->access->isEnrolled($user, $session->course_id) && ! $this->access->ownsCourse($user, $session->course_id)) {
            throw new LmsException(__('lms_learning.errors.not_enrolled'));
        }

        if (! $session->isJoinable()) {
            throw new LmsException(__('lms_learning.errors.live_not_open'));
        }

        $joinUrl = trim((string) ($session->join_url ?? ''));

        if ($joinUrl === '') {
            throw new LmsException(__('lms_learning.errors.live_no_url'));
        }

        $attendance = LiveAttendance::query()->firstOrNew([
            'live_session_id' => (string) $session->getKey(),
            'user_id' => (string) $user->getKey(),
        ]);

        if ($attendance->exists && $attendance->joined_at !== null && $attendance->left_at === null) {
            // Already in the room; keep the original join timestamp.
        } else {
            if ($attendance->exists && $attendance->joined_at !== null && $attendance->left_at !== null) {
                $attendance->duration_seconds = (int) $attendance->duration_seconds
                    + max(0, (int) $attendance->joined_at->diffInSeconds($attendance->left_at));
            }

            $attendance->joined_at = now();
            $attendance->left_at = null;
            $attendance->status = LiveAttendance::STATUS_REGISTERED;
            $attendance->save();
        }

        return [
            'attendance' => $attendance->fresh(),
            'join_url' => $joinUrl,
        ];
    }

    public function leave(User $user, LiveSession $session): LiveAttendance
    {
        $attendance = LiveAttendance::query()
            ->where('live_session_id', $session->getKey())
            ->where('user_id', $user->getKey())
            ->first();

        if ($attendance === null) {
            throw new LmsException(__('lms_learning.errors.not_joined'));
        }

        if ($attendance->joined_at !== null && $attendance->left_at === null) {
            $elapsed = max(0, (int) $attendance->joined_at->diffInSeconds(now()));
            $attendance->duration_seconds = (int) $attendance->duration_seconds + $elapsed;
            $attendance->left_at = now();

            if ($attendance->adjusted_by === null) {
                $attendance->status = $this->attendanceStatusFor($session, (int) $attendance->duration_seconds);
            }

            $attendance->save();
        }

        try {
            $this->progress->recalculateCourseProgress($user, $session->course);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $attendance->fresh();
    }

    /**
     * @param  array{status: string, note?: ?string, duration_seconds?: mixed}  $data
     */
    public function adjustAttendance(LiveSession $session, User $student, array $data, User $actor): LiveAttendance
    {
        if (! $this->access->isEnrolled($student, $session->course_id)) {
            // Students who completed the course may still be adjusted.
            $hasRecord = $this->access->hasEnrollmentRecord($student, $session->course_id);

            if (! $hasRecord) {
                throw new LmsException(__('lms_learning.errors.not_enrolled'));
            }
        }

        $status = (string) ($data['status'] ?? LiveAttendance::STATUS_REGISTERED);

        if (! in_array($status, LiveAttendance::statuses(), true)) {
            throw new LmsException(__('lms_learning.errors.invalid_state'));
        }

        $attendance = LiveAttendance::query()->firstOrNew([
            'live_session_id' => (string) $session->getKey(),
            'user_id' => (string) $student->getKey(),
        ]);

        $oldStatus = $attendance->exists ? $attendance->status : null;

        $attendance->status = $status;

        if (array_key_exists('duration_seconds', $data) && $data['duration_seconds'] !== null && $data['duration_seconds'] !== '' && is_numeric($data['duration_seconds'])) {
            $attendance->duration_seconds = max(0, (int) $data['duration_seconds']);
        }

        $attendance->adjusted_by = (string) $actor->getKey();
        $attendance->adjustment_note = isset($data['note']) ? trim((string) $data['note']) : null;
        $attendance->save();

        try {
            $this->audit->log(
                'lms.live.attendance.adjusted',
                $attendance,
                'Live attendance adjusted for session '.$session->title,
                [
                    'live_session_id' => (string) $session->getKey(),
                    'student_id' => (string) $student->getKey(),
                    'from' => $oldStatus,
                    'to' => $status,
                    'note' => $attendance->adjustment_note,
                ],
                (string) $actor->getKey()
            );
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            $this->progress->recalculateCourseProgress($student, $session->course);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $attendance->fresh();
    }

    public function attendanceStatusFor(LiveSession $session, int $durationSeconds): string
    {
        $totalSeconds = $this->sessionDurationSeconds($session);

        if ($durationSeconds <= 0) {
            return LiveAttendance::STATUS_ABSENT;
        }

        $thresholdSeconds = $totalSeconds * ($this->thresholdPercent($session) / 100);

        if ($durationSeconds >= $thresholdSeconds) {
            return LiveAttendance::STATUS_ATTENDED;
        }

        return LiveAttendance::STATUS_PARTIAL;
    }

    /**
     * Recording links are only exposed to enrolled students once the session
     * has completed.
     */
    public function recordingUrlFor(User $user, LiveSession $session): ?string
    {
        if ($session->status !== LiveSession::STATUS_COMPLETED) {
            return null;
        }

        if (! $this->access->isEnrolled($user, $session->course_id)) {
            return null;
        }

        $url = trim((string) ($session->recording_url ?? ''));

        return $url !== '' ? $url : null;
    }

    public function attendanceFor(LiveSession $session, string $userId): ?LiveAttendance
    {
        return LiveAttendance::query()
            ->where('live_session_id', $session->getKey())
            ->where('user_id', $userId)
            ->first();
    }

    protected function ownedCourseOrFail(User $instructor, string $courseId): Course
    {
        if (! $this->access->ownsCourse($instructor, $courseId)) {
            throw new LmsException(__('lms_learning.errors.forbidden'));
        }

        $course = Course::query()->find($courseId);

        if ($course === null) {
            throw new LmsException(__('lms_learning.errors.not_found'));
        }

        return $course;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function payload(array $data, ?User $instructor, string $courseId, bool $isUpdate = false): array
    {
        $provider = trim((string) ($data['provider'] ?? ''));

        if ($provider === '') {
            $provider = 'external';
        }

        $payload = [
            'course_id' => $courseId,
            'title' => (string) ($data['title'] ?? ''),
            'description' => filled($data['description'] ?? null) ? (string) $data['description'] : null,
            'provider' => $provider,
            'join_url' => filled($data['join_url'] ?? null) ? trim((string) $data['join_url']) : null,
            'recording_url' => filled($data['recording_url'] ?? null) ? trim((string) $data['recording_url']) : null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'join_opens_minutes' => (int) ($data['join_opens_minutes'] ?? 15),
            'attendance_threshold_percent' => (int) ($data['attendance_threshold_percent'] ?? 70),
            'status' => (string) ($data['status'] ?? LiveSession::STATUS_SCHEDULED),
            'lesson_id' => filled($data['lesson_id'] ?? null) ? (string) $data['lesson_id'] : null,
        ];

        if ($instructor !== null) {
            $payload['instructor_id'] = (string) $instructor->getKey();
        }

        if (! $isUpdate && $instructor === null) {
            $payload['instructor_id'] = isset($data['instructor_id']) ? (string) $data['instructor_id'] : null;
        }

        return $payload;
    }

    protected function syncLessonLink(LiveSession $session, mixed $lessonId): void
    {
        if ($lessonId === null || $lessonId === '') {
            return;
        }

        Lesson::query()
            ->where('id', (string) $lessonId)
            ->where('course_id', $session->course_id)
            ->where('type', Lesson::TYPE_LIVE)
            ->update([
                'live_session_id' => (string) $session->getKey(),
                'updated_at' => now(),
            ]);
    }

    protected function sessionDurationSeconds(LiveSession $session): int
    {
        if ($session->starts_at === null || $session->ends_at === null) {
            return 1;
        }

        return max(1, (int) $session->starts_at->diffInSeconds($session->ends_at));
    }

    protected function thresholdPercent(LiveSession $session): int
    {
        return max(0, min(100, (int) ($session->attendance_threshold_percent ?? 70)));
    }
}
