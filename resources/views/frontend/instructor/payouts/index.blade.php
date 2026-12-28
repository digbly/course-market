@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title'){{ $title }}@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.instructor.payouts.subtitle') }}</p>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div>
            @if ($payouts->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">{{ __('lms_commerce.instructor.payouts.empty') }}</div>
            @else
                <div class="space-y-4">
                    @foreach ($payouts as $payout)
                        @php
                            $tone = match ($payout->status) {
                                'paid' => 'bg-emerald-50 text-emerald-700',
                                'requested', 'under_review', 'approved', 'processing' => 'bg-amber-50 text-amber-700',
                                'rejected', 'failed', 'cancelled' => 'bg-rose-50 text-rose-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <div class="rounded-2xl border border-slate-200 bg-white p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <a href="{{ lms_route('instructor.payouts.show', $payout) }}" class="font-mono text-sm font-semibold text-indigo-600 hover:underline">{{ $payout->reference() }}</a>
                                    <p class="text-xs text-slate-500">{{ $payout->requested_at?->format('Y-m-d H:i') }}</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $tone }}">{{ __('lms_commerce.payout_status.'.$payout->status) }}</span>
                                    <span class="text-base font-semibold text-slate-900">{{ lms_money((int) $payout->amount) }}</span>
                                </div>
                            </div>
                            @if ($payout->admin_note)
                                <p class="mt-2 text-xs text-slate-500">{{ __('lms_commerce.fields.admin_note') }}: {{ $payout->admin_note }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="mt-6">{{ $payouts->links() }}</div>
            @endif
        </div>

        <aside class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.buckets.available') }}</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600">{{ lms_money((int) $wallet->available_balance) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ __('lms_commerce.instructor.balance.minimum', ['amount' => lms_money($minPayout)]) }}</p>
                <a href="{{ lms_route('instructor.balance.index') }}" class="mt-3 inline-block text-xs font-medium text-indigo-600 hover:underline">{{ __('lms_commerce.instructor.balance.title') }}</a>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                <h2 class="font-semibold text-slate-900">{{ __('lms_commerce.instructor.payouts.submit_request') }}</h2>
                <form method="POST" action="{{ lms_route('instructor.payouts.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="payout-amount" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.amount') }} ({{ \Modules\Lms\Support\Currency::base() }})</label>
                        <input id="payout-amount" type="text" name="amount" value="{{ old('amount') }}" placeholder="{{ __('lms_commerce.instructor.balance.amount_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="payout-details" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.instructor.payouts.details') }}</label>
                        <textarea id="payout-details" name="details" rows="2" placeholder="{{ __('lms_commerce.instructor.payouts.details_hint') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">{{ old('details') }}</textarea>
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_commerce.instructor.payouts.submit') }}</button>
                </form>
            </div>
        </aside>
    </div>
@endsection
