@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    @php
        $variant = match ($payout->status) {
            'paid' => 'emerald',
            'requested', 'under_review', 'approved', 'processing' => 'amber',
            'rejected', 'failed', 'cancelled' => 'rose',
            default => 'slate',
        };
    @endphp

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <x-ui.button :href="route('admin.lms.payouts.index')" variant="outline" size="sm" icon="arrow-left">{{ __('lms_commerce.actions.back') }}</x-ui.button>
        <x-ui.badge :variant="$variant">{{ __('lms_commerce.payout_status.'.$payout->status) }}</x-ui.badge>
        <span class="text-sm text-slate-500">{{ $payout->created_at?->format('Y-m-d H:i:s') }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <x-ui.card class="p-5">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.user') }}</dt>
                        <dd class="mt-1">{{ $payout->user?->name ?? '—' }} · {{ $payout->user?->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.amount') }}</dt>
                        <dd class="mt-1 font-semibold">{{ lms_money((int) $payout->amount) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.requested_at') }}</dt>
                        <dd class="mt-1">{{ $payout->requested_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.paid_at') }}</dt>
                        <dd class="mt-1">{{ $payout->paid_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                </dl>
                @if ($payout->admin_note)
                    <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">{{ __('lms_commerce.fields.admin_note') }}: {{ $payout->admin_note }}</p>
                @endif
            </x-ui.card>

            <x-ui.card class="p-5">
                <h2 class="mb-2 text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.payouts.details') }}</h2>
                @if (! empty($payout->payout_details))
                    <dl class="space-y-1 text-sm">
                        @foreach ($payout->payout_details as $key => $value)
                            @if (is_scalar($value))
                                <div class="flex gap-2">
                                    <dt class="text-slate-500">{{ is_string($key) ? $key : '#' }}:</dt>
                                    <dd class="break-all">{{ $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                @else
                    <p class="text-sm text-slate-500">{{ __('lms_commerce.empty') }}</p>
                @endif
            </x-ui.card>

            <x-ui.card class="overflow-hidden">
                <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.payouts.history') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.date') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.status') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.actor') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.note') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @forelse ($payout->histories as $history)
                                <tr>
                                    <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-500">{{ $history->created_at?->format('Y-m-d H:i:s') }}</td>
                                    <td class="px-5 py-3">
                                        {{ $history->from_status ? __('lms_commerce.payout_status.'.$history->from_status) : '—' }}
                                        &rarr;
                                        {{ __('lms_commerce.payout_status.'.$history->to_status) }}
                                    </td>
                                    <td class="px-5 py-3">{{ $history->actor?->name ?? '—' }}</td>
                                    <td class="px-5 py-3">{{ $history->note ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">{{ __('lms_commerce.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>

        <aside class="space-y-5">
            @if ($canUpdate && count($transitions) > 0)
                <x-ui.card class="space-y-3 p-5 text-sm">
                    <p class="font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.payouts.update_status') }}</p>
                    <form method="POST" action="{{ route('admin.lms.payouts.update', $payout) }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <textarea name="note" rows="3" placeholder="{{ __('lms_commerce.fields.admin_note') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm dark:border-white/10 dark:bg-slate-900/60 dark:text-white">{{ old('note') }}</textarea>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($transitions as $next)
                                <button type="submit" name="status" value="{{ $next }}" class="rounded-xl px-3 py-2 text-xs font-medium {{ in_array($next, ['rejected', 'failed', 'cancelled'], true) ? 'bg-rose-600 text-white' : 'bg-indigo-600 text-white' }}" onclick="return confirm(@js(__('lms.common.confirm')))">{{ __('lms_commerce.payout_status.'.$next) }}</button>
                            @endforeach
                        </div>
                    </form>
                </x-ui.card>
            @endif
        </aside>
    </div>
@endsection
