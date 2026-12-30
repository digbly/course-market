@extends('frontend.layout')

@section('title'){{ $title }}@endsection

@section('content')
    @php
        $currency = $order->currency ?: \Modules\Lms\Support\Currency::base();
        $money = fn (int $minor) => \Modules\Lms\Support\Money::format($minor, $currency);
        $status = $order->status;
        $statusKey = match ($status) {
            \Modules\Lms\Models\Order::STATUS_PAID => 'paid',
            \Modules\Lms\Models\Order::STATUS_PENDING, \Modules\Lms\Models\Order::STATUS_PROCESSING => 'pending',
            \Modules\Lms\Models\Order::STATUS_CANCELLED => 'cancelled',
            \Modules\Lms\Models\Order::STATUS_FAILED => 'failed',
            \Modules\Lms\Models\Order::STATUS_PARTIALLY_REFUNDED => 'partially_refunded',
            \Modules\Lms\Models\Order::STATUS_REFUNDED => 'refunded',
            default => 'pending',
        };
        $tone = match ($statusKey) {
            'paid' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'pending' => 'border-amber-200 bg-amber-50 text-amber-800',
            'cancelled', 'failed' => 'border-rose-200 bg-rose-50 text-rose-800',
            default => 'border-slate-200 bg-slate-50 text-slate-700',
        };
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <div class="mx-auto max-w-3xl">
        @if ($cancelled)
            <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                {{ __('lms_commerce.result.cancelled_note') }}
            </div>
        @endif
        <div class="rounded-2xl border {{ $tone }} p-6 text-center">
            <p class="text-xs font-semibold uppercase tracking-wide">{{ __('lms_commerce.result.eyebrow') }}</p>
            <h1 class="mt-2 text-2xl font-bold">{{ __('lms_commerce.result.'.$statusKey.'.title') }}</h1>
            <p class="mt-2 text-sm">{{ __('lms_commerce.result.'.$statusKey.'.body', ['number' => $order->number]) }}</p>
            <p class="mt-4 font-mono text-sm font-semibold">{{ $order->number }}</p>
        </div>

        @if ($statusKey === 'pending')
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                {{ __('lms_commerce.result.pending.note') }}
            </div>
        @endif

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-100 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="py-2">{{ __('lms_commerce.fields.item') }}</th>
                        <th class="py-2 text-right">{{ __('lms_commerce.fields.total') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($order->items as $item)
                        <tr>
                            <td class="py-3">
                                <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                <p class="text-xs text-slate-500">{{ __('lms_commerce.types.'.$item->item_type) }}</p>
                            </td>
                            <td class="py-3 text-right font-medium">{{ $money((int) $item->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <dl class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('lms_commerce.fields.subtotal') }}</dt><dd>{{ $money((int) $order->subtotal) }}</dd></div>
                @if ((int) $order->discount_total > 0)
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('lms_commerce.fields.discount') }}</dt><dd class="text-emerald-600">-{{ $money((int) $order->discount_total) }}</dd></div>
                @endif
                <div class="flex justify-between border-t border-slate-100 pt-3 text-base"><dt class="font-semibold">{{ __('lms_commerce.fields.total') }}</dt><dd class="font-bold">{{ $money((int) $order->total) }}</dd></div>
            </dl>
            @if ($order->payments->isNotEmpty())
                <div class="mt-4 border-t border-slate-100 pt-4 text-xs text-slate-500">
                    @foreach ($order->payments as $payment)
                        <p>{{ __('lms_commerce.fields.reference') }}: {{ $payment->reference ?: '—' }} · {{ __('lms_commerce.payment_status.'.$payment->status) }}</p>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            @if ($statusKey === 'pending' && $order->status === \Modules\Lms\Models\Order::STATUS_PENDING && (int) $order->total > 0)
                <form method="POST" action="{{ lms_route('checkout.pay', ['order' => $order->number]) }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_commerce.result.retry_payment') }}</button>
                </form>
            @endif
            @if ($statusKey === 'pending')
                <a href="{{ lms_route('checkout.result', ['order' => $order->number]) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_commerce.result.refresh') }}</a>
            @endif
            @if ($statusKey === 'paid')
                <a href="{{ lms_route('student.orders.show', $order) }}" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_commerce.result.view_order') }}</a>
                <a href="{{ lms_route('student.courses.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_commerce.result.view_courses') }}</a>
            @else
                <a href="{{ lms_route('student.orders.show', $order) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_commerce.result.view_order') }}</a>
                <a href="{{ lms_route('cart.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_commerce.cart.continue_shopping') }}</a>
            @endif
        </div>
    </div>
    </div>
@endsection
