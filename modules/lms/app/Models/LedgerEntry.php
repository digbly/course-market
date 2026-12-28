<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only wallet ledger. Entries may never be updated or deleted through
 * the model; corrections are recorded as compensating entries.
 */
class LedgerEntry extends Model
{
    use HasUuids;

    public const BUCKET_PENDING = 'pending';

    public const BUCKET_AVAILABLE = 'available';

    public const BUCKET_RESERVED = 'reserved';

    public const BUCKET_PAID = 'paid';

    public const BUCKETS = [
        self::BUCKET_PENDING,
        self::BUCKET_AVAILABLE,
        self::BUCKET_RESERVED,
        self::BUCKET_PAID,
    ];

    protected $table = 'lms_ledger_entries';

    protected $fillable = [
        'wallet_id', 'type', 'bucket', 'amount', 'available_at', 'released_at',
        'reference_type', 'reference_id', 'description', 'actor_id',
    ];

    protected $casts = [
        'amount' => 'integer',
        'available_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Ledger entries are immutable and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Ledger entries are immutable and cannot be deleted.');
        });
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'wallet_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'actor_id');
    }

    public function scopeOfBucket(Builder $query, string $bucket): Builder
    {
        return $query->where('bucket', $bucket);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeForWallet(Builder $query, string $walletId): Builder
    {
        return $query->where('wallet_id', $walletId);
    }

    public function scopeUnreleased(Builder $query): Builder
    {
        return $query->whereNull('released_at');
    }
}
