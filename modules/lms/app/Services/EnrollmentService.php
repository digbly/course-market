<?php

namespace Modules\Lms\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Models\Enrollment;

class EnrollmentService implements EnrollmentAccess
{
    public function grant(
        string $userId,
        string $courseId,
        string $source,
        ?string $sourceId = null,
        ?CarbonInterface $expiresAt = null
    ): void {
        DB::transaction(function () use ($userId, $courseId, $source, $sourceId, $expiresAt): void {
            $now = now();

            $existing = Enrollment::query()
                ->forUserCourse($userId, $courseId)
                ->where('source', $source)
                ->where(function ($query) use ($sourceId): void {
                    if ($sourceId === null) {
                        $query->whereNull('source_id');
                    } else {
                        $query->where('source_id', $sourceId);
                    }
                })
                ->lockForUpdate()
                ->first();

            $wasActive = $existing !== null
                && $existing->status === Enrollment::STATUS_ACTIVE
                && ($existing->expires_at === null || $existing->expires_at->isFuture());

            if ($existing !== null) {
                $attributes = [
                    'status' => Enrollment::STATUS_ACTIVE,
                    'expires_at' => $expiresAt,
                    'revoked_at' => null,
                ];

                if (! $wasActive) {
                    $attributes['granted_at'] = $now;
                }

                $existing->fill($attributes);
                $existing->save();
            } else {
                Enrollment::query()->create([
                    'user_id' => $userId,
                    'course_id' => $courseId,
                    'source' => $source,
                    'source_id' => $sourceId,
                    'status' => Enrollment::STATUS_ACTIVE,
                    'granted_at' => $now,
                    'expires_at' => $expiresAt,
                    'revoked_at' => null,
                ]);
            }

            if (! $wasActive) {
                $this->incrementCourseEnrollmentCount($courseId);
            }
        });
    }

    public function revoke(
        string $userId,
        string $courseId,
        ?string $source = null,
        ?string $sourceId = null
    ): void {
        $now = now();

        Enrollment::query()
            ->forUserCourse($userId, $courseId)
            ->where('status', Enrollment::STATUS_ACTIVE)
            ->when($source !== null, fn ($query) => $query->where('source', $source))
            ->when($sourceId !== null, fn ($query) => $query->where('source_id', $sourceId))
            ->update([
                'status' => Enrollment::STATUS_REVOKED,
                'revoked_at' => $now,
                'updated_at' => $now,
            ]);
    }

    public function hasAccess(string $userId, string $courseId): bool
    {
        return Enrollment::query()
            ->forUserCourse($userId, $courseId)
            ->active()
            ->exists();
    }

    public function activeGrantFor(string $userId, string $courseId): ?Enrollment
    {
        return Enrollment::query()
            ->forUserCourse($userId, $courseId)
            ->active()
            ->orderByDesc('granted_at')
            ->first();
    }

    protected function incrementCourseEnrollmentCount(string $courseId): void
    {
        if (! Schema::hasTable('lms_courses') || ! Schema::hasColumn('lms_courses', 'enrollment_count')) {
            return;
        }

        DB::table('lms_courses')
            ->where('id', $courseId)
            ->increment('enrollment_count');
    }
}
