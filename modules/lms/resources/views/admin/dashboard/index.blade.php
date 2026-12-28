@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    @php
        $currency = $summary['base_currency'] ?? \Modules\Lms\Support\Currency::base();
        $money = fn (int $amount): string => lms_money($amount, $currency);
        $periodOptions = [
            '7d' => __('lms_admin.dashboard.periods.7d'),
            '30d' => __('lms_admin.dashboard.periods.30d'),
            '90d' => __('lms_admin.dashboard.periods.90d'),
            'all' => __('lms_admin.dashboard.periods.all'),
        ];
        $chart = $summary['revenue_by_day'] ?? [];
        $chartMax = max(array_merge([0], array_column($chart, 'total')));
        $chartSum = array_sum(array_column($chart, 'total'));
        $queueLabels = [
            'instructors' => __('lms_admin.dashboard.queue_instructors'),
            'courses' => __('lms_admin.dashboard.queue_courses'),
            'refunds' => __('lms_admin.dashboard.queue_refunds'),
            'payouts' => __('lms_admin.dashboard.queue_payouts'),
        ];
        $queueIcons = [
            'instructors' => 'user-round',
            'courses' => 'book-open',
            'refunds' => 'rotate-ccw',
            'payouts' => 'send',
        ];
        $labelStep = max(1, (int) ceil(count($chart) / 8));
    @endphp

    <form method="GET" action="{{ route('admin.lms.dashboard') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="w-48">
            <x-ui.select name="period" :label="__('lms_admin.dashboard.period')">
                @foreach ($periodOptions as $key => $label)
                    <option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms_admin.dashboard.apply') }}</x-ui.button>
        <p class="pb-2.5 text-xs text-slate-500 dark:text-slate-400">
            @if ($from && $to)
                {{ __('lms_admin.common.range', ['from' => $from, 'to' => $to]) }}
            @else
                {{ __('lms_admin.common.all_time') }}
            @endif
        </p>
    </form>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.total_users') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $metrics['total_users']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.total_users_hint') }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.new_students') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $metrics['new_students']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.new_students_hint') }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.new_instructors') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $metrics['new_instructors']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.new_instructors_hint', ['total' => (int) $metrics['approved_instructors']]) }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.active_courses') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $metrics['active_courses']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.active_courses_hint') }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.orders_count') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $metrics['orders_count']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.orders_count_hint') }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.gross_revenue') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $metrics['gross_revenue']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.gross_revenue_hint') }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.platform_revenue') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $metrics['platform_revenue']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.platform_revenue_hint') }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.instructor_earnings') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $metrics['instructor_earnings']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.instructor_earnings_hint') }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.pending_payouts') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $metrics['pending_payouts_amount']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.pending_payouts_hint', ['count' => (int) $metrics['pending_payouts_count']]) }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.refund_rate') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((float) $metrics['refund_rate'], 2) }}%</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.refund_rate_hint') }}</p>
        </x-ui.card>

        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.conversion_rate') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((float) $metrics['conversion_rate'], 2) }}%</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.conversion_rate_hint') }}</p>
        </x-ui.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.dashboard.revenue_chart') }}</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.chart_total') }}: <strong class="text-slate-700 dark:text-slate-200">{{ $money($chartSum) }}</strong></span>
            </div>
            <div class="px-5 py-5">
                @if ($chartSum <= 0)
                    <div class="flex h-40 items-center justify-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-500 dark:border-white/10 dark:text-slate-400">
                        {{ __('lms_admin.dashboard.revenue_chart_empty') }}
                    </div>
                @else
                    <div class="flex h-44 items-end gap-1 overflow-x-auto">
                        @foreach ($chart as $day)
                            @php $height = $chartMax > 0 ? max(2, (int) round(($day['total'] / $chartMax) * 100)) : 2; @endphp
                            <div class="flex min-w-[10px] flex-1 flex-col items-center justify-end gap-1" title="{{ $day['date'] }}: {{ $money((int) $day['total']) }}">
                                <div class="w-full max-w-[28px] rounded-t-md bg-indigo-500/80 transition-all dark:bg-indigo-400/80" style="height: {{ $height }}%"></div>
                                @if ($loop->index % $labelStep === 0 || $loop->last)
                                    <span class="whitespace-nowrap text-[10px] text-slate-400">{{ $day['label'] }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.dashboard.action_queues') }}</h2>
            </div>
            <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                @foreach ($summary['queues'] as $key => $queue)
                    <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
                                <i data-lucide="{{ $queueIcons[$key] ?? 'activity' }}" class="h-4 w-4"></i>
                            </span>
                            <div>
                                <p class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ $queueLabels[$key] ?? $key }}</p>
                                <x-ui.badge :variant="((int) $queue['count']) > 0 ? 'amber' : 'slate'" size="sm">
                                    {{ number_format((int) $queue['count']) }}
                                </x-ui.badge>
                            </div>
                        </div>
                        <a href="{{ $queue['url'] }}" class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                            {{ __('lms_admin.dashboard.view_queue') }}
                            <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card class="overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.dashboard.top_courses') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_admin.dashboard.course') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.dashboard.instructor') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.dashboard.enrollments') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.dashboard.rating') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.dashboard.revenue') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($summary['top_courses'] as $course)
                            <tr>
                                <td class="max-w-[220px] truncate px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $course['name'] }}</td>
                                <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $course['instructor'] }}</td>
                                <td class="px-5 py-3 text-right">{{ number_format((int) $course['enrollment_count']) }}</td>
                                <td class="px-5 py-3 text-right">{{ number_format((float) $course['rating_avg'], 2) }}</td>
                                <td class="px-5 py-3 text-right font-medium">{{ $money((int) $course['revenue']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.no_top_courses') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.dashboard.latest_orders') }}</h2>
                <a href="{{ admin_url('/lms/orders') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">{{ __('lms_admin.common.view_all') }}</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_admin.dashboard.order_number') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.dashboard.customer') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.dashboard.date') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.dashboard.total') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($summary['latest_orders'] as $order)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ admin_url('/lms/orders/'.$order->getKey()) }}" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">{{ $order->number }}</a>
                                    <x-ui.badge class="ml-2" :variant="in_array($order->status, ['paid', 'partially_refunded'], true) ? 'emerald' : ($order->status === 'failed' ? 'rose' : 'slate')" size="sm">
                                        {{ __('lms_admin.statuses.order.'.$order->status) }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $order->user?->name ?? $order->email ?? $order->user_id }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-500 dark:text-slate-400">{{ optional($order->created_at)->format('Y-m-d') }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-medium">{{ $money((int) $order->base_total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.no_orders') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>

    <x-ui.card class="mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.dashboard.recent_audit_logs') }}</h2>
            <a href="{{ route('admin.lms.audit-logs.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">{{ __('lms_admin.common.view_all') }}</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">{{ __('lms_admin.dashboard.date') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.dashboard.action') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.dashboard.user') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.audit.description') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($summary['latest_audit_logs'] as $log)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-500 dark:text-slate-400">{{ optional($log->created_at)->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-3"><x-ui.badge variant="indigo" size="sm">{{ $log->action }}</x-ui.badge></td>
                            <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $log->user?->name ?? __('lms_admin.audit.system') }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $log->description ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.dashboard.no_audit_logs') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
@endsection
