<?php

namespace Modules\Lms\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Lms\Models\Order;
use Modules\Lms\Payments\PaymentManager;
use Modules\Lms\Services\CommerceException;

class ChangeOrderStatus
{
    /** @var array<string, list<string>> */
    public const TRANSITIONS = [
        Order::STATUS_PENDING => [Order::STATUS_PROCESSING, Order::STATUS_PAID, Order::STATUS_CANCELLED, Order::STATUS_FAILED],
        Order::STATUS_PROCESSING => [Order::STATUS_PAID, Order::STATUS_CANCELLED, Order::STATUS_FAILED],
        Order::STATUS_FAILED => [Order::STATUS_PENDING, Order::STATUS_CANCELLED],
        Order::STATUS_PAID => [Order::STATUS_PARTIALLY_REFUNDED, Order::STATUS_REFUNDED],
        Order::STATUS_PARTIALLY_REFUNDED => [Order::STATUS_REFUNDED],
        Order::STATUS_CANCELLED => [],
        Order::STATUS_REFUNDED => [],
    ];

    public function __construct(
        protected PaymentManager $payments
    ) {}

    public static function canTransition(string $from, string $to): bool
    {
        if (! in_array($to, Order::STATUSES, true)) {
            return false;
        }

        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function handle(Order $order, string $status, ?string $actorId = null, ?string $note = null): Order
    {
        $cancelled = false;

        $updated = DB::transaction(function () use ($order, $status, &$cancelled): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ($locked->status === $status || ! self::canTransition((string) $locked->status, $status)) {
                throw CommerceException::make('status_transition');
            }

            $locked->status = $status;

            if ($status === Order::STATUS_CANCELLED) {
                $locked->cancelled_at = now();
                $cancelled = true;
            }

            $locked->save();

            return $locked;
        });

        if ($cancelled) {
            $this->payments->closePending($updated);
        }

        return $updated->fresh();
    }
}
