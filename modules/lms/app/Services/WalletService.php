<?php

namespace Modules\Lms\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Contracts\WalletLedger;
use Modules\Lms\Models\LedgerEntry;
use Modules\Lms\Models\Wallet;

/**
 * Append-only wallet ledger implementation for instructor and affiliate
 * balances. All amounts are base-currency minor units.
 */
class WalletService implements WalletLedger
{
    public function walletFor(string $userId, string $kind = Wallet::KIND_INSTRUCTOR): Wallet
    {
        $wallet = Wallet::query()->firstOrCreate(
            ['user_id' => $userId, 'kind' => $kind],
            ['pending_balance' => 0, 'available_balance' => 0, 'reserved_balance' => 0, 'paid_balance' => 0]
        );

        return $wallet;
    }

    public function creditPending(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null,
        ?CarbonInterface $availableAt = null
    ): void {
        $amount = max(0, $amount);

        if ($amount === 0) {
            return;
        }

        DB::transaction(function () use ($userId, $kind, $amount, $referenceType, $referenceId, $description, $availableAt): void {
            $wallet = $this->lockWallet($userId, $kind);

            $this->entry($wallet, [
                'type' => 'credit_pending',
                'bucket' => LedgerEntry::BUCKET_PENDING,
                'amount' => $amount,
                'available_at' => $availableAt ?? now(),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);

            $wallet->pending_balance += $amount;
            $wallet->save();
        });
    }

    public function creditAvailable(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null
    ): void {
        $amount = max(0, $amount);

        if ($amount === 0) {
            return;
        }

        DB::transaction(function () use ($userId, $kind, $amount, $referenceType, $referenceId, $description): void {
            $wallet = $this->lockWallet($userId, $kind);

            $this->entry($wallet, [
                'type' => 'credit_available',
                'bucket' => LedgerEntry::BUCKET_AVAILABLE,
                'amount' => $amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);

            $wallet->available_balance += $amount;
            $wallet->save();
        });
    }

    public function debit(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null
    ): void {
        $amount = max(0, $amount);

        if ($amount === 0) {
            return;
        }

        DB::transaction(function () use ($userId, $kind, $amount, $referenceType, $referenceId, $description): void {
            $wallet = $this->lockWallet($userId, $kind);

            $fromPending = min(max(0, $wallet->pending_balance), $amount);
            $fromAvailable = $amount - $fromPending;

            if ($fromPending > 0) {
                $this->entry($wallet, [
                    'type' => 'debit',
                    'bucket' => LedgerEntry::BUCKET_PENDING,
                    'amount' => -$fromPending,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'description' => $description,
                ]);
            }

            if ($fromAvailable > 0) {
                $this->entry($wallet, [
                    'type' => 'debit',
                    'bucket' => LedgerEntry::BUCKET_AVAILABLE,
                    'amount' => -$fromAvailable,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'description' => $description,
                ]);
            }

            $wallet->pending_balance -= $fromPending;
            // A negative available balance is allowed and blocks new payouts.
            $wallet->available_balance -= $fromAvailable;
            $wallet->save();
        });
    }

    /**
     * Move available funds into the reserved bucket for a payout request.
     */
    public function reserve(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null
    ): void {
        if ($amount <= 0) {
            throw CommerceException::make('amount_invalid');
        }

        DB::transaction(function () use ($userId, $kind, $amount, $referenceType, $referenceId, $description): void {
            $wallet = $this->lockWallet($userId, $kind);

            if ($wallet->available_balance < $amount) {
                throw CommerceException::make('insufficient_balance');
            }

            $this->entry($wallet, [
                'type' => 'payout_reserved',
                'bucket' => LedgerEntry::BUCKET_AVAILABLE,
                'amount' => -$amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);

            $this->entry($wallet, [
                'type' => 'payout_reserved',
                'bucket' => LedgerEntry::BUCKET_RESERVED,
                'amount' => $amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);

            $wallet->available_balance -= $amount;
            $wallet->reserved_balance += $amount;
            $wallet->save();
        });
    }

    /**
     * Return reserved funds to available (rejected/cancelled/failed payout).
     */
    public function releaseReserve(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null
    ): void {
        $amount = max(0, $amount);

        if ($amount === 0) {
            return;
        }

        DB::transaction(function () use ($userId, $kind, $amount, $referenceType, $referenceId, $description): void {
            $wallet = $this->lockWallet($userId, $kind);

            $amount = min($amount, max(0, $wallet->reserved_balance));

            if ($amount === 0) {
                return;
            }

            $this->entry($wallet, [
                'type' => 'payout_released',
                'bucket' => LedgerEntry::BUCKET_RESERVED,
                'amount' => -$amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);

            $this->entry($wallet, [
                'type' => 'payout_released',
                'bucket' => LedgerEntry::BUCKET_AVAILABLE,
                'amount' => $amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);

            $wallet->reserved_balance -= $amount;
            $wallet->available_balance += $amount;
            $wallet->save();
        });
    }

    /**
     * Convert reserved funds into paid funds once a payout was sent.
     */
    public function markPaid(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null
    ): void {
        $amount = max(0, $amount);

        if ($amount === 0) {
            return;
        }

        DB::transaction(function () use ($userId, $kind, $amount, $referenceType, $referenceId, $description): void {
            $wallet = $this->lockWallet($userId, $kind);

            $amount = min($amount, max(0, $wallet->reserved_balance));

            if ($amount === 0) {
                return;
            }

            $this->entry($wallet, [
                'type' => 'payout_paid',
                'bucket' => LedgerEntry::BUCKET_RESERVED,
                'amount' => -$amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);

            $this->entry($wallet, [
                'type' => 'payout_paid',
                'bucket' => LedgerEntry::BUCKET_PAID,
                'amount' => $amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
            ]);

            $wallet->reserved_balance -= $amount;
            $wallet->paid_balance += $amount;
            $wallet->save();
        });
    }

    /**
     * Release every due pending credit into the available bucket. Returns the
     * total amount released.
     */
    public function releaseDuePending(?CarbonInterface $now = null): int
    {
        $now ??= now();
        $releasedTotal = 0;

        $entries = LedgerEntry::query()
            ->where('bucket', LedgerEntry::BUCKET_PENDING)
            ->where('amount', '>', 0)
            ->whereNull('released_at')
            ->where(fn ($query) => $query->whereNull('available_at')->orWhere('available_at', '<=', $now))
            ->orderBy('available_at')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($entries as $entry) {
            $wallet = Wallet::query()->find($entry->wallet_id);

            if (! $wallet) {
                continue;
            }

            $release = DB::transaction(function () use ($entry, $wallet): int {
                $locked = Wallet::query()->lockForUpdate()->findOrFail($wallet->getKey());

                $fresh = LedgerEntry::query()->find($entry->getKey());

                if (! $fresh || $fresh->released_at !== null) {
                    return 0;
                }

                $releaseAmount = min((int) $fresh->amount, max(0, (int) $locked->pending_balance));

                if ($releaseAmount > 0) {
                    $this->entry($locked, [
                        'type' => 'release_pending',
                        'bucket' => LedgerEntry::BUCKET_PENDING,
                        'amount' => -$releaseAmount,
                        'reference_type' => 'ledger_entry',
                        'reference_id' => (string) $fresh->getKey(),
                        'description' => $fresh->description,
                    ]);

                    $this->entry($locked, [
                        'type' => 'release_pending',
                        'bucket' => LedgerEntry::BUCKET_AVAILABLE,
                        'amount' => $releaseAmount,
                        'reference_type' => 'ledger_entry',
                        'reference_id' => (string) $fresh->getKey(),
                        'description' => $fresh->description,
                    ]);

                    $locked->pending_balance -= $releaseAmount;
                    $locked->available_balance += $releaseAmount;
                    $locked->save();
                }

                // The immutability guard protects amounts; the release marker is
                // bookkeeping metadata and is written through the query builder.
                DB::table('lms_ledger_entries')
                    ->where('id', $fresh->getKey())
                    ->update(['released_at' => now(), 'updated_at' => now()]);

                return $releaseAmount;
            });

            $releasedTotal += $release;
        }

        return $releasedTotal;
    }

    protected function lockWallet(string $userId, string $kind): Wallet
    {
        $wallet = $this->walletFor($userId, $kind);

        return Wallet::query()->lockForUpdate()->findOrFail($wallet->getKey());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function entry(Wallet $wallet, array $attributes): LedgerEntry
    {
        return LedgerEntry::query()->create(array_merge([
            'wallet_id' => $wallet->id,
        ], $attributes));
    }
}
