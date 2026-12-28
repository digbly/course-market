<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Refund;
use Modules\Lms\Models\RefundItem;
use Modules\Lms\Services\RefundService;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['items', 'paymentMethod.translations'])
            ->where('user_id', (string) $request->user()->getAuthIdentifier())
            ->latest()
            ->paginate(15);

        return view('frontend.student.orders.index', [
            'title' => __('lms_commerce.orders.title'),
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order, RefundService $refunds): View
    {
        abort_unless((string) $order->user_id === (string) $request->user()->getAuthIdentifier(), 403);

        $order->load(['items', 'payments' => fn ($query) => $query->latest(), 'paymentMethod.translations', 'refunds.items', 'refunds.histories']);

        $booked = $refunds->booked($order);
        $remaining = max(0, (int) $order->total - $booked['amount']);
        $windowDays = (int) setting('lms_refund_window_days', config('lms.commission.refund_window_days', 30));
        $withinWindow = $windowDays <= 0
            || $order->paid_at === null
            || ! $order->paid_at->copy()->addDays($windowDays)->isPast();

        $bookedStatuses = RefundService::BOOKED_STATUSES;
        $refundableItems = [];

        foreach ($order->items as $item) {
            $alreadyBooked = (int) RefundItem::query()
                ->where('order_item_id', $item->id)
                ->whereHas('refund', fn ($query) => $query->whereIn('status', $bookedStatuses))
                ->sum('amount');

            $itemRemaining = max(0, $refunds->itemNetPresentment($item) - $alreadyBooked);

            if ($itemRemaining > 0) {
                $refundableItems[] = [
                    'item' => $item,
                    'remaining' => $itemRemaining,
                ];
            }
        }

        return view('frontend.student.orders.show', [
            'title' => __('lms_commerce.orders.show_title', ['number' => $order->number]),
            'order' => $order,
            'remaining' => $remaining,
            'refundableItems' => $refundableItems,
            'canRequestRefund' => $order->isRefundable() && $remaining > 0 && $withinWindow && ($refundableItems !== [] || $remaining > 0),
            'withinWindow' => $withinWindow,
            'refundWindowDays' => $windowDays,
            'refundPolicy' => setting('lms_refund_policy_text', ''),
            'activeRefund' => $order->refunds->first(fn (Refund $refund) => $refund->isPending()),
        ]);
    }
}
