@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title'){{ $title }}@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.orders.subtitle') }}</p>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    @if ($orders->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            {{ __('lms_commerce.orders.empty') }}
        </div>
    @else
        <div class="space-y-4">
            @foreach ($orders as $order)
                @php
                    $currency = $order->currency ?: \Modules\Lms\Support\Currency::base();
                    $tone = match ($order->status) {
                        'paid' => 'bg-emerald-50 text-emerald-700',
                        'pending', 'processing' => 'bg-amber-50 text-amber-700',
                        'cancelled', 'failed' => 'bg-rose-50 text-rose-700',
                        'partially_refunded', 'refunded' => 'bg-violet-50 text-violet-700',
                        default => 'bg-slate-100 text-slate-600',
                    };
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <a href="{{ lms_route('student.orders.show', $order) }}" class="font-mono text-sm font-semibold text-indigo-600 hover:underline">{{ $order->number }}</a>
                            <p class="mt-1 text-xs text-slate-500">{{ $order->created_at?->format('Y-m-d H:i') }} · {{ $order->items->count() }} {{ __('lms_commerce.fields.items') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $tone }}">{{ __('lms_commerce.order_status.'.$order->status) }}</span>
                            <span class="text-base font-semibold text-slate-900">{{ \Modules\Lms\Support\Money::format((int) $order->total, $currency) }}</span>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2 text-xs text-slate-500">
                        @foreach ($order->items as $item)
                            <span class="rounded-lg bg-slate-50 px-2.5 py-1">{{ $item->name }}</span>
                        @endforeach
                    </div>
                    <div class="mt-4 flex gap-2">
                        <a href="{{ lms_route('student.orders.show', $order) }}" class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-medium text-white">{{ __('lms_commerce.orders.view') }}</a>
                        @if ($order->status === \Modules\Lms\Models\Order::STATUS_PENDING)
                            <a href="{{ lms_route('checkout.result', ['order' => $order->number]) }}" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-medium text-slate-700">{{ __('lms_commerce.orders.pay_now') }}</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
@endsection
