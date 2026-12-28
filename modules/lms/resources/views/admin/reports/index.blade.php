@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    @php
        $currency = $report['base_currency'] ?? \Modules\Lms\Support\Currency::base();
        $money = fn (int $amount): string => lms_money($amount, $currency);
        $summary = $report['summary'];
        $activeType = $filters['type'] ?? 'revenue';
        $chart = $report['revenue_by_day'] ?? [];
        $chartMax = max(array_merge([0], array_column($chart, 'total')));
        $chartSum = array_sum(array_column($chart, 'total'));
        $exportBase = $queryParams;
        $tabUrl = fn (string $type): string => route('admin.lms.reports.index', array_merge($queryParams, ['type' => $type]));
        $tabIcons = [
            'revenue' => 'trending-up',
            'orders' => 'file-text',
            'students' => 'graduation-cap',
            'courses' => 'book-open',
            'refunds' => 'rotate-ccw',
            'payouts' => 'send',
        ];
    @endphp

    <x-ui.card class="mb-6 p-5">
        <form method="GET" action="{{ route('admin.lms.reports.index') }}" class="space-y-4">
            <input type="hidden" name="type" value="{{ $activeType }}">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <x-ui.input type="date" name="from" :label="__('lms_admin.reports.from')" :value="$filters['from_date']" />
                <x-ui.input type="date" name="to" :label="__('lms_admin.reports.to')" :value="$filters['to_date']" />
                <x-ui.select name="instructor_id" :label="__('lms_admin.reports.instructor')">
                    <option value="">{{ __('lms_admin.reports.all_instructors') }}</option>
                    @foreach ($instructorOptions as $id => $name)
                        <option value="{{ $id }}" @selected(($filters['instructor_id'] ?? null) === $id)>{{ $name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="course_id" :label="__('lms_admin.reports.course')">
                    <option value="">{{ __('lms_admin.reports.all_courses') }}</option>
                    @foreach ($courseOptions as $id => $name)
                        <option value="{{ $id }}" @selected(($filters['course_id'] ?? null) === $id)>{{ $name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="status" :label="__('lms_admin.reports.status')">
                    <option value="">{{ __('lms_admin.reports.all_statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ __('lms_admin.statuses.order.'.$status) }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button type="submit" icon="filter">{{ __('lms_admin.reports.apply') }}</x-ui.button>
                    <x-ui.button :href="route('admin.lms.reports.index')" variant="outline">{{ __('lms_admin.reports.reset') }}</x-ui.button>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.export') }}</span>
                    <x-ui.button :href="route('admin.lms.reports.export', array_merge($exportBase, ['format' => 'csv']))" variant="secondary" size="sm" icon="download">{{ __('lms_admin.reports.export_csv') }}</x-ui.button>
                    <x-ui.button :href="route('admin.lms.reports.export', array_merge($exportBase, ['format' => 'excel']))" variant="secondary" size="sm" icon="download">{{ __('lms_admin.reports.export_excel') }}</x-ui.button>
                    <x-ui.button :href="route('admin.lms.reports.export', array_merge($exportBase, ['format' => 'pdf']))" variant="secondary" size="sm" icon="download">{{ __('lms_admin.reports.export_pdf') }}</x-ui.button>
                </div>
            </div>
        </form>
        <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">
            {{ __('lms_admin.reports.range') }}: {{ $filters['from_date'] }} &rarr; {{ $filters['to_date'] }} ·
            {{ __('lms_admin.reports.base_currency') }}: {{ $currency }}
            @if (! empty($filters['instructor_name']))
                · {{ __('lms_admin.reports.instructor') }}: {{ $filters['instructor_name'] }}
            @endif
            @if (! empty($filters['course_name']))
                · {{ __('lms_admin.reports.course') }}: {{ $filters['course_name'] }}
            @endif
            @if (! empty($filters['status']))
                · {{ __('lms_admin.reports.status') }}: {{ __('lms_admin.statuses.order.'.$filters['status']) }}
            @endif
        </p>
    </x-ui.card>

    <div class="mb-6 flex flex-wrap gap-2">
        @foreach ($types as $type)
            <a
                href="{{ $tabUrl($type) }}"
                class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-sm font-medium transition {{ $activeType === $type ? 'border-indigo-500/40 bg-indigo-500/10 text-indigo-600 dark:text-indigo-400' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-300' }}"
            >
                <i data-lucide="{{ $tabIcons[$type] ?? 'activity' }}" class="h-4 w-4"></i>
                {{ __('lms_admin.reports.tabs.'.$type) }}
            </a>
        @endforeach
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.orders_count') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $summary['orders_count']) }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.paid_orders') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $summary['paid_orders_count']) }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.gross_revenue') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $summary['gross_revenue']) }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.platform_revenue') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $summary['platform_revenue']) }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.instructor_earnings_metric') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $summary['instructor_earnings']) }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.average_order_value') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $summary['average_order_value']) }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.refunds_completed_amount') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $summary['refunds_completed_amount']) }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.refunds_pending') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $money((int) $summary['refunds_pending_amount']) }}</p>
        </x-ui.card>
    </div>

    <section id="section-revenue" class="mb-8 grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <div class="flex items-center justify-between border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.revenue_by_day') }}</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $money($chartSum) }}</span>
            </div>
            <div class="px-5 py-5">
                @if ($chartSum <= 0)
                    <div class="flex h-36 items-center justify-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-500 dark:border-white/10 dark:text-slate-400">
                        {{ __('lms_admin.reports.no_revenue') }}
                    </div>
                @else
                    <div class="flex h-40 items-end gap-1 overflow-x-auto">
                        @php $labelStep = max(1, (int) ceil(count($chart) / 8)); @endphp
                        @foreach ($chart as $day)
                            @php $height = $chartMax > 0 ? max(2, (int) round(($day['total'] / $chartMax) * 100)) : 2; @endphp
                            <div class="flex min-w-[10px] flex-1 flex-col items-center justify-end gap-1" title="{{ $day['date'] }}: {{ $money((int) $day['total']) }}">
                                <div class="w-full max-w-[28px] rounded-t-md bg-indigo-500/80" style="height: {{ $height }}%"></div>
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
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.orders_by_status') }}</h2>
            </div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">{{ __('lms_admin.reports.status') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.count') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @foreach ($report['orders_by_status'] as $status => $count)
                        <tr>
                            <td class="px-5 py-3">{{ __('lms_admin.statuses.order.'.$status) }}</td>
                            <td class="px-5 py-3 text-right font-medium">{{ number_format((int) $count) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>
    </section>

    <section id="section-orders" class="mb-8">
        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.orders') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.order_number') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.status') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.student') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.date') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($report['orders'] as $order)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $order->number }}</td>
                                <td class="px-5 py-3"><x-ui.badge variant="slate" size="sm">{{ __('lms_admin.statuses.order.'.$order->status) }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $order->user?->name ?? $order->email ?? $order->user_id }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-500 dark:text-slate-400">{{ optional($order->created_at)->format('Y-m-d H:i') }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-medium">{{ $money((int) $order->base_total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.no_orders_table') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </section>

    <section id="section-students" class="mb-8 space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.card class="p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.total_enrollments') }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $report['enrollment_stats']['enrollments_count']) }}</p>
            </x-ui.card>
            <x-ui.card class="p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.unique_students') }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $report['enrollment_stats']['unique_students']) }}</p>
            </x-ui.card>
            <x-ui.card class="p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.completed_courses') }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((int) $report['enrollment_stats']['completed_courses']) }}</p>
            </x-ui.card>
            <x-ui.card class="p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.completion_rate') }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format((float) $report['enrollment_stats']['completion_rate'], 1) }}%</p>
            </x-ui.card>
        </div>
        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.top_students') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.student') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.email') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.total_enrollments') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.completed_count') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($report['students'] as $student)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $student['name'] }}</td>
                                <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $student['email'] }}</td>
                                <td class="px-5 py-3 text-right">{{ (int) $student['enrollments_count'] }}</td>
                                <td class="px-5 py-3 text-right">{{ (int) $student['completed_count'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.no_students') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </section>

    <section id="section-courses" class="mb-8 space-y-6">
        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.top_courses') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.course') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.instructor') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.enrollments') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.items_sold') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.rating') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.revenue') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($report['top_courses'] as $course)
                            <tr>
                                <td class="max-w-[240px] truncate px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $course['name'] }}</td>
                                <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $course['instructor'] }}</td>
                                <td class="px-5 py-3 text-right">{{ number_format((int) $course['enrollment_count']) }}</td>
                                <td class="px-5 py-3 text-right">{{ number_format((int) $course['items_sold']) }}</td>
                                <td class="px-5 py-3 text-right">{{ number_format((float) $course['rating_avg'], 2) }}</td>
                                <td class="px-5 py-3 text-right font-medium">{{ $money((int) $course['revenue']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.no_courses') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.courses_table') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.course') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.instructor') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.course_status') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.enrollments') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.rating') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.price') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.revenue') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($report['courses_table'] as $course)
                            <tr>
                                <td class="max-w-[240px] truncate px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $course['name'] }}</td>
                                <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $course['instructor'] }}</td>
                                <td class="px-5 py-3"><x-ui.badge variant="slate" size="sm">{{ __('lms_admin.statuses.course.'.$course['status']) }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-right">{{ number_format((int) $course['enrollment_count']) }}</td>
                                <td class="px-5 py-3 text-right">{{ number_format((float) $course['rating_avg'], 2) }}</td>
                                <td class="px-5 py-3 text-right">{{ $money((int) $course['price']) }}</td>
                                <td class="px-5 py-3 text-right font-medium">{{ $money((int) $course['revenue']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.no_courses_table') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.instructor_earnings') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.instructor_name') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.items_sold') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.instructor_share') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.platform_share') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.payout_pending') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.payout_paid') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($report['instructor_earnings'] as $row)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $row['name'] }}</td>
                                <td class="px-5 py-3 text-right">{{ (int) $row['items_sold'] }}</td>
                                <td class="px-5 py-3 text-right">{{ $money((int) $row['instructor_earnings']) }}</td>
                                <td class="px-5 py-3 text-right">{{ $money((int) $row['platform_earnings']) }}</td>
                                <td class="px-5 py-3 text-right">{{ $money((int) ($row['payout_pending'] ?? 0)) }}</td>
                                <td class="px-5 py-3 text-right">{{ $money((int) ($row['payout_paid'] ?? 0)) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.no_instructor_earnings') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </section>

    <section id="section-refunds" class="mb-8 grid gap-6 lg:grid-cols-2">
        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.refunds_summary') }}</h2>
            </div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">{{ __('lms_admin.reports.refunds_status') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.refunds_count') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @foreach ($report['refunds']['by_status'] as $status => $count)
                        <tr>
                            <td class="px-5 py-3">{{ __('lms_admin.statuses.refund.'.$status) }}</td>
                            <td class="px-5 py-3 text-right">{{ (int) $count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="grid grid-cols-2 gap-4 border-t border-slate-200/80 px-5 py-4 text-sm dark:border-white/10">
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('lms_admin.reports.refunds_completed_amount') }}</p>
                    <p class="mt-1 font-semibold">{{ $money((int) $report['refunds']['completed_amount']) }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('lms_admin.reports.refunds_pending') }}</p>
                    <p class="mt-1 font-semibold">{{ $money((int) $report['refunds']['pending_amount']) }}</p>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.refunds_list') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.reference') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.status') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.amount') }}</th>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.requested_at') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($report['refunds_list'] as $refund)
                            <tr>
                                <td class="px-5 py-3 font-medium">{{ $refund->reference() }}</td>
                                <td class="px-5 py-3"><x-ui.badge variant="slate" size="sm">{{ __('lms_admin.statuses.refund.'.$refund->status) }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-right">{{ $money((int) $refund->base_amount) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-500 dark:text-slate-400">{{ optional($refund->created_at)->format('Y-m-d') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.no_refunds_list') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </section>

    <section id="section-payouts" class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card class="overflow-hidden">
                <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.payouts_list') }}</h2>
                </div>
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_admin.reports.payouts_status') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.count') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @foreach ($report['payouts']['by_status'] as $status => $count)
                            <tr>
                                <td class="px-5 py-3">{{ __('lms_admin.statuses.payout.'.$status) }}</td>
                                <td class="px-5 py-3 text-right">{{ (int) $count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="grid grid-cols-2 gap-4 border-t border-slate-200/80 px-5 py-4 text-sm dark:border-white/10">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('lms_admin.reports.payouts_pending') }}</p>
                        <p class="mt-1 font-semibold">{{ $money((int) $report['payouts']['pending_amount']) }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-slate-500">{{ __('lms_admin.reports.payouts_paid') }}</p>
                        <p class="mt-1 font-semibold">{{ $money((int) $report['payouts']['paid_amount']) }}</p>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card class="overflow-hidden">
                <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.reports.payouts_list') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">{{ __('lms_admin.reports.reference') }}</th>
                                <th class="px-5 py-3">{{ __('lms_admin.reports.user') }}</th>
                                <th class="px-5 py-3">{{ __('lms_admin.reports.status') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('lms_admin.reports.amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @forelse ($report['payouts_list'] as $payout)
                                <tr>
                                    <td class="px-5 py-3 font-medium">{{ $payout->reference() }}</td>
                                    <td class="px-5 py-3 text-slate-500 dark:text-slate-400">{{ $payout->user?->name ?? $payout->user_id }}</td>
                                    <td class="px-5 py-3"><x-ui.badge variant="slate" size="sm">{{ __('lms_admin.statuses.payout.'.$payout->status) }}</x-ui.badge></td>
                                    <td class="px-5 py-3 text-right">{{ $money((int) $payout->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.reports.no_payouts') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>
    </section>
@endsection
