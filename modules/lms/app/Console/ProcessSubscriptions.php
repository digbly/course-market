<?php

namespace Modules\Lms\Console;

use Illuminate\Console\Command;
use Modules\Lms\Services\Growth\SubscriptionService;

class ProcessSubscriptions extends Command
{
    protected $signature = 'lms:process-subscriptions';

    protected $description = 'Send subscription renewal reminders, mark grace periods past due and expire ended subscriptions';

    public function handle(SubscriptionService $subscriptions): int
    {
        $stats = $subscriptions->process();

        $this->info(sprintf(
            'Subscriptions processed: %d reminder(s), %d past due, %d expired.',
            $stats['reminders'],
            $stats['past_due'],
            $stats['expired']
        ));

        return self::SUCCESS;
    }
}
