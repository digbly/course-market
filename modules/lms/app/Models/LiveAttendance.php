<?php

namespace Modules\Lms\Models;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveAttendance extends Model
{
    use HasUuids;

    public const STATUS_REGISTERED = 'registered';

    public const STATUS_ATTENDED = 'attended';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_ABSENT = 'absent';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_REGISTERED,
        self::STATUS_ATTENDED,
        self::STATUS_PARTIAL,
        self::STATUS_ABSENT,
    ];

    protected $table = 'lms_live_attendances';

    protected $fillable = [
        'live_session_id', 'user_id', 'joined_at', 'left_at', 'duration_seconds',
        'status', 'adjusted_by', 'adjustment_note',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
        'duration_seconds' => 'integer',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(LiveSession::class, 'live_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function adjuster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }
}
