<?php

namespace Modules\Lms\Models;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use HasUuids;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_REVOKED = 'revoked';

    public const SOURCE_ORDER = 'order';

    public const SOURCE_BUNDLE = 'bundle';

    public const SOURCE_SUBSCRIPTION = 'subscription';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_GIFT = 'gift';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_COMPLETED,
        self::STATUS_EXPIRED,
        self::STATUS_SUSPENDED,
        self::STATUS_REVOKED,
    ];

    /** @var list<string> */
    public const SOURCES = [
        self::SOURCE_ORDER,
        self::SOURCE_BUNDLE,
        self::SOURCE_SUBSCRIPTION,
        self::SOURCE_ADMIN,
        self::SOURCE_GIFT,
    ];

    protected $table = 'lms_enrollments';

    protected $fillable = [
        'user_id', 'course_id', 'source', 'source_id', 'status',
        'granted_at', 'expires_at', 'revoked_at',
    ];

    protected $casts = [
        'granted_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function scopeForUserCourse(Builder $query, string $userId, string $courseId): Builder
    {
        return $query->where('user_id', $userId)->where('course_id', $courseId);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED
            || ($this->expires_at !== null && $this->expires_at->isPast());
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }
}
