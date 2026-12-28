@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    @php
        $orderCurrency = $order->currency ?: \Modules\Lms\Support\Currency::base();
        $money = fn (int $minor) => \Modules\Lms\Support\Money::format($minor, $orderCurrency);
        $statusVariant = match ($order->status) {
            'paid' => 'emerald',
            'pending', 'processing' => 'amber',
            'cancelled', 'failed' => 'rose',
            'partially_refunded', 'refunded' => 'violet',
            default => 'slate',
        };
    @endphp

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <x-ui.button :href="route('admin.lms.orders.index')" variant="outline" size="sm" icon="arrow-left">{{ __('lms_commerce.actions.back') }}</x-ui.button>
        <x-ui.badge :variant="$statusVariant">{{ __('lms_commerce.order_status.'.$order->status) }}</x-ui.badge>
        <span class="text-sm text-slate-500">{{ $order->created_at?->format('Y-m-d H:i:s') }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-6">
            <x-ui.card class="overflow-hidden">
                <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.orders.items_snapshot') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.item') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.price') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.discount') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('lms_commerce.fields.total') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-slate-900 dark:text-white">{{ $item->name }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ __('lms_commerce.types.'.$item->item_type) }}
                                            @if ($item->instructor) · {{ $item->instructor->name }} @endif
                                        </p>
                                        @if ($item->commission_policy)
                                            <p class="mt-1 text-[11px] text-slate-500">
                                                {{ __('lms_commerce.fields.commission') }}: {{ $item->commission_rate }}%
                                                @if ((int) $item->commission_fixed > 0) + {{ lms_money((int) $item->commission_fixed) }} @endif
                                                · {{ __('lms_commerce.fields.bearer') }}: {{ __('lms_commerce.bearers.'.($item->commission_policy['discount_bearer'] ?? 'platform')) }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        {{ $money((int) $item->price) }}
                                        <p class="text-xs text-slate-500">{{ lms_money((int) $item->base_price) }}</p>
                                    </td>
                                    <td class="px-5 py-4">{{ $item->discount_amount > 0 ? '-'.$money((int) $item->discount_amount) : '—' }}</td>
                                    <td class="px-5 py-4 text-right">
                                        {{ $money((int) $item->total) }}
                                        <p class="text-xs text-slate-500">
                                            {{ __('lms_commerce.fields.instructor_earnings') }}: {{ lms_money((int) $item->instructor_earnings) }}
                                        </p>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="space-y-1 border-t border-slate-200/80 p-5 text-right text-sm dark:border-white/10">
                    <p>{{ __('lms_commerce.fields.subtotal') }}: {{ $money((int) $order->subtotal) }} <span class="text-xs text-slate-500">({{ lms_money((int) $order->base_subtotal) }})</span></p>
                    <p>{{ __('lms_commerce.fields.discount') }}@if ($order->coupon_code) ({{ $order->coupon_code }})@endif: -{{ $money((int) $order->discount_total) }} <span class="text-xs text-slate-500">(-{{ lms_money((int) $order->base_discount_total) }})</span></p>
                    <p class="text-lg font-semibold">{{ __('lms_commerce.fields.total') }}: {{ $money((int) $order->total) }} <span class="text-xs font-normal text-slate-500">({{ lms_money((int) $order->base_total) }})</span></p>
                </div>
            </x-ui.card>

            <x-ui.card class="overflow-hidden">
                <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.orders.payments') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.reference') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.gateway') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.amount') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.status') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @forelse ($order->payments as $payment)
                                <tr>
                                    <td class="px-5 py-3 break-all">{{ $payment->reference ?: '—' }}</td>
                                    <td class="px-5 py-3">{{ $payment->gateway }}</td>
                                    <td class="px-5 py-3">{{ $money((int) $payment->amount) }}</td>
                                    <td class="px-5 py-3">{{ __('lms_commerce.payment_status.'.$payment->status) }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">{{ __('lms_commerce.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>

            <x-ui.card class="overflow-hidden">
                <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.orders.refunds') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.reference') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.amount') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.status') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @forelse ($order->refunds as $refund)
                                <tr>
                                    <td class="px-5 py-3">
                                        <a href="{{ route('admin.lms.refunds.show', $refund) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $refund->reference() }}</a>
                                    </td>
                                    <td class="px-5 py-3">{{ $money((int) $refund->amount) }}</td>
                                    <td class="px-5 py-3">{{ __('lms_commerce.refund_status.'.$refund->status) }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $refund->created_at?->format('Y-m-d H:i') }}</td>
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
                <p class="font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.orders.customer_info') }}</p>
                <p>{{ $order->user?->name ?? '—' }}</p>
                <p>{{ $order->email }}</p>
                @if (! empty($order->billing['address']))
                    <p class="text-slate-500">{{ $order->billing['address'] }}</p>
                @endif
                @if ($order->notes)
                    <p class="text-slate-500">{{ $order->notes }}</p>
                @endif
            </x-ui.card>

            <x-ui.card class="space-y-2 p-5 text-sm">
                <p class="font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.orders.payment_info') }}</p>
                <p>{{ __('lms_commerce.fields.payment_method') }}: {{ $order->paymentMethod?->displayName() ?? '—' }}</p>
                <p>{{ __('lms_commerce.fields.coupon') }}: {{ $order->coupon_code ?: '—' }}</p>
                <p>{{ __('lms_commerce.fields.affiliate') }}: {{ $order->affiliate_code ?: '—' }}</p>
                <p>{{ __('lms_commerce.fields.paid_at') }}: {{ $order->paid_at?->format('Y-m-d H:i') ?? '—' }}</p>
                <p>{{ __('lms_commerce.fields.currency') }}: {{ $orderCurrency }} ({{ $order->exchange_rate }})</p>
            </x-ui.card>

            @if ($canUpdate && count($transitions) > 0)
                <x-ui.card class="space-y-3 p-5 text-sm">
                    <p class="font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.orders.status_update') }}</p>
                    @foreach ($transitions as $next)
                        @continue(in_array($next, ['paid', 'partially_refunded', 'refunded'], true))
                        <form method="POST" action="{{ route('admin.lms.orders.update', $order) }}" class="space-y-2" onsubmit="return confirm(@js(__('lms.common.confirm')))">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="{{ $next }}">
                            <input type="text" name="note" placeholder="{{ __('lms_commerce.fields.note') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm dark:border-white/10 dark:bg-slate-900/60 dark:text-white">
                            <x-ui.button type="submit" size="sm" :variant="$next === 'cancelled' ? 'danger' : 'primary'">{{ __('lms_commerce.order_status.'.$next) }}</x-ui.button>
                        </form>
                    @endforeach
                </x-ui.card>
            @endif
        </aside>
    </div>
@endsection
