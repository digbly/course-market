@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title'){{ $title }}@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.instructor.balance.subtitle') }}</p>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.buckets.pending') }}</p>
            <p class="mt-1 text-2xl font-bold text-amber-600">{{ lms_money((int) $wallet->pending_balance) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('lms_commerce.instructor.balance.pending_hint') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.buckets.available') }}</p>
            <p class="mt-1 text-2xl font-bold text-emerald-600">{{ lms_money((int) $wallet->available_balance) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('lms_commerce.instructor.balance.available_hint') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.buckets.reserved') }}</p>
            <p class="mt-1 text-2xl font-bold text-indigo-600">{{ lms_money((int) $wallet->reserved_balance) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('lms_commerce.instructor.balance.reserved_hint') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.buckets.paid') }}</p>
            <p class="mt-1 text-2xl font-bold text-violet-600">{{ lms_money((int) $wallet->paid_balance) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ __('lms_commerce.instructor.balance.paid_hint') }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">{{ __('lms_commerce.instructor.balance.ledger') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.date') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.type') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.bucket') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_commerce.fields.amount') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.description') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($entries as $entry)
                            <tr>
                                <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-500">{{ $entry->created_at?->format('Y-m-d H:i') }}</td>
                                <td class="px-5 py-3 text-xs">{{ __('lms_commerce.ledger_types.'.$entry->type) }}</td>
                                <td class="px-5 py-3 text-xs">{{ __('lms_commerce.buckets.'.$entry->bucket) }}</td>
                                <td class="px-5 py-3 text-right font-medium {{ $entry->amount < 0 ? 'text-rose-500' : 'text-emerald-600' }}">{{ ($entry->amount > 0 ? '+' : '').lms_money((int) $entry->amount) }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $entry->description ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">{{ __('lms_commerce.instructor.balance.empty_ledger') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $entries->links() }}</div>
        </div>

        <aside class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
            <h2 class="font-semibold text-slate-900">{{ __('lms_commerce.instructor.balance.payout_request') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('lms_commerce.instructor.balance.minimum', ['amount' => lms_money($minPayout)]) }}</p>
            <form method="POST" action="{{ lms_route('instructor.payouts.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="payout-amount" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.amount') }} ({{ \Modules\Lms\Support\Currency::base() }})</label>
                    <input id="payout-amount" type="text" name="amount" value="{{ old('amount') }}" placeholder="{{ __('lms_commerce.instructor.balance.amount_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">
                </div>
                <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_commerce.instructor.balance.submit') }}</button>
            </form>
            <a href="{{ lms_route('instructor.payouts.index') }}" class="mt-4 inline-block text-xs font-medium text-indigo-600 hover:underline">{{ __('lms_commerce.instructor.balance.view_payouts') }}</a>
        </aside>
    </div>
@endsection
