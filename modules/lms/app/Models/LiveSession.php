<?php

namespace Modules\Lms\Models;

use Carbon\Carbon;
use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiveSession extends Model
{
    use HasUuids;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_LIVE = 'live';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_LIVE,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    protected $table = 'lms_live_sessions';

    protected $fillable = [
        'course_id', 'lesson_id', 'instructor_id', 'title', 'description',
        'provider', 'join_url', 'recording_url', 'starts_at', 'ends_at',
        'join_opens_minutes', 'attendance_threshold_percent', 'status',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'join_opens_minutes' => 'integer',
        'attendance_threshold_percent' => 'integer',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(LiveAttendance::class, 'live_session_id');
    }

    public function isJoinable(?Carbon $at = null): bool
    {
        if (! in_array($this->status, [self::STATUS_SCHEDULED, self::STATUS_LIVE], true)) {
            return false;
        }

        if ($this->starts_at === null || $this->ends_at === null) {
            return false;
        }

        $at ??= now();
        $opensAt = $this->starts_at->copy()->subMinutes((int) ($this->join_opens_minutes ?? 0));

        return $at->greaterThanOrEqualTo($opensAt) && $at->lessThanOrEqualTo($this->ends_at);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_LIVE])
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at');
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }
}
