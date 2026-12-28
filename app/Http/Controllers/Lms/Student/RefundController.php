<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Refund;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\RefundService;

class RefundController extends Controller
{
    public function index(Request $request): View
    {
        $refunds = Refund::query()
            ->with(['order', 'items.orderItem', 'histories'])
            ->where('user_id', (string) $request->user()->getAuthIdentifier())
            ->latest()
            ->paginate(15);

        return view('frontend.student.refunds.index', [
            'title' => __('lms_commerce.refunds.title'),
            'refunds' => $refunds,
        ]);
    }

    public function store(Request $request, RefundService $refunds): RedirectResponse
    {
        $orderInput = trim((string) $request->input('order', ''));
        $order = $orderInput !== ''
            ? Order::query()->where('id', $orderInput)->orWhere('number', $orderInput)->first()
            : null;

        if (! $order) {
            return back()->withInput()->with('error', __('lms_commerce.errors.order_not_found'));
        }

        $items = array_values(array_filter((array) $request->input('items', []), fn ($id) => is_scalar($id) && filled((string) $id)));

        try {
            $refunds->request($request->user(), $order, [
                'reason' => $request->input('reason'),
                'items' => $items,
                'amount' => $request->input('amount'),
            ]);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('frontend.student.orders.show', $order)
            ->with('success', __('lms_commerce.notices.refund_requested'));
    }
}
