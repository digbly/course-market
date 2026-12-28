@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('lms_commerce.admin.orders.search')" />
        </div>
        <div class="w-44">
            <x-ui.select name="status">
                <option value="">{{ __('lms_commerce.fields.status') }}</option>
                @foreach (\Modules\Lms\Models\Order::STATUSES as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('lms_commerce.order_status.'.$status) }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-52">
            <x-ui.select name="payment_method_id">
                <option value="">{{ __('lms_commerce.fields.payment_method') }}</option>
                @foreach ($methods as $method)
                    <option value="{{ $method->id }}" @selected($filters['payment_method_id'] === $method->id)>{{ $method->displayName() }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-40">
            <x-ui.input name="from" type="date" :value="$filters['from']" :label="__('lms_commerce.fields.from')" />
        </div>
        <div class="w-40">
            <x-ui.input name="to" type="date" :value="$filters['to']" :label="__('lms_commerce.fields.to')" />
        </div>
        <x-ui.button type="submit" variant="secondary" icon="filter">{{ __('lms_commerce.actions.filter') }}</x-ui.button>
    </form>

    <div class="mb-4 grid gap-4 sm:grid-cols-3">
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.admin.orders.total_paid') }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ lms_money($totalPaidBase) }}</p>
        </x-ui.card>
        <x-ui.card class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.orders') }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $orders->total() }}</p>
        </x-ui.card>
    </div>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.order') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.customer') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.items') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.total') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.payment_method') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($orders as $order)
                        @php
                            $statusVariant = match ($order->status) {
                                'paid' => 'emerald',
                                'pending', 'processing' => 'amber',
                                'cancelled', 'failed' => 'rose',
                                'partially_refunded', 'refunded' => 'violet',
                                default => 'slate',
                            };
                        @endphp
                        <tr>
                            <td class="px-6 py-4 font-medium">
                                <a href="{{ route('admin.lms.orders.show', $order) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $order->number }}</a>
                                <p class="text-xs text-slate-500">{{ $order->created_at?->format('Y-m-d H:i') }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-slate-900 dark:text-white">{{ $order->user?->name ?? '—' }}</p>
                                <p class="text-xs text-slate-500">{{ $order->email }}</p>
                            </td>
                            <td class="px-6 py-4">{{ $order->items->count() }}</td>
                            <td class="px-6 py-4">
                                {{ \Modules\Lms\Support\Money::format((int) $order->total, $order->currency ?: \Modules\Lms\Support\Currency::base()) }}
                                <p class="text-xs text-slate-500">{{ lms_money((int) $order->base_total) }}</p>
                            </td>
                            <td class="px-6 py-4"><x-ui.badge :variant="$statusVariant">{{ __('lms_commerce.order_status.'.$order->status) }}</x-ui.badge></td>
                            <td class="px-6 py-4">{{ $order->paymentMethod?->displayName() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_commerce.admin.orders.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$orders" />
    </x-ui.card>
@endsection
