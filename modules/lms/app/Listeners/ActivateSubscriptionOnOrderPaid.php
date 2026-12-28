<?php

namespace Modules\Lms\Listeners;

use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Services\Growth\SubscriptionService;

class ActivateSubscriptionOnOrderPaid
{
    public function handle(OrderPaid $event): void
    {
        app(SubscriptionService::class)->activateFromOrder($event->order);
    }
}
