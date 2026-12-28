<?php

namespace Modules\Lms\Contracts;

use Carbon\CarbonInterface;

/**
 * Immutable wallet ledger contract. Implemented by the commerce domain and
 * used by affiliate/commission flows to credit instructor and affiliate
 * balances.
 */
interface WalletLedger
{
    /**
     * Credit the pending bucket. When $availableAt is reached the amount is
     * released to the available bucket by the scheduled release command.
     */
    public function creditPending(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null,
        ?CarbonInterface $availableAt = null
    ): void;

    /**
     * Credit the available bucket immediately.
     */
    public function creditAvailable(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null
    ): void;

    /**
     * Claw back a previously credited amount (refund/reversal). Reduces pending
     * funds first, then available; a negative available balance is allowed and
     * simply blocks new payout requests.
     */
    public function debit(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null
    ): void;
}
