<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Actions\ChangeOrderStatus;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\PaymentService;

class OrderController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search')),
            'status' => in_array($request->query('status'), Order::STATUSES, true) ? (string) $request->query('status') : null,
            'payment_method_id' => filled($request->query('payment_method_id')) ? (string) $request->query('payment_method_id') : null,
            'from' => $this->date($request->query('from')),
            'to' => $this->date($request->query('to')),
        ];

        $orders = Order::query()
            ->with(['user', 'paymentMethod', 'items'])
            ->when($filters['search'] !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('number', 'like', "%{$filters['search']}%")
                ->orWhere('email', 'like', "%{$filters['search']}%")
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$filters['search']}%")->orWhere('email', 'like', "%{$filters['search']}%"))))
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['payment_method_id'], fn ($query, $id) => $query->where('payment_method_id', $id))
            ->when($filters['from'], fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'], fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $totals = Order::query()
            ->where(fn ($query) => $query->whereIn('status', [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED]))
            ->selectRaw('COALESCE(SUM(base_total), 0) as gross')
            ->first();

        return view('lms::admin.orders.index', [
            'title' => __('lms_commerce.admin.orders.title'),
            'orders' => $orders,
            'methods' => PaymentMethod::query()->with('translations')->orderBy('position')->get(),
            'filters' => $filters,
            'totalPaidBase' => (int) ($totals->gross ?? 0),
            'abilities' => [
                'update' => $this->allows($request, Permission::OrdersUpdate->value),
            ],
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $order->load([
            'items',
            'payments' => fn ($query) => $query->latest(),
            'payments.paymentMethod.translations',
            'refunds.items',
            'refunds.histories',
            'coupon',
            'user',
            'paymentMethod.translations',
        ]);

        return view('lms::admin.orders.show', [
            'title' => __('lms_commerce.admin.orders.heading', ['number' => $order->number]),
            'order' => $order,
            'transitions' => ChangeOrderStatus::TRANSITIONS[$order->status] ?? [],
            'canUpdate' => $this->allows($request, Permission::OrdersUpdate->value),
        ]);
    }

    public function update(Request $request, Order $order, ChangeOrderStatus $changeStatus, PaymentService $payments, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', Order::STATUSES)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $target = (string) $data['status'];

        // Paid/refunded states are only reachable via the payment and refund flows.
        if (in_array($target, [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED, Order::STATUS_REFUNDED], true)) {
            return back()->with('error', CommerceException::make('status_transition')->getMessage());
        }

        $from = (string) $order->status;
        $hadOpenPayment = $payments->hasOpenPayment($order);

        try {
            $updated = $changeStatus->handle($order, $target, (string) $request->user()?->getAuthIdentifier(), $data['note'] ?? null);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $audit->log('order.status', $updated, 'Order status changed', [
            'number' => $updated->number,
            'from' => $from,
            'to' => $target,
            'note' => $data['note'] ?? null,
        ]);

        $response = back()->with('success', __('lms_commerce.notices.updated'));

        if ($target === Order::STATUS_CANCELLED && $hadOpenPayment) {
            $response->with('warning', __('lms_commerce.notices.session_open'));
        }

        return $response;
    }

    protected function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value))) {
            return null;
        }

        return trim($value);
    }
}
