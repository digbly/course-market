<?php

namespace Modules\Lms\Actions;

use Modules\Lms\Models\Refund;
use Modules\Lms\Services\RefundService;

class ProcessRefund
{
    public function __construct(
        protected RefundService $refunds
    ) {}

    public function handle(Refund $refund, ?string $actorId = null, ?string $note = null): Refund
    {
        return $this->refunds->process($refund, $actorId, $note);
    }
}
