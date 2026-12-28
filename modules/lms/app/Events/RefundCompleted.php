<?php

namespace Modules\Lms\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Lms\Models\Refund;

class RefundCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(public Refund $refund) {}
}
