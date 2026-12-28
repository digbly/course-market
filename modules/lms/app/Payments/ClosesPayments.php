<?php

namespace Modules\Lms\Payments;

use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentMethod;

/**
 * A gateway whose pending payments stay payable until they are closed.
 */
interface ClosesPayments
{
    /** Returns false when the payment may still be, or already was, paid. */
    public function close(Payment $payment, PaymentMethod $method): bool;
}
