<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasUuids;

    public const KIND_INSTRUCTOR = 'instructor';

    public const KIND_AFFILIATE = 'affiliate';

    public const KINDS = [
        self::KIND_INSTRUCTOR,
        self::KIND_AFFILIATE,
    ];

    protected $table = 'lms_wallets';

    protected $fillable = [
        'user_id', 'kind',
        'pending_balance', 'available_balance', 'reserved_balance', 'paid_balance',
    ];

    protected $casts = [
        'pending_balance' => 'integer',
        'available_balance' => 'integer',
        'reserved_balance' => 'integer',
        'paid_balance' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'wallet_id');
    }

    public function isSufficient(int $amount): bool
    {
        return (int) $this->available_balance >= $amount;
    }
}
