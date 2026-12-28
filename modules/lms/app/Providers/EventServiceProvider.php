<?php

namespace Modules\Lms\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Lms\Console\ProcessSubscriptions;
use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Events\RefundCompleted;
use Modules\Lms\Listeners\ActivateSubscriptionOnOrderPaid;
use Modules\Lms\Listeners\RecordAffiliateConversionOnOrderPaid;
use Modules\Lms\Listeners\ReverseAffiliateOnRefundCompleted;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Event listeners registered by the LMS domains. Only the growth domain
     * needs listeners: subscription activation and affiliate conversion are
     * triggered from commerce order/refund events.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        OrderPaid::class => [
            ActivateSubscriptionOnOrderPaid::class,
            RecordAffiliateConversionOnOrderPaid::class,
        ],
        RefundCompleted::class => [
            ReverseAffiliateOnRefundCompleted::class,
        ],
    ];

    protected static $shouldDiscoverEvents = false;

    public function register(): void
    {
        parent::register();

        $this->commands([ProcessSubscriptions::class]);
    }
}
