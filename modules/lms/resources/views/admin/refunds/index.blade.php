@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('lms_commerce.admin.refunds.search')" />
        </div>
        <div class="w-48">
            <x-ui.select name="status">
                <option value="">{{ __('lms_commerce.fields.status') }}</option>
                @foreach (\Modules\Lms\Models\Refund::STATUSES as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('lms_commerce.refund_status.'.$status) }}</option>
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
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.order') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.student') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.amount') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($refunds as $refund)
                        @php
                            $variant = match ($refund->status) {
                                'completed' => 'emerald',
                                'requested', 'under_review', 'approved', 'processing' => 'amber',
                                'rejected', 'failed' => 'rose',
                                default => 'slate',
                            };
                        @endphp
                        <tr>
                            <td class="px-6 py-4 font-medium">
                                <a href="{{ route('admin.lms.refunds.show', $refund) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $refund->reference() }}</a>
                            </td>
                            <td class="px-6 py-4">
                                @if ($refund->order)
                                    <a href="{{ route('admin.lms.orders.show', $refund->order) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $refund->order->number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <p>{{ $refund->user?->name ?? '—' }}</p>
                                <p class="text-xs text-slate-500">{{ $refund->user?->email }}</p>
                            </td>
                            <td class="px-6 py-4">{{ \Modules\Lms\Support\Money::format((int) $refund->amount, $refund->currency ?: \Modules\Lms\Support\Currency::base()) }}</td>
                            <td class="px-6 py-4"><x-ui.badge :variant="$variant">{{ __('lms_commerce.refund_status.'.$refund->status) }}</x-ui.badge></td>
                            <td class="px-6 py-4 text-xs text-slate-500">{{ $refund->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_commerce.admin.refunds.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$refunds" />
    </x-ui.card>
@endsection
