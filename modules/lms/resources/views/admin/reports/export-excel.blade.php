<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
</head>
<body>
@php
    $currency = $report['base_currency'] ?? 'USD';
    $money = fn (int $amount): string => lms_money($amount, $currency);
    $filters = $report['filters'];
    $summary = $report['summary'];
@endphp
<h1>{{ $title }}</h1>
<p>
    {{ __('lms_admin.reports.from') }}: {{ $filters['from_date'] }} —
    {{ __('lms_admin.reports.to') }}: {{ $filters['to_date'] }} —
    {{ __('lms_admin.reports.base_currency') }}: {{ $currency }}
    @if (! empty($filters['instructor_name'])) — {{ __('lms_admin.reports.instructor') }}: {{ $filters['instructor_name'] }} @endif
    @if (! empty($filters['course_name'])) — {{ __('lms_admin.reports.course') }}: {{ $filters['course_name'] }} @endif
    @if (! empty($filters['status'])) — {{ __('lms_admin.reports.status') }}: {{ __('lms_admin.statuses.order.'.$filters['status']) }} @endif
</p>

<h2>{{ __('lms_admin.reports.summary') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.metric') }}</th>
            <th>{{ __('lms_admin.reports.value') }}</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>{{ __('lms_admin.reports.orders_count') }}</td><td>{{ (int) $summary['orders_count'] }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.paid_orders') }}</td><td>{{ (int) $summary['paid_orders_count'] }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.gross_revenue') }}</td><td>{{ $money((int) $summary['gross_revenue']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.platform_revenue') }}</td><td>{{ $money((int) $summary['platform_revenue']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.instructor_earnings_metric') }}</td><td>{{ $money((int) $summary['instructor_earnings']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.average_order_value') }}</td><td>{{ $money((int) $summary['average_order_value']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.refunds_completed_amount') }}</td><td>{{ $money((int) $summary['refunds_completed_amount']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.refunds_pending') }}</td><td>{{ $money((int) $summary['refunds_pending_amount']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.payouts_pending') }}</td><td>{{ $money((int) $summary['payouts_pending_amount']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.payouts_paid') }}</td><td>{{ $money((int) $summary['payouts_paid_amount']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.total_enrollments') }}</td><td>{{ (int) $summary['enrollments_count'] }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.unique_students') }}</td><td>{{ (int) $summary['unique_students'] }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.completed_courses') }}</td><td>{{ (int) $summary['completed_courses'] }}</td></tr>
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.revenue_by_day') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.date') }}</th>
            <th>{{ __('lms_admin.reports.revenue') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['revenue_by_day'] as $day)
            <tr><td>{{ $day['date'] }}</td><td>{{ $money((int) $day['total']) }}</td></tr>
        @endforeach
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.orders_by_status') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.status') }}</th>
            <th>{{ __('lms_admin.reports.count') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['orders_by_status'] as $status => $count)
            <tr><td>{{ __('lms_admin.statuses.order.'.$status) }}</td><td>{{ (int) $count }}</td></tr>
        @endforeach
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.top_courses') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.course') }}</th>
            <th>{{ __('lms_admin.reports.instructor') }}</th>
            <th>{{ __('lms_admin.reports.enrollments') }}</th>
            <th>{{ __('lms_admin.reports.items_sold') }}</th>
            <th>{{ __('lms_admin.reports.rating') }}</th>
            <th>{{ __('lms_admin.reports.revenue') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['top_courses'] as $course)
            <tr>
                <td>{{ $course['name'] }}</td>
                <td>{{ $course['instructor'] }}</td>
                <td>{{ (int) $course['enrollment_count'] }}</td>
                <td>{{ (int) $course['items_sold'] }}</td>
                <td>{{ number_format((float) $course['rating_avg'], 2) }}</td>
                <td>{{ $money((int) $course['revenue']) }}</td>
            </tr>
        @empty
            <tr><td colspan="6">{{ __('lms_admin.reports.no_courses') }}</td></tr>
        @endforelse
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.instructor_earnings') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.instructor_name') }}</th>
            <th>{{ __('lms_admin.reports.items_sold') }}</th>
            <th>{{ __('lms_admin.reports.instructor_share') }}</th>
            <th>{{ __('lms_admin.reports.platform_share') }}</th>
            <th>{{ __('lms_admin.reports.payout_pending') }}</th>
            <th>{{ __('lms_admin.reports.payout_paid') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['instructor_earnings'] as $row)
            <tr>
                <td>{{ $row['name'] }}</td>
                <td>{{ (int) $row['items_sold'] }}</td>
                <td>{{ $money((int) $row['instructor_earnings']) }}</td>
                <td>{{ $money((int) $row['platform_earnings']) }}</td>
                <td>{{ $money((int) ($row['payout_pending'] ?? 0)) }}</td>
                <td>{{ $money((int) ($row['payout_paid'] ?? 0)) }}</td>
            </tr>
        @empty
            <tr><td colspan="6">{{ __('lms_admin.reports.no_instructor_earnings') }}</td></tr>
        @endforelse
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.refunds_summary') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.refunds_status') }}</th>
            <th>{{ __('lms_admin.reports.refunds_count') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['refunds']['by_status'] as $status => $count)
            <tr><td>{{ __('lms_admin.statuses.refund.'.$status) }}</td><td>{{ (int) $count }}</td></tr>
        @endforeach
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.refunds_list') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.reference') }}</th>
            <th>{{ __('lms_admin.reports.order_number') }}</th>
            <th>{{ __('lms_admin.reports.status') }}</th>
            <th>{{ __('lms_admin.reports.amount') }}</th>
            <th>{{ __('lms_admin.reports.requested_at') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['refunds_list'] as $refund)
            <tr>
                <td>{{ $refund->reference() }}</td>
                <td>{{ $refund->order?->number ?? '—' }}</td>
                <td>{{ __('lms_admin.statuses.refund.'.$refund->status) }}</td>
                <td>{{ $money((int) $refund->base_amount) }}</td>
                <td>{{ optional($refund->created_at)->format('Y-m-d H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('lms_admin.reports.no_refunds_list') }}</td></tr>
        @endforelse
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.payouts_list') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.reference') }}</th>
            <th>{{ __('lms_admin.reports.user') }}</th>
            <th>{{ __('lms_admin.reports.status') }}</th>
            <th>{{ __('lms_admin.reports.amount') }}</th>
            <th>{{ __('lms_admin.reports.date') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['payouts_list'] as $payout)
            <tr>
                <td>{{ $payout->reference() }}</td>
                <td>{{ $payout->user?->name ?? $payout->user_id }}</td>
                <td>{{ __('lms_admin.statuses.payout.'.$payout->status) }}</td>
                <td>{{ $money((int) $payout->amount) }}</td>
                <td>{{ optional($payout->created_at)->format('Y-m-d H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('lms_admin.reports.no_payouts') }}</td></tr>
        @endforelse
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.courses_table') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.course') }}</th>
            <th>{{ __('lms_admin.reports.instructor') }}</th>
            <th>{{ __('lms_admin.reports.course_status') }}</th>
            <th>{{ __('lms_admin.reports.enrollments') }}</th>
            <th>{{ __('lms_admin.reports.rating') }}</th>
            <th>{{ __('lms_admin.reports.price') }}</th>
            <th>{{ __('lms_admin.reports.revenue') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['courses_table'] as $course)
            <tr>
                <td>{{ $course['name'] }}</td>
                <td>{{ $course['instructor'] }}</td>
                <td>{{ __('lms_admin.statuses.course.'.$course['status']) }}</td>
                <td>{{ (int) $course['enrollment_count'] }}</td>
                <td>{{ number_format((float) $course['rating_avg'], 2) }}</td>
                <td>{{ $money((int) $course['price']) }}</td>
                <td>{{ $money((int) $course['revenue']) }}</td>
            </tr>
        @empty
            <tr><td colspan="7">{{ __('lms_admin.reports.no_courses_table') }}</td></tr>
        @endforelse
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.orders') }}</h2>
<table border="1" cellpadding="4" cellspacing="0">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.order_number') }}</th>
            <th>{{ __('lms_admin.reports.status') }}</th>
            <th>{{ __('lms_admin.reports.student') }}</th>
            <th>{{ __('lms_admin.reports.amount') }}</th>
            <th>{{ __('lms_admin.reports.date') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['orders'] as $order)
            <tr>
                <td>{{ $order->number }}</td>
                <td>{{ __('lms_admin.statuses.order.'.$order->status) }}</td>
                <td>{{ $order->user?->name ?? $order->email ?? $order->user_id }}</td>
                <td>{{ $money((int) $order->base_total) }}</td>
                <td>{{ optional($order->created_at)->format('Y-m-d H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('lms_admin.reports.no_orders_table') }}</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
