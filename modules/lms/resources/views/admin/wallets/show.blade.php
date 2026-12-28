@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <x-ui.button :href="route('admin.lms.wallets.index')" variant="outline" size="sm" icon="arrow-left">{{ __('lms_commerce.actions.back') }}</x-ui.button>
        <span class="text-sm text-slate-500">{{ __('lms_commerce.kinds.'.$wallet->kind) }} · {{ $wallet->user?->email }}</span>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (['pending' => (int) $wallet->pending_balance, 'available' => (int) $wallet->available_balance, 'reserved' => (int) $wallet->reserved_balance, 'paid' => (int) $wallet->paid_balance] as $bucket => $amount)
            <x-ui.card class="p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.buckets.'.$bucket) }}</p>
                <p class="mt-1 text-xl font-bold text-slate-900 dark:text-white">{{ lms_money($amount) }}</p>
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.card class="overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.wallets.ledger') }}</h2>
            <span class="text-xs text-slate-500">{{ __('lms_commerce.admin.wallets.immutable_note') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">{{ __('lms_commerce.fields.date') }}</th>
                        <th class="px-5 py-3">{{ __('lms_commerce.fields.type') }}</th>
                        <th class="px-5 py-3">{{ __('lms_commerce.fields.bucket') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('lms_commerce.fields.amount') }}</th>
                        <th class="px-5 py-3">{{ __('lms_commerce.fields.reference') }}</th>
                        <th class="px-5 py-3">{{ __('lms_commerce.fields.description') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-500">{{ $entry->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-5 py-3 font-mono text-xs">{{ $entry->type }}</td>
                            <td class="px-5 py-3">{{ __('lms_commerce.buckets.'.$entry->bucket) }}</td>
                            <td class="px-5 py-3 text-right font-medium {{ $entry->amount < 0 ? 'text-rose-500' : 'text-emerald-600 dark:text-emerald-400' }}">{{ ($entry->amount > 0 ? '+' : '').lms_money((int) $entry->amount) }}</td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $entry->reference_type }} {{ $entry->reference_id }}</td>
                            <td class="px-5 py-3 text-sm text-slate-600 dark:text-slate-300">{{ $entry->description ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">{{ __('lms_commerce.admin.wallets.empty_ledger') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$entries" />
    </x-ui.card>
@endsection
