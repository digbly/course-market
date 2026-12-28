@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title'){{ $title }}@endsection

@section('content')
    @php
        $currency = $order->currency ?: \Modules\Lms\Support\Currency::base();
        $money = fn (int $minor) => \Modules\Lms\Support\Money::format($minor, $currency);
        $tone = match ($order->status) {
            'paid' => 'bg-emerald-50 text-emerald-700',
            'pending', 'processing' => 'bg-amber-50 text-amber-700',
            'cancelled', 'failed' => 'bg-rose-50 text-rose-700',
            'partially_refunded', 'refunded' => 'bg-violet-50 text-violet-700',
            default => 'bg-slate-100 text-slate-600',
        };
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ lms_route('student.orders.index') }}" class="text-xs font-medium text-indigo-600 hover:underline">&larr; {{ __('lms_commerce.orders.back') }}</a>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $order->number }}</h1>
            <p class="text-xs text-slate-500">{{ __('lms_commerce.fields.created_at') }}: {{ $order->created_at?->format('Y-m-d H:i') }}</p>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-medium {{ $tone }}">{{ __('lms_commerce.order_status.'.$order->status) }}</span>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.item') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.price') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.discount') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_commerce.fields.total') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                    <p class="text-xs text-slate-500">{{ __('lms_commerce.types.'.$item->item_type) }}</p>
                                </td>
                                <td class="px-5 py-4">{{ $money((int) $item->price) }}</td>
                                <td class="px-5 py-4">{{ $item->discount_amount > 0 ? '-'.$money((int) $item->discount_amount) : '—' }}</td>
                                <td class="px-5 py-4 text-right">{{ $money((int) $item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="space-y-1 border-t border-slate-100 p-5 text-right text-sm">
                    <p>{{ __('lms_commerce.fields.subtotal') }}: {{ $money((int) $order->subtotal) }}</p>
                    <p>{{ __('lms_commerce.fields.discount') }}@if ($order->coupon_code) ({{ $order->coupon_code }})@endif: -{{ $money((int) $order->discount_total) }}</p>
                    <p class="text-base font-bold">{{ __('lms_commerce.fields.total') }}: {{ $money((int) $order->total) }}</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">{{ __('lms_commerce.orders.payments') }}</h2>
                <div class="mt-3 space-y-2 text-sm">
                    @forelse ($order->payments as $payment)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2">
                            <span class="font-mono text-xs break-all">{{ $payment->reference ?: '—' }}</span>
                            <span class="text-xs text-slate-500">{{ $money((int) $payment->amount) }}</span>
                            <span class="text-xs font-medium">{{ __('lms_commerce.payment_status.'.$payment->status) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('lms_commerce.empty') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5" id="refund">
                <h2 class="text-base font-semibold text-slate-900">{{ __('lms_commerce.orders.refund_request') }}</h2>

                @if ($activeRefund)
                    <p class="mt-2 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ __('lms_commerce.orders.refund_pending', ['status' => __('lms_commerce.refund_status.'.$activeRefund->status)]) }}</p>
                @endif

                @foreach ($order->refunds as $refund)
                    <div class="mt-3 rounded-xl border border-slate-100 p-3 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-medium">{{ $refund->reference() }}</span>
                            <span class="text-xs font-medium">{{ __('lms_commerce.refund_status.'.$refund->status) }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $money((int) $refund->amount) }} · {{ $refund->requested_at?->format('Y-m-d H:i') }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $refund->reason }}</p>
                    </div>
                @endforeach

                @if ($canRequestRefund && ! $activeRefund)
                    <form method="POST" action="{{ lms_route('student.refunds.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <input type="hidden" name="order" value="{{ $order->id }}">
                        @if ($refundableItems !== [])
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.orders.refund_items') }}</p>
                                <div class="space-y-2">
                                    @foreach ($refundableItems as $entry)
                                        <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                            <span class="flex items-center gap-2">
                                                <input type="checkbox" name="items[]" value="{{ $entry['item']->id }}" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                                <span>{{ $entry['item']->name }}</span>
                                            </span>
                                            <span class="text-xs text-slate-500">{{ $money((int) $entry['remaining']) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div>
                            <label for="refund-amount" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.orders.refund_amount') }}</label>
                            <input id="refund-amount" type="text" name="amount" value="{{ old('amount') }}" placeholder="{{ __('lms_commerce.orders.refund_amount_hint', ['max' => $money((int) $remaining)]) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">
                            <p class="mt-1 text-xs text-slate-500">{{ __('lms_commerce.orders.refund_amount_help', ['amount' => $money((int) $remaining)]) }}</p>
                        </div>
                        <div>
                            <label for="refund-reason" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.reason') }}</label>
                            <textarea id="refund-reason" name="reason" rows="3" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">{{ old('reason') }}</textarea>
                        </div>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_commerce.orders.refund_submit') }}</button>
                    </form>
                @elseif (! $order->isRefundable())
                    <p class="mt-2 text-xs text-slate-500">{{ __('lms_commerce.orders.refund_unavailable_status') }}</p>
                @elseif (! $withinWindow)
                    <p class="mt-2 text-xs text-slate-500">{{ __('lms_commerce.orders.refund_window_closed', ['days' => $refundWindowDays]) }}</p>
                @endif

                @if ($refundWindowDays > 0)
                    <p class="mt-4 text-xs text-slate-400">{{ __('lms_commerce.orders.refund_window_note', ['days' => $refundWindowDays]) }}</p>
                @endif
                @if ($refundPolicy)
                    <p class="mt-2 whitespace-pre-line text-xs text-slate-500">{{ $refundPolicy }}</p>
                @endif
            </div>
        </div>

        <aside class="space-y-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                <p class="font-semibold text-slate-900">{{ __('lms_commerce.orders.payment_details') }}</p>
                <p class="mt-2 text-slate-600">{{ __('lms_commerce.fields.payment_method') }}: {{ $order->paymentMethod?->displayName() ?? '—' }}</p>
                <p class="mt-1 text-slate-600">{{ __('lms_commerce.fields.paid_at') }}: {{ $order->paid_at?->format('Y-m-d H:i') ?? '—' }}</p>
                <p class="mt-1 text-slate-600">{{ __('lms_commerce.fields.coupon') }}: {{ $order->coupon_code ?: '—' }}</p>
                <p class="mt-1 text-slate-600">{{ __('lms_commerce.fields.currency') }}: {{ $currency }}</p>
                @if ($order->status === \Modules\Lms\Models\Order::STATUS_PENDING)
                    <a href="{{ lms_route('checkout.result', ['order' => $order->number]) }}" class="mt-4 inline-flex rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-medium text-white">{{ __('lms_commerce.orders.pay_now') }}</a>
                @endif
            </div>
        </aside>
    </div>
@endsection
