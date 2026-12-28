@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <div class="mb-4 grid gap-4 sm:grid-cols-2">
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.admin.payouts.summary_pending') }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ lms_money($pendingTotal) }}</p>
        </x-ui.card>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('lms_commerce.admin.payouts.search')" />
        </div>
        <div class="w-48">
            <x-ui.select name="status">
                <option value="">{{ __('lms_commerce.fields.status') }}</option>
                @foreach (\Modules\Lms\Models\PayoutRequest::STATUSES as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('lms_commerce.payout_status.'.$status) }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary" icon="filter">{{ __('lms_commerce.actions.filter') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.reference') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.user') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.amount') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($payouts as $payout)
                        @php
                            $variant = match ($payout->status) {
                                'paid' => 'emerald',
                                'requested', 'under_review', 'approved', 'processing' => 'amber',
                                'rejected', 'failed', 'cancelled' => 'rose',
                                default => 'slate',
                            };
                        @endphp
                        <tr>
                            <td class="px-6 py-4 font-medium">
                                <a href="{{ route('admin.lms.payouts.show', $payout) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $payout->reference() }}</a>
                            </td>
                            <td class="px-6 py-4">
                                <p>{{ $payout->user?->name ?? '—' }}</p>
                                <p class="text-xs text-slate-500">{{ $payout->user?->email }}</p>
                            </td>
                            <td class="px-6 py-4">{{ lms_money((int) $payout->amount) }}</td>
                            <td class="px-6 py-4"><x-ui.badge :variant="$variant">{{ __('lms_commerce.payout_status.'.$payout->status) }}</x-ui.badge></td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ $payout->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_commerce.admin.payouts.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$payouts" />
    </x-ui.card>
@endsection
