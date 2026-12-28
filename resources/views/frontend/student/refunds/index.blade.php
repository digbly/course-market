@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title'){{ $title }}@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.refunds.subtitle') }}</p>
    </div>

    @if ($refunds->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">{{ __('lms_commerce.refunds.empty') }}</div>
    @else
        <div class="space-y-4">
            @foreach ($refunds as $refund)
                @php
                    $currency = $refund->currency ?: \Modules\Lms\Support\Currency::base();
                    $tone = match ($refund->status) {
                        'completed' => 'bg-emerald-50 text-emerald-700',
                        'requested', 'under_review', 'approved', 'processing' => 'bg-amber-50 text-amber-700',
                        'rejected', 'failed' => 'bg-rose-50 text-rose-700',
                        default => 'bg-slate-100 text-slate-600',
                    };
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-mono text-sm font-semibold text-slate-900">{{ $refund->reference() }}</p>
                            @if ($refund->order)
                                <a href="{{ lms_route('student.orders.show', $refund->order) }}" class="text-xs text-indigo-600 hover:underline">{{ __('lms_commerce.fields.order') }}: {{ $refund->order->number }}</a>
                            @endif
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $tone }}">{{ __('lms_commerce.refund_status.'.$refund->status) }}</span>
                            <span class="text-base font-semibold text-slate-900">{{ \Modules\Lms\Support\Money::format((int) $refund->amount, $currency) }}</span>
                        </div>
                    </div>
                    <p class="mt-3 text-sm text-slate-600">{{ $refund->reason }}</p>
                    @if ($refund->notes)
                        <p class="mt-2 text-xs text-slate-500">{{ __('lms_commerce.fields.notes') }}: {{ $refund->notes }}</p>
                    @endif
                    @if ($refund->items->isNotEmpty())
                        <div class="mt-3 flex flex-wrap gap-2 text-xs text-slate-500">
                            @foreach ($refund->items as $item)
                                <span class="rounded-lg bg-slate-50 px-2.5 py-1">{{ $item->orderItem?->name ?? '—' }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($refund->histories->isNotEmpty())
                        <div class="mt-4 space-y-1 border-t border-slate-100 pt-3 text-xs text-slate-500">
                            @foreach ($refund->histories as $history)
                                <p>{{ $history->created_at?->format('Y-m-d H:i') }} · {{ __('lms_commerce.refund_status.'.$history->to_status) }}@if ($history->note) — {{ $history->note }}@endif</p>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $refunds->links() }}</div>
    @endif
@endsection
