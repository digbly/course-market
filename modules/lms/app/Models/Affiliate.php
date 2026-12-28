<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Affiliate extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    protected $table = 'lms_affiliates';

    protected $fillable = [
        'user_id', 'status', 'referral_code', 'commission_rate', 'cookie_days',
        'approved_at', 'rejection_reason',
    ];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'cookie_days' => 'integer',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AffiliateClick::class, 'affiliate_id');
    }

    public function conversions(): HasMany
    {
        return $this->hasMany(AffiliateConversion::class, 'affiliate_id');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function effectiveRate(): float
    {
        if ($this->commission_rate !== null) {
            return (float) $this->commission_rate;
        }

        return (float) setting('lms_affiliate_commission_rate', 10);
    }

    public function effectiveCookieDays(): int
    {
        if ($this->cookie_days !== null) {
            return (int) $this->cookie_days;
        }

        return (int) setting('lms_affiliate_cookie_days', 30);
    }

    public function referralUrl(): string
    {
        return home_url('r/'.$this->referral_code);
    }
}
