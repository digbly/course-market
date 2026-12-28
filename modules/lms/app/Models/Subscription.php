<?php

namespace Modules\Lms\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAST_DUE = 'past_due';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    protected $table = 'lms_subscriptions';

    protected $fillable = [
        'user_id', 'plan_id', 'status', 'gateway', 'gateway_subscription_id',
        'current_period_start', 'current_period_end', 'cancel_at_period_end',
        'cancelled_at', 'started_at', 'ends_at', 'metadata',
    ];

    protected $casts = [
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'cancel_at_period_end' => 'boolean',
        'cancelled_at' => 'datetime',
        'started_at' => 'datetime',
        'ends_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function activeOnDate(?CarbonInterface $date = null): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        $date ??= now();

        if ($this->current_period_end === null) {
            return true;
        }

        return $this->current_period_end->gt($date);
    }

    public function isCurrent(): bool
    {
        return $this->activeOnDate();
    }

    public function daysRemaining(): int
    {
        $end = $this->current_period_end ?? $this->ends_at;

        if ($end === null) {
            return 0;
        }

        $seconds = $end->getTimestamp() - now()->getTimestamp();

        return $seconds > 0 ? (int) ceil($seconds / 86400) : 0;
    }
}
