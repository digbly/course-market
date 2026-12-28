<?php

namespace Modules\Lms\Console;

use Illuminate\Console\Command;
use Modules\Lms\Services\WalletService;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;

class ReleasePendingFunds extends Command
{
    protected $signature = 'lms:release-pending-funds';

    protected $description = 'Release due pending wallet funds into available balances';

    public function handle(WalletService $wallets): int
    {
        $released = $wallets->releaseDuePending();

        $this->info('Released '.Money::format($released, Currency::base()).' from pending funds.');

        return self::SUCCESS;
    }
}
