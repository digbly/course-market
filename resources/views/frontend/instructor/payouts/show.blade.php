@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title'){{ $title }}@endsection

@section('content')
    @php
        $tone = match ($payout->status) {
            'paid' => 'bg-emerald-50 text-emerald-700',
            'requested', 'under_review', 'approved', 'processing' => 'bg-amber-50 text-amber-700',
            'rejected', 'failed', 'cancelled' => 'bg-rose-50 text-rose-700',
            default => 'bg-slate-100 text-slate-600',
        };
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ lms_route('instructor.payouts.index') }}" class="text-xs font-medium text-indigo-600 hover:underline">&larr; {{ __('lms_commerce.actions.back') }}</a>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $payout->reference() }}</h1>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-medium {{ $tone }}">{{ __('lms_commerce.payout_status.'.$payout->status) }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_commerce.instructor.payouts.history') }}</h2>
            <div class="space-y-2 text-sm">
                @foreach ($payout->histories as $history)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2">
                        <span class="text-slate-700">{{ $history->from_status ? __('lms_commerce.payout_status.'.$history->from_status) : '—' }} &rarr; {{ __('lms_commerce.payout_status.'.$history->to_status) }}</span>
                        <span class="text-xs text-slate-500">{{ $history->created_at?->format('Y-m-d H:i') }}</span>
                        @if ($history->note)
                            <span class="w-full text-xs text-slate-500">{{ $history->note }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <aside class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
            <dl class="space-y-2">
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('lms_commerce.fields.amount') }}</dt><dd class="font-semibold">{{ lms_money((int) $payout->amount) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('lms_commerce.fields.requested_at') }}</dt><dd>{{ $payout->requested_at?->format('Y-m-d H:i') ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('lms_commerce.fields.paid_at') }}</dt><dd>{{ $payout->paid_at?->format('Y-m-d H:i') ?? '—' }}</dd></div>
            </dl>
            @if (! empty($payout->payout_details))
                <div class="mt-4 border-t border-slate-100 pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.instructor.payouts.details') }}</p>
                    <dl class="mt-1 space-y-1">
                        @foreach ($payout->payout_details as $key => $value)
                            @if (is_scalar($value))
                                <div class="flex gap-1 text-xs"><dt class="text-slate-500">{{ is_string($key) ? $key : '#' }}:</dt><dd class="break-all">{{ $value }}</dd></div>
                            @endif
                        @endforeach
                    </dl>
                </div>
            @endif
            @if ($payout->admin_note)
                <p class="mt-3 text-xs text-slate-500">{{ __('lms_commerce.fields.admin_note') }}: {{ $payout->admin_note }}</p>
            @endif
        </aside>
    </div>
@endsection
