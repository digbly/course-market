@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <div class="mb-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (['pending' => 'amber', 'available' => 'emerald', 'reserved' => 'indigo', 'paid' => 'violet'] as $bucket => $variant)
            <x-ui.card class="p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.buckets.'.$bucket) }}</p>
                <p class="mt-1 text-xl font-bold text-slate-900 dark:text-white">{{ lms_money($totals[$bucket]) }}</p>
            </x-ui.card>
        @endforeach
    </div>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('lms_commerce.admin.wallets.search')" />
        </div>
        <div class="w-48">
            <x-ui.select name="kind">
                <option value="">{{ __('lms_commerce.fields.kind') }}</option>
                @foreach (\Modules\Lms\Models\Wallet::KINDS as $kind)
                    <option value="{{ $kind }}" @selected($filters['kind'] === $kind)>{{ __('lms_commerce.kinds.'.$kind) }}</option>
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
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.user') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.kind') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('lms_commerce.buckets.pending') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('lms_commerce.buckets.available') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('lms_commerce.buckets.reserved') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('lms_commerce.buckets.paid') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($wallets as $wallet)
                        <tr>
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.lms.wallets.show', $wallet) }}" class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">{{ $wallet->user?->name ?? $wallet->user_id }}</a>
                                <p class="text-xs text-slate-500">{{ $wallet->user?->email }}</p>
                            </td>
                            <td class="px-6 py-4">{{ __('lms_commerce.kinds.'.$wallet->kind) }}</td>
                            <td class="px-6 py-4 text-right">{{ lms_money((int) $wallet->pending_balance) }}</td>
                            <td class="px-6 py-4 text-right">{{ lms_money((int) $wallet->available_balance) }}</td>
                            <td class="px-6 py-4 text-right">{{ lms_money((int) $wallet->reserved_balance) }}</td>
                            <td class="px-6 py-4 text-right">{{ lms_money((int) $wallet->paid_balance) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_commerce.admin.wallets.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$wallets" />
    </x-ui.card>
@endsection
