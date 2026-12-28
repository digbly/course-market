<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; line-height: 1.4; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #312e81; }
        h2 { font-size: 12px; margin: 16px 0 6px; color: #3730a3; border-bottom: 1px solid #c7d2fe; padding-bottom: 3px; }
        p { margin: 0 0 8px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; vertical-align: top; }
        th { background: #eef2ff; font-size: 9px; text-transform: uppercase; color: #3730a3; }
        td.num, th.num { text-align: right; }
        .summary td:last-child { font-weight: bold; }
        .muted { color: #64748b; font-size: 9px; }
        .footer { margin-top: 16px; color: #64748b; font-size: 8px; text-align: right; }
    </style>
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
<table class="summary">
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.metric') }}</th>
            <th class="num">{{ __('lms_admin.reports.value') }}</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>{{ __('lms_admin.reports.orders_count') }}</td><td class="num">{{ (int) $summary['orders_count'] }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.paid_orders') }}</td><td class="num">{{ (int) $summary['paid_orders_count'] }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.gross_revenue') }}</td><td class="num">{{ $money((int) $summary['gross_revenue']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.platform_revenue') }}</td><td class="num">{{ $money((int) $summary['platform_revenue']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.instructor_earnings_metric') }}</td><td class="num">{{ $money((int) $summary['instructor_earnings']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.average_order_value') }}</td><td class="num">{{ $money((int) $summary['average_order_value']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.refunds_completed_amount') }}</td><td class="num">{{ $money((int) $summary['refunds_completed_amount']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.refunds_pending') }}</td><td class="num">{{ $money((int) $summary['refunds_pending_amount']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.payouts_pending') }}</td><td class="num">{{ $money((int) $summary['payouts_pending_amount']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.payouts_paid') }}</td><td class="num">{{ $money((int) $summary['payouts_paid_amount']) }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.total_enrollments') }}</td><td class="num">{{ (int) $summary['enrollments_count'] }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.unique_students') }}</td><td class="num">{{ (int) $summary['unique_students'] }}</td></tr>
        <tr><td>{{ __('lms_admin.reports.completed_courses') }}</td><td class="num">{{ (int) $summary['completed_courses'] }}</td></tr>
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.revenue_by_day') }}</h2>
<table>
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.date') }}</th>
            <th class="num">{{ __('lms_admin.reports.revenue') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['revenue_by_day'] as $day)
            <tr><td>{{ $day['date'] }}</td><td class="num">{{ $money((int) $day['total']) }}</td></tr>
        @empty
            <tr><td colspan="2">{{ __('lms_admin.reports.no_revenue') }}</td></tr>
        @endforelse
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.orders_by_status') }}</h2>
<table>
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.status') }}</th>
            <th class="num">{{ __('lms_admin.reports.count') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['orders_by_status'] as $status => $count)
            <tr><td>{{ __('lms_admin.statuses.order.'.$status) }}</td><td class="num">{{ (int) $count }}</td></tr>
        @endforeach
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.top_courses') }}</h2>
<table>
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.course') }}</th>
            <th>{{ __('lms_admin.reports.instructor') }}</th>
            <th class="num">{{ __('lms_admin.reports.enrollments') }}</th>
            <th class="num">{{ __('lms_admin.reports.items_sold') }}</th>
            <th class="num">{{ __('lms_admin.reports.rating') }}</th>
            <th class="num">{{ __('lms_admin.reports.revenue') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['top_courses'] as $course)
            <tr>
                <td>{{ $course['name'] }}</td>
                <td>{{ $course['instructor'] }}</td>
                <td class="num">{{ (int) $course['enrollment_count'] }}</td>
                <td class="num">{{ (int) $course['items_sold'] }}</td>
                <td class="num">{{ number_format((float) $course['rating_avg'], 2) }}</td>
                <td class="num">{{ $money((int) $course['revenue']) }}</td>
            </tr>
        @empty
            <tr><td colspan="6">{{ __('lms_admin.reports.no_courses') }}</td></tr>
        @endforelse
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.instructor_earnings') }}</h2>
<table>
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.instructor_name') }}</th>
            <th class="num">{{ __('lms_admin.reports.items_sold') }}</th>
            <th class="num">{{ __('lms_admin.reports.instructor_share') }}</th>
            <th class="num">{{ __('lms_admin.reports.platform_share') }}</th>
            <th class="num">{{ __('lms_admin.reports.payout_pending') }}</th>
            <th class="num">{{ __('lms_admin.reports.payout_paid') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['instructor_earnings'] as $row)
            <tr>
                <td>{{ $row['name'] }}</td>
                <td class="num">{{ (int) $row['items_sold'] }}</td>
                <td class="num">{{ $money((int) $row['instructor_earnings']) }}</td>
                <td class="num">{{ $money((int) $row['platform_earnings']) }}</td>
                <td class="num">{{ $money((int) ($row['payout_pending'] ?? 0)) }}</td>
                <td class="num">{{ $money((int) ($row['payout_paid'] ?? 0)) }}</td>
            </tr>
        @empty
            <tr><td colspan="6">{{ __('lms_admin.reports.no_instructor_earnings') }}</td></tr>
        @endforelse
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.refunds_summary') }}</h2>
<table>
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.refunds_status') }}</th>
            <th class="num">{{ __('lms_admin.reports.refunds_count') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['refunds']['by_status'] as $status => $count)
            <tr><td>{{ __('lms_admin.statuses.refund.'.$status) }}</td><td class="num">{{ (int) $count }}</td></tr>
        @endforeach
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.refunds_list') }}</h2>
<table>
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.reference') }}</th>
            <th>{{ __('lms_admin.reports.order_number') }}</th>
            <th>{{ __('lms_admin.reports.status') }}</th>
            <th class="num">{{ __('lms_admin.reports.amount') }}</th>
            <th>{{ __('lms_admin.reports.requested_at') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['refunds_list'] as $refund)
            <tr>
                <td>{{ $refund->reference() }}</td>
                <td>{{ $refund->order?->number ?? '—' }}</td>
                <td>{{ __('lms_admin.statuses.refund.'.$refund->status) }}</td>
                <td class="num">{{ $money((int) $refund->base_amount) }}</td>
                <td>{{ optional($refund->created_at)->format('Y-m-d H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('lms_admin.reports.no_refunds_list') }}</td></tr>
        @endforelse
    </tbody>
</table>

<h2>{{ __('lms_admin.reports.payouts_list') }}</h2>
<table>
    <thead>
        <tr>
            <th>{{ __('lms_admin.reports.reference') }}</th>
            <th>{{ __('lms_admin.reports.user') }}</th>
            <th>{{ __('lms_admin.reports.status') }}</th>
            <th class="num">{{ __('lms_admin.reports.amount') }}</th>
            <th>{{ __('lms_admin.reports.date') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['payouts_list'] as $payout)
            <tr>
                <td>{{ $payout->reference() }}</td>
                <td>{{ $payout->user?->name ?? $payout->user_id }}</td>
                <td>{{ __('lms_admin.statuses.payout.'.$payout->status) }}</td>
                <td class="num">{{ $money((int) $payout->amount) }}</td>
                <td>{{ optional($payout->created_at)->format('Y-m-d H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('lms_admin.reports.no_payouts') }}</td></tr>
        @endforelse
    </tbody>
</table>

<p class="footer">{{ __('lms_admin.reports.generated_at') }}: {{ optional($report['generated_at'])->format('Y-m-d H:i') }}</p>
</body>
</html>
