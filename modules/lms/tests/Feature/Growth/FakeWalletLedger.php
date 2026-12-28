<?php

namespace Modules\Lms\Tests\Feature\Growth;

use Carbon\CarbonInterface;
use Modules\Lms\Contracts\WalletLedger;

class FakeWalletLedger implements WalletLedger
{
    /** @var list<array<string, mixed>> */
    public array $credits = [];

    /** @var list<array<string, mixed>> */
    public array $debits = [];

    /** @var list<array<string, mixed>> */
    public array $availableCredits = [];

    public function creditPending(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null,
        ?CarbonInterface $availableAt = null
    ): void {
        $this->credits[] = [
            'user_id' => $userId,
            'kind' => $kind,
            'amount' => $amount,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
            'available_at' => $availableAt,
        ];
    }

    public function creditAvailable(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null
    ): void {
        $this->availableCredits[] = [
            'user_id' => $userId,
            'kind' => $kind,
            'amount' => $amount,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
        ];
    }

    public function debit(
        string $userId,
        string $kind,
        int $amount,
        string $referenceType,
        string $referenceId,
        ?string $description = null
    ): void {
        $this->debits[] = [
            'user_id' => $userId,
            'kind' => $kind,
            'amount' => $amount,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
        ];
    }
}
