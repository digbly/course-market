@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => $title])

    <form method="GET" action="{{ route('admin.lms.subscriptions.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="q" :value="$filters['q']" :placeholder="__('lms_growth.subscriptions.search_placeholder')" />
        </div>
        <div class="w-full sm:w-44">
            <x-ui.select name="status" onchange="this.form.requestSubmit()">
                <option value="">{{ __('lms_growth.subscriptions.all_statuses') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('lms_growth.statuses.'.$status) }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-full sm:w-56">
            <x-ui.select name="plan_id" onchange="this.form.requestSubmit()">
                <option value="">{{ __('lms_growth.subscriptions.all_plans') }}</option>
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected($filters['plan_id'] === $plan->id)>{{ $plan->displayName() ?: $plan->id }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms_growth.common.search') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.student') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.plan') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.current_period_start') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.current_period_end') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.cancel_at_period_end') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($subscriptions as $subscription)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $subscription->user?->name ?? '—' }}</div>
                                <div class="text-xs text-slate-500">{{ $subscription->user?->email }}</div>
                            </td>
                            <td class="px-6 py-4">{{ $subscription->plan?->displayName() ?: ($subscription->plan_id ?? '—') }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $variant = match ($subscription->status) {
                                        'active' => 'emerald',
                                        'pending', 'past_due' => 'amber',
                                        'cancelled' => 'slate',
                                        'expired' => 'rose',
                                        default => 'slate',
                                    };
                                @endphp
                                <x-ui.badge :variant="$variant" size="sm">{{ __('lms_growth.statuses.'.$subscription->status) }}</x-ui.badge>
                            </td>
                            <td class="px-6 py-4 text-xs">{{ $subscription->current_period_start?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-6 py-4 text-xs">{{ $subscription->current_period_end?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-6 py-4">{{ $subscription->cancel_at_period_end ? __('lms_growth.common.yes') : __('lms_growth.common.no') }}</td>
                            <td class="px-6 py-4 text-right">
                                @if ($abilities['view'])
                                    <x-ui.button :href="route('admin.lms.subscriptions.show', $subscription)" size="sm" variant="outline">
                                        {{ __('lms_growth.common.view') }}
                                    </x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_growth.subscriptions.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$subscriptions" />
    </x-ui.card>
@endsection
