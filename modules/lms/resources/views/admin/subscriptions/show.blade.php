@extends('admin::layouts.app')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('admin.lms.subscriptions.index') }}" class="mb-2 inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-700">
                {{ __('lms_growth.common.back') }}
            </a>
            <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
        </div>

        @if ($abilities['update'])
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.lms.subscriptions.update', $subscription) }}" onsubmit="return confirm(@js(__('lms_growth.subscriptions.confirm_action')))">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="cancel">
                    <x-ui.button type="submit" variant="secondary" size="sm">{{ __('lms_growth.subscriptions.cancel') }}</x-ui.button>
                </form>
                <form method="POST" action="{{ route('admin.lms.subscriptions.update', $subscription) }}" onsubmit="return confirm(@js(__('lms_growth.subscriptions.confirm_action')))">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="cancel_immediate">
                    <x-ui.button type="submit" variant="outline" size="sm">{{ __('lms_growth.subscriptions.cancel_immediate') }}</x-ui.button>
                </form>
                <form method="POST" action="{{ route('admin.lms.subscriptions.update', $subscription) }}" onsubmit="return confirm(@js(__('lms_growth.subscriptions.confirm_action')))">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="expire">
                    <x-ui.button type="submit" variant="danger" size="sm">{{ __('lms_growth.subscriptions.expire') }}</x-ui.button>
                </form>
                <form method="POST" action="{{ route('admin.lms.subscriptions.update', $subscription) }}" onsubmit="return confirm(@js(__('lms_growth.subscriptions.confirm_action')))">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="activate">
                    <x-ui.button type="submit" size="sm">{{ __('lms_growth.subscriptions.activate') }}</x-ui.button>
                </form>
            </div>
        @endif
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <x-ui.card class="p-5">
            <h2 class="mb-4 text-lg font-semibold text-slate-900 dark:text-white">{{ __('lms_growth.subscriptions.details') }}</h2>
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.student') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->user?->name ?? '—' }}</dd>
                    <dd class="text-xs text-slate-500">{{ $subscription->user?->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.plan') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->plan?->displayName() ?: ($subscription->plan_id ?? '—') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.status') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ __('lms_growth.statuses.'.$subscription->status) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.gateway') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->gateway ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.started_at') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->started_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.current_period_start') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->current_period_start?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.current_period_end') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->current_period_end?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.cancel_at_period_end') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->cancel_at_period_end ? __('lms_growth.common.yes') : __('lms_growth.common.no') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.cancelled_at') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->cancelled_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.ends_at') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->ends_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.created_at') }}</dt>
                    <dd class="mt-1 text-slate-800 dark:text-slate-200">{{ $subscription->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.fields.metadata') }}</dt>
                    <dd class="mt-1 break-words font-mono text-xs text-slate-600 dark:text-slate-300">{{ $subscription->metadata ? json_encode($subscription->metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '—' }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card class="p-5">
            <h2 class="mb-4 text-lg font-semibold text-slate-900 dark:text-white">{{ __('lms_growth.subscriptions.payments') }}</h2>
            @if ($payments->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10">
                            <tr>
                                <th class="py-2 pr-3">{{ __('lms_growth.fields.gateway') }}</th>
                                <th class="py-2 pr-3">{{ __('lms_growth.fields.value') }}</th>
                                <th class="py-2 pr-3">{{ __('lms_growth.fields.status') }}</th>
                                <th class="py-2">{{ __('lms_growth.fields.created_at') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @foreach ($payments as $payment)
                                <tr>
                                    <td class="py-2 pr-3">{{ $payment->gateway }}</td>
                                    <td class="py-2 pr-3">{{ lms_money($payment->amount, $payment->currency) }}</td>
                                    <td class="py-2 pr-3">{{ $payment->status }}</td>
                                    <td class="py-2">{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-slate-500">{{ __('lms_growth.subscriptions.no_payments') }}</p>
            @endif
        </x-ui.card>
    </div>
@endsection
