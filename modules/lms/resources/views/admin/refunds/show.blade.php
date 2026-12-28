@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    @php
        $currency = $refund->currency ?: \Modules\Lms\Support\Currency::base();
        $money = fn (int $minor) => \Modules\Lms\Support\Money::format($minor, $currency);
        $variant = match ($refund->status) {
            'completed' => 'emerald',
            'requested', 'under_review', 'approved', 'processing' => 'amber',
            'rejected', 'failed' => 'rose',
            default => 'slate',
        };
    @endphp

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <x-ui.button :href="route('admin.lms.refunds.index')" variant="outline" size="sm" icon="arrow-left">{{ __('lms_commerce.actions.back') }}</x-ui.button>
        <x-ui.badge :variant="$variant">{{ __('lms_commerce.refund_status.'.$refund->status) }}</x-ui.badge>
        <span class="text-sm text-slate-500">{{ $refund->requested_at?->format('Y-m-d H:i:s') }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <x-ui.card class="overflow-hidden">
                <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.refunds.items') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.item') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.amount') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.base_amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @forelse ($refund->items as $item)
                                <tr>
                                    <td class="px-5 py-3">{{ $item->orderItem?->name ?? '—' }}</td>
                                    <td class="px-5 py-3">{{ $money((int) $item->amount) }}</td>
                                    <td class="px-5 py-3">{{ lms_money((int) $item->base_amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">{{ __('lms_commerce.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="space-y-1 border-t border-slate-200/80 p-5 text-sm dark:border-white/10">
                    <p>{{ __('lms_commerce.fields.amount') }}: <strong>{{ $money((int) $refund->amount) }}</strong></p>
                    <p>{{ __('lms_commerce.fields.base_amount') }}: <strong>{{ lms_money((int) $refund->base_amount) }}</strong></p>
                    <p>{{ __('lms_commerce.fields.reason') }}: {{ $refund->reason }}</p>
                    @if ($refund->gateway_refund_id)
                        <p class="break-all">{{ __('lms_commerce.fields.gateway_refund_id') }}: {{ $refund->gateway_refund_id }}</p>
                    @endif
                    @if ($refund->notes)
                        <p>{{ __('lms_commerce.fields.notes') }}: {{ $refund->notes }}</p>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card class="overflow-hidden">
                <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.refunds.history') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.date') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.status') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.actor') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.note') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @forelse ($refund->histories as $history)
                                <tr>
                                    <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-500">{{ $history->created_at?->format('Y-m-d H:i:s') }}</td>
                                    <td class="px-5 py-3">
                                        {{ $history->from_status ? __('lms_commerce.refund_status.'.$history->from_status) : '—' }}
                                        &rarr;
                                        {{ __('lms_commerce.refund_status.'.$history->to_status) }}
                                    </td>
                                    <td class="px-5 py-3">{{ $history->actor?->name ?? '—' }}</td>
                                    <td class="px-5 py-3">{{ $history->note ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">{{ __('lms_commerce.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>

        <aside class="space-y-5">
            <x-ui.card class="space-y-1 p-5 text-sm">
                <p class="font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.fields.student') }}</p>
                <p>{{ $refund->user?->name ?? '—' }}</p>
                <p>{{ $refund->user?->email }}</p>
                @if ($refund->order)
                    <a href="{{ route('admin.lms.orders.show', $refund->order) }}" class="mt-2 inline-block text-indigo-600 hover:underline dark:text-indigo-400">{{ $refund->order->number }}</a>
                @endif
            </x-ui.card>

            @if ($canUpdate && count($actions) > 0)
                <x-ui.card class="space-y-3 p-5 text-sm">
                    <p class="font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.refunds.action') }}</p>
                    <form method="POST" action="{{ route('admin.lms.refunds.update', $refund) }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <textarea name="note" rows="3" placeholder="{{ __('lms_commerce.fields.note') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm dark:border-white/10 dark:bg-slate-900/60 dark:text-white">{{ old('note') }}</textarea>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($actions as $action)
                                <button type="submit" name="action" value="{{ $action['action'] }}" class="rounded-xl px-3 py-2 text-xs font-medium {{ $action['variant'] === 'danger' ? 'bg-rose-600 text-white' : ($action['variant'] === 'primary' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200') }}" onclick="return confirm(@js(__('lms.common.confirm')))">{{ $action['label'] }}</button>
                            @endforeach
                        </div>
                    </form>
                    <p class="text-xs text-slate-500">{{ __('lms_commerce.admin.refunds.status_hint') }}</p>
                </x-ui.card>
            @endif
        </aside>
    </div>
@endsection
