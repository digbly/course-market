<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\OrderItem;

class RevenueController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (string) $request->user()->getAuthIdentifier();
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        $baseQuery = fn () => OrderItem::query()
            ->where('instructor_id', $userId)
            ->whereHas('order', function ($query) use ($from, $to): void {
                $query->whereIn('status', [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED, Order::STATUS_REFUNDED])
                    ->when($from, fn ($query, $value) => $query->whereDate('paid_at', '>=', $value))
                    ->when($to, fn ($query, $value) => $query->whereDate('paid_at', '<=', $value));
            });

        $items = $baseQuery()->with(['order', 'instructor'])->latest()->paginate(20)->withQueryString();

        $totals = OrderItem::query()
            ->where('instructor_id', $userId)
            ->whereHas('order', function ($query) use ($from, $to): void {
                $query->whereIn('status', [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED])
                    ->when($from, fn ($query, $value) => $query->whereDate('paid_at', '>=', $value))
                    ->when($to, fn ($query, $value) => $query->whereDate('paid_at', '<=', $value));
            })
            ->selectRaw('COALESCE(SUM(instructor_earnings), 0) as earnings, COALESCE(SUM(base_price), 0) as gross, COUNT(*) as sales')
            ->first();

        return view('frontend.instructor.revenue.index', [
            'title' => __('lms_commerce.instructor.revenue.title'),
            'items' => $items,
            'totals' => [
                'earnings' => (int) ($totals->earnings ?? 0),
                'gross' => (int) ($totals->gross ?? 0),
                'sales' => (int) ($totals->sales ?? 0),
            ],
            'filters' => ['from' => $from, 'to' => $to],
        ]);
    }

    protected function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value))) {
            return null;
        }

        return trim($value);
    }
}
