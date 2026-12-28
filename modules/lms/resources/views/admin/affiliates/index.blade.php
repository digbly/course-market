@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => $title])

    <form method="GET" action="{{ route('admin.lms.affiliates.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="q" :value="$filters['q']" :placeholder="__('lms_growth.affiliates.search_placeholder')" />
        </div>
        <div class="w-full sm:w-48">
            <x-ui.select name="status" onchange="this.form.requestSubmit()">
                <option value="">{{ __('lms_growth.affiliates.all_statuses') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('lms_growth.statuses.'.$status) }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms_growth.common.search') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.user') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.referral_code') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.commission_rate') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.clicks') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.conversions') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.earnings') }}</th>
                        @if ($abilities['update'])
                            <th class="px-6 py-3">{{ __('lms_growth.common.actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($affiliates as $affiliate)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $affiliate->user?->name ?? '—' }}</div>
                                <div class="text-xs text-slate-500">{{ $affiliate->user?->email }}</div>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs">{{ $affiliate->referral_code }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $variant = match ($affiliate->status) {
                                        'approved' => 'emerald',
                                        'pending' => 'amber',
                                        'rejected' => 'rose',
                                        'suspended' => 'slate',
                                        default => 'slate',
                                    };
                                @endphp
                                <x-ui.badge :variant="$variant" size="sm">{{ __('lms_growth.statuses.'.$affiliate->status) }}</x-ui.badge>
                                @if ($affiliate->rejection_reason)
                                    <div class="mt-1 text-xs text-slate-500">{{ $affiliate->rejection_reason }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ number_format((float) $affiliate->effectiveRate(), 2) }}%</td>
                            <td class="px-6 py-4">{{ $affiliate->clicks_count }}</td>
                            <td class="px-6 py-4">{{ $affiliate->conversions_count }}</td>
                            <td class="px-6 py-4">{{ lms_money((int) ($affiliate->earnings_total ?? 0)) }}</td>
                            @if ($abilities['update'])
                                <td class="px-6 py-4">
                                    <form method="POST" action="{{ route('admin.lms.affiliates.update', $affiliate) }}" class="space-y-2">
                                        @csrf
                                        @method('PUT')
                                        <x-ui.select name="action" class="min-w-[10rem]">
                                            @foreach (['approve', 'reject', 'suspend', 'resume'] as $action)
                                                <option value="{{ $action }}">{{ __('lms_growth.affiliates.'.$action) }}</option>
                                            @endforeach
                                        </x-ui.select>
                                        <x-ui.input name="reason" :placeholder="__('lms_growth.fields.reason')" />
                                        <x-ui.input name="notes" :placeholder="__('lms_growth.fields.notes')" />
                                        <x-ui.button type="submit" size="sm" variant="secondary">{{ __('lms_growth.affiliates.update') }}</x-ui.button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $abilities['update'] ? 8 : 7 }}" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_growth.affiliates.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$affiliates" />
    </x-ui.card>
@endsection
