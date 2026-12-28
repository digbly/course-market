<?php

namespace Modules\Lms\Services;

use Modules\Lms\Models\Order;
use Modules\Lms\Payments\PaymentIntent;
use Modules\Lms\Payments\PaymentManager;

class PaymentService
{
    public function __construct(
        protected PaymentManager $payments
    ) {}

    public function pay(Order $order, string $returnUrl, string $cancelUrl): PaymentIntent
    {
        return $this->payments->pay($order, $returnUrl, $cancelUrl);
    }

    public function closePending(Order $order): void
    {
        $this->payments->closePending($order);
    }

    public function hasOpenPayment(Order $order): bool
    {
        return $this->payments->hasOpenPayment($order);
    }
}
