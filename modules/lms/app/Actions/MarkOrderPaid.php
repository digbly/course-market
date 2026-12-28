<?php

namespace Modules\Lms\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\CommerceUrl;
use Modules\Lms\Services\CouponService;
use Modules\Lms\Services\NotificationService;
use Modules\Lms\Services\WalletService;

class MarkOrderPaid
{
    public function __construct(
        protected CouponService $coupons,
        protected WalletService $wallets,
        protected NotificationService $notifications,
        protected AuditLogger $audit
    ) {}

    /**
     * Safe to call repeatedly: only a not-yet-paid order changes. Money that
     * arrives for a cancelled order is not granted access.
     */
    public function handle(Order $order): bool
    {
        $result = DB::transaction(function () use ($order): array {
            $locked = Order::query()->with('items')->lockForUpdate()->find($order->getKey());

            if (! $locked) {
                return ['marked' => false];
            }

            if (in_array($locked->status, [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED, Order::STATUS_REFUNDED], true)) {
                return ['marked' => false];
            }

            if ($locked->status === Order::STATUS_CANCELLED) {
                Log::warning('Payment received for a cancelled order; refund required.', ['order' => $locked->number]);

                return ['marked' => false];
            }

            if (! in_array($locked->status, [Order::STATUS_PENDING, Order::STATUS_PROCESSING, Order::STATUS_FAILED], true)) {
                return ['marked' => false];
            }

            $paidAt = now();

            $locked->update([
                'status' => Order::STATUS_PAID,
                'paid_at' => $locked->paid_at ?? $paidAt,
            ]);

            $locked->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'status' => Payment::STATUS_SUCCEEDED,
                    'paid_at' => $paidAt,
                    'updated_at' => $paidAt,
                ]);

            if ($locked->coupon_id !== null) {
                $coupon = Coupon::query()->find($locked->coupon_id);

                if ($coupon) {
                    $this->coupons->recordUsage(
                        $coupon,
                        (string) $locked->user_id,
                        (string) $locked->id,
                        (int) $locked->base_discount_total
                    );
                }
            }

            $holdDays = max(0, (int) setting('lms_payout_hold_days', config('lms.commission.payout_hold_days', 7)));
            $availableAt = $paidAt->copy()->addDays($holdDays);
            $access = app(EnrollmentAccess::class);

            foreach ($locked->items as $item) {
                $this->grantAccess($access, $locked, $item);

                if ($item->instructor_id !== null && (int) $item->instructor_earnings > 0) {
                    $this->wallets->creditPending(
                        (string) $item->instructor_id,
                        Wallet::KIND_INSTRUCTOR,
                        (int) $item->instructor_earnings,
                        'order_item',
                        (string) $item->id,
                        __('lms_commerce.ledger.order_earning', ['number' => $locked->number]),
                        $availableAt
                    );
                }
            }

            return ['marked' => true, 'order' => $locked];
        });

        if (! ($result['marked'] ?? false)) {
            return false;
        }

        /** @var Order $paid */
        $paid = $result['order'];
        $fresh = $paid->fresh(['items']) ?? $paid;

        event(new OrderPaid($fresh));

        $this->notifications->send(
            (string) $fresh->user_id,
            'order.paid',
            ['number' => $fresh->number],
            CommerceUrl::route('student.orders.show', $fresh)
        );

        $this->audit->log('order.paid', $fresh, 'Order paid', [
            'number' => $fresh->number,
            'total' => (int) $fresh->total,
            'currency' => $fresh->currency,
        ]);

        return true;
    }

    protected function grantAccess(EnrollmentAccess $access, Order $order, OrderItem $item): void
    {
        $userId = (string) $order->user_id;

        if ($item->item_type === OrderItem::TYPE_COURSE) {
            $access->grant($userId, (string) $item->item_id, 'order', (string) $item->id);

            return;
        }

        if ($item->item_type === OrderItem::TYPE_BUNDLE && class_exists(Bundle::class)) {
            $bundle = Bundle::query()->with('courses')->find($item->item_id);

            if (! $bundle) {
                return;
            }

            foreach ($bundle->courses as $course) {
                $access->grant($userId, (string) $course->id, 'bundle', (string) $item->id);
            }
        }
    }
}
