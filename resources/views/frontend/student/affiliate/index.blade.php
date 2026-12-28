@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', $title)

@section('content')
    @php
        $applyUrl = \App\Support\Lms\PublicRoute::url('student.affiliate.store', [], 'student/affiliate');
        $approved = $affiliate !== null && $affiliate->isApproved();
    @endphp

    <div class="space-y-8">
        <header class="space-y-2">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="max-w-2xl text-sm text-slate-500">
                {{ __('lms_growth.student.affiliate.apply_hint', ['rate' => number_format((float) $commissionRate, 0)]) }}
            </p>
        </header>

        @if ($affiliate && $approved)
            <section class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm">
                <p class="text-sm font-semibold text-emerald-700">{{ __('lms_growth.student.affiliate.approved') }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ __('lms_growth.student.affiliate.approved_message') }}</p>

                <div class="mt-5 space-y-2">
                    <label for="affiliate-link" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.affiliate.referral_link') }}</label>
                    <div class="flex flex-wrap gap-2">
                        <input
                            id="affiliate-link"
                            type="text"
                            readonly
                            value="{{ $affiliate->referralUrl() }}"
                            class="min-w-[16rem] flex-1 rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-800"
                        >
                        <span class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-xs font-mono font-semibold text-slate-700">
                            {{ $affiliate->referral_code }}
                        </span>
                    </div>
                </div>

                <p class="mt-4 text-sm text-slate-600">
                    {{ __('lms_growth.student.affiliate.commission_rate') }}:
                    <span class="font-semibold text-slate-900">{{ number_format((float) $affiliate->effectiveRate(), 2) }}%</span>
                </p>
                <p class="mt-2 text-xs text-slate-500">
                    {{ __('lms_growth.student.affiliate.how_it_works', ['days' => $cookieDays]) }}
                </p>
            </section>

            @if (is_array($stats))
                <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.affiliate.clicks') }}</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['clicks'] }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.affiliate.conversions') }}</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['conversions'] }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.affiliate.revenue') }}</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ lms_money($stats['revenue']) }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.affiliate.pending_commission') }}</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ lms_money($stats['pending_commission']) }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.affiliate.wallet_pending') }}</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ lms_money($stats['wallet_pending']) }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.affiliate.wallet_available') }}</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ lms_money($stats['wallet_available']) }}</p>
                    </div>
                </section>
            @endif

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('lms_growth.student.affiliate.recent_conversions') }}</h2>
                @if ($conversions->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">{{ __('lms_growth.student.affiliate.no_conversions') }}</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="py-2 pr-4">{{ __('lms_growth.common.created_at') }}</th>
                                    <th class="py-2 pr-4">{{ __('lms_growth.fields.orders') }}</th>
                                    <th class="py-2 pr-4">{{ __('lms_growth.student.affiliate.revenue') }}</th>
                                    <th class="py-2 pr-4">{{ __('lms_growth.fields.earnings') }}</th>
                                    <th class="py-2">{{ __('lms_growth.fields.status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($conversions as $conversion)
                                    <tr>
                                        <td class="py-2 pr-4 text-slate-600">{{ $conversion->created_at?->format('Y-m-d') }}</td>
                                        <td class="py-2 pr-4 text-slate-700">{{ $conversion->order?->number ?? '—' }}</td>
                                        <td class="py-2 pr-4 text-slate-700">{{ lms_money((int) $conversion->base_sale_amount) }}</td>
                                        <td class="py-2 pr-4 font-medium text-slate-900">{{ lms_money((int) $conversion->commission_amount) }}</td>
                                        <td class="py-2 text-slate-600">{{ __('lms_growth.statuses.'.$conversion->status) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @else
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                @if ($affiliate === null)
                    <p class="text-sm text-slate-600">{{ __('lms_growth.student.affiliate.apply_hint', ['rate' => number_format((float) $commissionRate, 0)]) }}</p>
                @elseif ($affiliate->status === 'pending')
                    <p class="text-sm font-semibold text-amber-700">{{ __('lms_growth.student.affiliate.pending') }}</p>
                @elseif ($affiliate->status === 'rejected')
                    <p class="text-sm font-semibold text-rose-700">{{ __('lms_growth.student.affiliate.rejected') }}</p>
                    @if ($affiliate->rejection_reason)
                        <p class="mt-1 text-sm text-slate-600">{{ __('lms_growth.student.affiliate.reason') }}: {{ $affiliate->rejection_reason }}</p>
                    @endif
                @else
                    <p class="text-sm font-semibold text-slate-700">{{ __('lms_growth.student.affiliate.suspended') }}</p>
                    @if ($affiliate->rejection_reason)
                        <p class="mt-1 text-sm text-slate-600">{{ __('lms_growth.student.affiliate.reason') }}: {{ $affiliate->rejection_reason }}</p>
                    @endif
                @endif

                <form method="POST" action="{{ $applyUrl }}" class="mt-5">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                        {{ __('lms_growth.student.affiliate.apply_button') }}
                    </button>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-600 shadow-sm">
                {{ __('lms_growth.student.affiliate.how_it_works', ['days' => $cookieDays]) }}
            </section>
        @endif
    </div>
@endsection
