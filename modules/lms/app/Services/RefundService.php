<?php

namespace Modules\Lms\Services;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Events\RefundCompleted;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\Refund;
use Modules\Lms\Models\RefundHistory;
use Modules\Lms\Models\RefundItem;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Payments\PaymentManager;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;
use Throwable;

class RefundService
{
    /** Statuses that still hold money against the order. */
    public const BOOKED_STATUSES = [
        Refund::STATUS_REQUESTED,
        Refund::STATUS_UNDER_REVIEW,
        Refund::STATUS_APPROVED,
        Refund::STATUS_PROCESSING,
        Refund::STATUS_COMPLETED,
    ];

    /** @var array<string, list<string>> */
    public const TRANSITIONS = [
        Refund::STATUS_REQUESTED => [Refund::STATUS_UNDER_REVIEW, Refund::STATUS_APPROVED, Refund::STATUS_REJECTED],
        Refund::STATUS_UNDER_REVIEW => [Refund::STATUS_APPROVED, Refund::STATUS_REJECTED],
        Refund::STATUS_APPROVED => [Refund::STATUS_PROCESSING, Refund::STATUS_REJECTED],
        Refund::STATUS_PROCESSING => [Refund::STATUS_COMPLETED, Refund::STATUS_FAILED],
        Refund::STATUS_FAILED => [Refund::STATUS_PROCESSING],
        Refund::STATUS_COMPLETED => [],
        Refund::STATUS_REJECTED => [],
    ];

    public function __construct(
        protected PaymentManager $payments,
        protected WalletService $wallets,
        protected NotificationService $notifications,
        protected AuditLogger $audit
    ) {}

    /**
     * Create a refund request for the student's own paid order.
     *
     * @param  array{reason?: ?string, items?: array<int, string>|null, amount?: string|int|float|null}  $data
     */
    public function request(User $user, Order $order, array $data): Refund
    {
        if ((string) $order->user_id !== (string) $user->getAuthIdentifier()) {
            throw CommerceException::make('forbidden');
        }

        if (! $order->isRefundable()) {
            throw CommerceException::make('order_not_refundable');
        }

        $windowDays = (int) setting('lms_refund_window_days', config('lms.commission.refund_window_days', 30));

        if ($windowDays > 0 && $order->paid_at !== null && $order->paid_at->copy()->addDays($windowDays)->isPast()) {
            throw CommerceException::make('refund_window_expired');
        }

        $reason = trim((string) ($data['reason'] ?? ''));

        if ($reason === '') {
            throw CommerceException::make('refund_reason_required');
        }

        $order = Order::query()->with('items')->findOrFail($order->getKey());
        $booked = $this->booked($order);
        $remaining = max(0, (int) $order->total - $booked['amount']);

        if ($remaining <= 0) {
            throw CommerceException::make('refund_exceeds_total');
        }

        $items = array_values(array_filter((array) ($data['items'] ?? []), fn ($id) => filled($id)));
        $orderItems = $order->items->keyBy('id');
        $selected = [];

        foreach ($items as $itemId) {
            $orderItem = $orderItems->get((string) $itemId);

            if (! $orderItem) {
                throw CommerceException::make('refund_item_invalid');
            }

            $alreadyBookedItems = $this->bookedItemAmount((string) $orderItem->id);
            $itemRemaining = max(0, $this->itemNetPresentment($orderItem) - $alreadyBookedItems);

            if ($itemRemaining <= 0) {
                throw CommerceException::make('refund_item_invalid');
            }

            $selected[(string) $orderItem->id] = ['item' => $orderItem, 'remaining' => $itemRemaining];
        }

        $amountInput = $data['amount'] ?? null;
        $hasAmount = $amountInput !== null && trim((string) $amountInput) !== '';
        $selectedTotal = array_sum(array_column($selected, 'remaining'));

        if (! $hasAmount && $selected === []) {
            throw CommerceException::make('refund_amount_invalid');
        }

        if ($hasAmount) {
            try {
                $amount = Money::toMinor(trim((string) $amountInput), (string) $order->currency);
            } catch (Throwable) {
                throw CommerceException::make('refund_amount_invalid');
            }

            if ($amount <= 0) {
                throw CommerceException::make('refund_amount_invalid');
            }

            if ($selected !== [] && $amount > $selectedTotal) {
                throw CommerceException::make('refund_exceeds_total');
            }

            if ($selected === [] && $amount > $remaining) {
                throw CommerceException::make('refund_exceeds_total');
            }
        } else {
            $amount = $selectedTotal;

            if ($amount > $remaining) {
                throw CommerceException::make('refund_exceeds_total');
            }
        }

        $rate = (string) ($order->exchange_rate ?: '1');
        $baseRemaining = max(0, (int) $order->base_total - $booked['base']);
        $baseAmount = Currency::convertToBaseWithRate($amount, (string) $order->currency, $rate);
        $baseAmount = min($baseAmount, $baseRemaining, (int) $order->base_total);

        if ($baseAmount <= 0 && (int) $order->base_total > 0) {
            $baseAmount = max(0, min($amount, $baseRemaining));
        }

        $allocatedItems = [];
        $itemRemainingBase = [];

        foreach ($selected as $itemId => $entry) {
            $itemRemainingBase[$itemId] = max(0, $this->itemNetBase($order, $entry['item']) - $this->bookedItemBase((string) $itemId));
        }

        $itemAmountAlloc = $this->allocate($amount, array_map(fn ($entry) => $entry['remaining'], $selected));
        $itemBaseAlloc = $this->allocate($baseAmount, $itemRemainingBase);

        foreach ($selected as $itemId => $entry) {
            $allocatedItems[] = [
                'order_item_id' => $itemId,
                'amount' => $itemAmountAlloc[$itemId] ?? 0,
                'base_amount' => $itemBaseAlloc[$itemId] ?? 0,
            ];
        }

        $refund = DB::transaction(function () use ($order, $user, $amount, $baseAmount, $reason, $allocatedItems): Refund {
            $refund = Refund::query()->create([
                'order_id' => $order->id,
                'user_id' => $user->getAuthIdentifier(),
                'amount' => $amount,
                'base_amount' => $baseAmount,
                'currency' => $order->currency,
                'reason' => $reason,
                'status' => Refund::STATUS_REQUESTED,
                'requested_at' => now(),
            ]);

            foreach ($allocatedItems as $row) {
                $refund->items()->create($row);
            }

            $this->history($refund, null, Refund::STATUS_REQUESTED, $reason, (string) $user->getAuthIdentifier());

            return $refund->load('items');
        });

        $this->audit->log('refund.requested', $refund, 'Refund requested', [
            'number' => $refund->reference(),
            'order' => $order->number,
            'amount' => (int) $refund->amount,
            'reason' => $reason,
        ]);

        return $refund;
    }

