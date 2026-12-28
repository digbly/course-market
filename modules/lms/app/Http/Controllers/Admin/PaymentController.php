<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Payment;
use Modules\Lms\Payments\PaymentManager;

class PaymentController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request, PaymentManager $payments): View
    {
        $filters = [
            'search' => trim((string) $request->query('search')),
            'status' => in_array($request->query('status'), Payment::STATUSES, true) ? (string) $request->query('status') : null,
            'gateway' => filled($request->query('gateway')) ? (string) $request->query('gateway') : null,
        ];

        $query = Payment::query()
            ->with(['order', 'user', 'paymentMethod.translations'])
            ->when($filters['search'] !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('reference', 'like', "%{$filters['search']}%")
                ->orWhereHas('order', fn ($order) => $order->where('number', 'like', "%{$filters['search']}%")->orWhere('email', 'like', "%{$filters['search']}%"))))
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['gateway'], fn ($query, $gateway) => $query->where('gateway', $gateway));

        $totals = (clone $query)
            ->whereIn('status', [Payment::STATUS_SUCCEEDED, Payment::STATUS_PARTIALLY_REFUNDED, Payment::STATUS_REFUNDED])
            ->selectRaw('COALESCE(SUM(base_amount), 0) as base, COALESCE(SUM(amount), 0) as amount')
            ->first();

        return view('lms::admin.payments.index', [
            'title' => __('lms_commerce.admin.payments.title'),
            'payments' => $query->latest()->paginate(20)->withQueryString(),
            'filters' => $filters,
            'gateways' => $payments->all(),
            'totals' => [
                'base' => (int) ($totals->base ?? 0),
                'amount' => (int) ($totals->amount ?? 0),
            ],
        ]);
    }
}
