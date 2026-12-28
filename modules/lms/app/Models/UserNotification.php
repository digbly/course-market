<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotification extends Model
{
    use HasUuids;

    public const GROUP_ACCOUNT = 'account';

    public const GROUP_LEARNING = 'learning';

    public const GROUP_COMMERCE = 'commerce';

    public const GROUP_INSTRUCTOR = 'instructor';

    public const GROUP_MARKETING = 'marketing';

    public const GROUP_COMMUNITY = 'community';

    public const GROUP_SYSTEM = 'system';

    protected $table = 'lms_notifications';

    protected $fillable = [
        'user_id', 'group', 'event', 'title', 'body', 'url', 'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    /**
     * @return list<string>
     */
    public static function groups(): array
    {
        return [
            self::GROUP_ACCOUNT,
            self::GROUP_LEARNING,
            self::GROUP_COMMERCE,
            self::GROUP_INSTRUCTOR,
            self::GROUP_MARKETING,
            self::GROUP_COMMUNITY,
            self::GROUP_SYSTEM,
        ];
    }
}
