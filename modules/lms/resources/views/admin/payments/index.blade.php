@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('lms_commerce.admin.payments.search')" />
        </div>
        <div class="w-48">
            <x-ui.select name="status">
                <option value="">{{ __('lms_commerce.fields.status') }}</option>
                @foreach (\Modules\Lms\Models\Payment::STATUSES as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('lms_commerce.payment_status.'.$status) }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-44">
            <x-ui.select name="gateway">
                <option value="">{{ __('lms_commerce.fields.gateway') }}</option>
                @foreach ($gateways as $key => $gateway)
                    <option value="{{ $key }}" @selected($filters['gateway'] === $key)>{{ $gateway->label() }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary" icon="filter">{{ __('lms_commerce.actions.filter') }}</x-ui.button>
    </form>

    <div class="mb-4 grid gap-4 sm:grid-cols-2">
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.admin.payments.total_base') }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ lms_money($totals['base']) }}</p>
        </x-ui.card>
    </div>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.reference') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.order') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.gateway') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.amount') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($payments as $payment)
                        @php
                            $variant = match ($payment->status) {
                                'succeeded' => 'emerald',
                                'pending', 'processing' => 'amber',
                                'failed' => 'rose',
                                'cancelled' => 'slate',
                                'refunded', 'partially_refunded' => 'violet',
                                default => 'slate',
                            };
                        @endphp
                        <tr>
                            <td class="px-6 py-4 break-all font-mono text-xs">{{ $payment->reference ?: '—' }}</td>
                            <td class="px-6 py-4">
                                @if ($payment->order)
                                    <a href="{{ route('admin.lms.orders.show', $payment->order) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $payment->order->number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                {{ $payment->paymentMethod?->displayName() ?? $payment->gateway }}
                                <p class="text-xs text-slate-500">{{ $payment->gateway }}</p>
                            </td>
                            <td class="px-6 py-4">
                                {{ \Modules\Lms\Support\Money::format((int) $payment->amount, $payment->currency ?: \Modules\Lms\Support\Currency::base()) }}
                                @if ($payment->base_amount)
                                    <p class="text-xs text-slate-500">{{ lms_money((int) $payment->base_amount) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4"><x-ui.badge :variant="$variant">{{ __('lms_commerce.payment_status.'.$payment->status) }}</x-ui.badge></td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_commerce.admin.payments.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$payments" />
    </x-ui.card>
@endsection
