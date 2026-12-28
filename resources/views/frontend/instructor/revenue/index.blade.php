@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title'){{ $title }}@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.instructor.revenue.subtitle') }}</p>
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.from') }}</label>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.to') }}</label>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-2 text-sm font-medium text-white">{{ __('lms_commerce.actions.filter') }}</button>
        </form>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.instructor.revenue.total_earnings') }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ lms_money($totals['earnings']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.instructor.revenue.gross_sales') }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ lms_money($totals['gross']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.instructor.revenue.sales') }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $totals['sales'] }}</p>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">{{ __('lms_commerce.instructor.revenue.empty') }}</div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.item') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.order') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.date') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_commerce.fields.base_price') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_commerce.fields.instructor_earnings') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($items as $item)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                    <p class="text-xs text-slate-500">{{ __('lms_commerce.types.'.$item->item_type) }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($item->order)
                                        <span class="font-mono text-xs text-slate-600">{{ $item->order->number }}</span>
                                        <p class="text-xs text-slate-500">{{ __('lms_commerce.order_status.'.$item->order->status) }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-500">{{ $item->order?->paid_at?->format('Y-m-d') ?? $item->created_at?->format('Y-m-d') }}</td>
                                <td class="px-5 py-4 text-right">{{ lms_money((int) $item->base_price) }}</td>
                                <td class="px-5 py-4 text-right font-medium">{{ lms_money((int) $item->instructor_earnings) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
    @endif
@endsection
