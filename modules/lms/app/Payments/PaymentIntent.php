<?php

namespace Modules\Lms\Payments;

/**
 * What the customer has to do next: follow a URL or read instructions.
 */
final class PaymentIntent
{
    public function __construct(
        public readonly ?string $redirectUrl = null,
        public readonly ?string $instructions = null
    ) {}
}