    /**
     * Manual status transition (review/approve/reject).
     */
    public function transition(Refund $refund, string $to, ?string $actorId = null, ?string $note = null): Refund
    {
        $refund = DB::transaction(function () use ($refund, $to, $actorId, $note): Refund {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());
            $from = (string) $locked->status;

            if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
                throw CommerceException::make('status_transition');
            }

            if ($to === Refund::STATUS_REJECTED && blank($note)) {
                throw CommerceException::make('refund_note_required');
            }

            $attributes = ['status' => $to];

            if (in_array($to, [Refund::STATUS_UNDER_REVIEW, Refund::STATUS_APPROVED, Refund::STATUS_REJECTED], true)) {
                $attributes['reviewed_at'] = now();
                $attributes['reviewed_by'] = $actorId;
            }

            if (in_array($to, [Refund::STATUS_PROCESSING, Refund::STATUS_COMPLETED, Refund::STATUS_FAILED], true)) {
                $attributes['processed_at'] = now();
                $attributes['processed_by'] = $actorId;
            }

            if ($to === Refund::STATUS_COMPLETED) {
                $attributes['completed_at'] = now();
            }

            if ($note !== null) {
                $attributes['notes'] = $note;
            }

            $locked->update($attributes);

            $this->history($locked, $from, $to, $note, $actorId);

            return $locked;
        });

        $this->afterStatusChange($refund, $to, $note);

        return $refund->fresh(['items', 'order']);
    }

    /**
     * Process an approved (or previously failed) refund through the gateway and
     * complete it locally.
     */
    public function process(Refund $refund, ?string $actorId = null, ?string $note = null): Refund
    {
        $refund = $this->moveToProcessing($refund, $actorId, $note);
        $order = Order::query()->with('items')->findOrFail($refund->order_id);

        $payment = $order->payments()
            ->whereIn('status', [Payment::STATUS_SUCCEEDED, Payment::STATUS_PARTIALLY_REFUNDED])
            ->latest('created_at')
            ->first();

        $gatewayRefundId = null;
        $failure = null;

        if ($payment !== null) {
            $method = $payment->paymentMethod()->with('translations')->first()
                ?? $order->paymentMethod()->with('translations')->first();

            if (! $method) {
                $failure = 'payment_method_unavailable';
            } else {
                try {
                    $gatewayRefundId = $this->payments->refund($payment, (int) $refund->amount, $method);

                    if ($gatewayRefundId === null) {
                        $failure = 'gateway_refund_unavailable';
                    }
                } catch (Throwable $exception) {
                    report($exception);
                    $failure = 'gateway_error';
                }
            }
        } elseif ((int) $order->total > 0) {
            $failure = 'payment_not_found';
        }

        if ($failure !== null) {
            return $this->fail($refund, $actorId, CommerceException::make($failure)->getMessage());
        }

        $completed = DB::transaction(function () use ($refund, $order, $payment, $gatewayRefundId, $actorId, $note): Refund {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->getKey());
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());

            if ($locked->status !== Refund::STATUS_PROCESSING) {
                throw CommerceException::make('status_transition');
            }

            $locked->update([
                'status' => Refund::STATUS_COMPLETED,
                'gateway_refund_id' => $gatewayRefundId,
                'processed_at' => now(),
                'processed_by' => $actorId,
                'completed_at' => now(),
                'notes' => $note ?? $locked->notes,
            ]);

            $this->history($locked, Refund::STATUS_PROCESSING, Refund::STATUS_COMPLETED, $note, $actorId);

            if ($payment !== null) {
                $payment->markRefunded((int) $locked->amount);
            }

            $refundedTotal = (int) Refund::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', Refund::STATUS_COMPLETED)
                ->sum('amount');

            $lockedOrder->update([
                'status' => $refundedTotal >= (int) $lockedOrder->total
                    ? Order::STATUS_REFUNDED
                    : Order::STATUS_PARTIALLY_REFUNDED,
            ]);

            $this->reverseCommissionsAndAccess($lockedOrder, $locked);

            return $locked;
        });

        $completed = $completed->fresh(['items', 'order']);
        event(new RefundCompleted($completed));

        $this->afterStatusChange($completed, Refund::STATUS_COMPLETED, $note);

        return $completed;
    }

    /**
     * Base-currency net amount of an order item after its share of the order discount.
     */
    public function itemNetBase(Order $order, OrderItem $item): int
    {
        $basePrice = max(0, (int) $item->base_price);
        $baseSubtotal = max(0, (int) $order->base_subtotal);
        $baseDiscount = max(0, (int) $order->base_discount_total);

        if ($baseSubtotal <= 0 || $baseDiscount <= 0) {
            return $basePrice;
        }

        $share = (int) round($baseDiscount * $basePrice / $baseSubtotal);

        return max(0, $basePrice - min($share, $basePrice));
    }

    public function itemNetPresentment(OrderItem $item): int
    {
        return max(0, (int) $item->price - (int) $item->discount_amount);
    }

    /**
     * @return array{amount: int, base: int}
     */
    public function booked(Order $order): array
    {
        $row = Refund::query()
            ->where('order_id', $order->id)
            ->whereIn('status', self::BOOKED_STATUSES)
            ->selectRaw('COALESCE(SUM(amount), 0) as amount, COALESCE(SUM(base_amount), 0) as base')
            ->first();

        return [
            'amount' => (int) ($row->amount ?? 0),
            'base' => (int) ($row->base ?? 0),
        ];
    }

    protected function bookedItemAmount(string $orderItemId): int
    {
        return (int) RefundItem::query()
            ->where('order_item_id', $orderItemId)
            ->whereHas('refund', fn ($query) => $query->whereIn('status', self::BOOKED_STATUSES))
            ->sum('amount');
    }

    protected function bookedItemBase(string $orderItemId): int
    {
        return (int) RefundItem::query()
            ->where('order_item_id', $orderItemId)
            ->whereHas('refund', fn ($query) => $query->whereIn('status', self::BOOKED_STATUSES))
            ->sum('base_amount');
    }

    protected function moveToProcessing(Refund $refund, ?string $actorId, ?string $note): Refund
    {
        return DB::transaction(function () use ($refund, $actorId, $note): Refund {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());
            $from = (string) $locked->status;

            if (! in_array($from, [Refund::STATUS_APPROVED, Refund::STATUS_FAILED, Refund::STATUS_PROCESSING], true)) {
                throw CommerceException::make('status_transition');
            }

            if ($from !== Refund::STATUS_PROCESSING) {
                $locked->update([
                    'status' => Refund::STATUS_PROCESSING,
                    'processed_at' => now(),
                    'processed_by' => $actorId,
                    'notes' => $note ?? $locked->notes,
                ]);

                $this->history($locked, $from, Refund::STATUS_PROCESSING, $note, $actorId);
            }

            return $locked;
        });
    }

    protected function fail(Refund $refund, ?string $actorId, string $message): Refund
    {
        $failed = DB::transaction(function () use ($refund, $actorId, $message): Refund {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());
            $from = (string) $locked->status;

            if ($from === Refund::STATUS_PROCESSING) {
                $locked->update([
                    'status' => Refund::STATUS_FAILED,
                    'processed_at' => now(),
                    'processed_by' => $actorId,
                    'notes' => $message,
                ]);

                $this->history($locked, $from, Refund::STATUS_FAILED, $message, $actorId);
            }

            return $locked;
        });

        $failed = $failed->fresh(['items', 'order']);
        $this->afterStatusChange($failed, Refund::STATUS_FAILED, $message);

        return $failed;
    }

    protected function reverseCommissionsAndAccess(Order $order, Refund $refund): void
    {
        $access = app(EnrollmentAccess::class);

        foreach ($refund->items()->with('orderItem')->get() as $refundItem) {
            $orderItem = $refundItem->orderItem;

            if (! $orderItem || (string) $orderItem->order_id !== (string) $order->id) {
                continue;
            }

            $netBase = max(1, $this->itemNetBase($order, $orderItem));
            $previousBase = (int) RefundItem::query()
                ->where('order_item_id', $orderItem->id)
                ->whereHas('refund', fn ($query) => $query
                    ->where('status', Refund::STATUS_COMPLETED)
                    ->where('id', '!=', $refund->id))
                ->sum('base_amount');

            $currentBase = (int) $refundItem->base_amount;
            $cumulativeBase = $previousBase + $currentBase;
            $earnings = max(0, (int) $orderItem->instructor_earnings);

            if ($earnings > 0 && $orderItem->instructor_id !== null) {
                $previousReversal = (int) round($earnings * min(1, $previousBase / $netBase));
                $targetReversal = (int) round($earnings * min(1, $cumulativeBase / $netBase));
                $delta = $targetReversal - $previousReversal;

                if ($delta > 0) {
                    $this->wallets->debit(
                        (string) $orderItem->instructor_id,
                        Wallet::KIND_INSTRUCTOR,
                        $delta,
                        'refund',
                        (string) $refund->id,
                        __('lms_commerce.ledger.refund_reversal', ['number' => $order->number])
                    );
                }
            }

            if ($cumulativeBase < $netBase || $netBase <= 0) {
                continue;
            }

            if ($orderItem->item_type === OrderItem::TYPE_COURSE) {
                $access->revoke((string) $order->user_id, (string) $orderItem->item_id, 'order', (string) $orderItem->id);
            } elseif ($orderItem->item_type === OrderItem::TYPE_BUNDLE && class_exists(Bundle::class)) {
                $bundle = Bundle::query()->with('courses')->find($orderItem->item_id);

                if ($bundle) {
                    foreach ($bundle->courses as $course) {
                        $access->revoke((string) $order->user_id, (string) $course->id, 'bundle', (string) $orderItem->id);
                    }
                }
            }
        }
    }

    protected function afterStatusChange(Refund $refund, string $status, ?string $note = null): void
    {
        $refund = $refund->fresh() ?? $refund;

        $this->notifications->send(
            (string) $refund->user_id,
            'refund.status_changed',
            [
                'number' => $refund->reference(),
                'status' => __('lms_commerce.refund_status.'.$status),
            ],
            CommerceUrl::route('student.refunds.index')
        );

        $this->audit->log('refund.'.$status, $refund, 'Refund status changed to '.$status, [
            'number' => $refund->reference(),
            'order' => $refund->order?->number,
            'status' => $status,
            'note' => $note,
            'amount' => (int) $refund->amount,
        ]);
    }

    protected function history(Refund $refund, ?string $from, string $to, ?string $note, ?string $actorId): RefundHistory
    {
        return RefundHistory::query()->create([
            'refund_id' => $refund->id,
            'actor_id' => $actorId,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }

    /**
     * Allocate a total proportionally to weights, capped at each weight.
     *
     * @param  array<string, int>  $weights
     * @return array<string, int>
     */
    protected function allocate(int $total, array $weights): array
    {
        $total = max(0, $total);
        $alloc = array_map(fn () => 0, $weights);
        $sum = array_sum($weights);

        if ($total === 0 || $weights === [] || $sum <= 0) {
            return $alloc;
        }

        foreach ($weights as $key => $weight) {
            $alloc[$key] = min($weight, (int) floor($total * $weight / $sum));
        }

        $remainder = $total - array_sum($alloc);
        $keys = array_reverse(array_keys($weights));

        foreach ($keys as $key) {
            if ($remainder <= 0) {
                break;
            }

            $room = $weights[$key] - $alloc[$key];

            if ($room > 0) {
                $take = min($remainder, $room);
                $alloc[$key] += $take;
                $remainder -= $take;
            }
        }

        return $alloc;
    }
}
