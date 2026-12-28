@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title'){{ $title }}@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.instructor.commissions.subtitle') }}</p>
    </div>

    <div class="mb-6 grid gap-4 md:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
            <h2 class="font-semibold text-slate-900">{{ __('lms_commerce.instructor.commissions.rules') }}</h2>
            <p class="mt-2 text-slate-600">{{ __('lms_commerce.instructor.commissions.global_rate') }}: <strong>{{ $globalRate }}%</strong> + {{ lms_money((int) $globalFixed) }}</p>
            <p class="mt-1 text-slate-600">{{ __('lms_commerce.instructor.commissions.instructor_rate') }}: <strong>{{ $instructorRate !== null ? $instructorRate.'%' : __('lms_commerce.instructor.commissions.default_rate') }}</strong></p>
            <p class="mt-2 text-xs text-slate-500">{{ __('lms_commerce.instructor.commissions.precedence') }}</p>
            @if ($courseOverrides->isNotEmpty())
                <div class="mt-3 border-t border-slate-100 pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.instructor.commissions.course_overrides') }}</p>
                    @foreach ($courseOverrides as $course)
                        <p class="mt-1 flex justify-between text-sm"><span class="truncate">{{ $course->displayName() }}</span><span class="font-medium">{{ $course->commission_rate }}%</span></p>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
            <h2 class="font-semibold text-slate-900">{{ __('lms_commerce.instructor.commissions.payout_note_title') }}</h2>
            <p class="mt-2 text-slate-600">{{ __('lms_commerce.instructor.commissions.payout_note') }}</p>
            <a href="{{ lms_route('instructor.balance.index') }}" class="mt-3 inline-block text-xs font-medium text-indigo-600 hover:underline">{{ __('lms_commerce.instructor.commissions.view_balance') }}</a>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">{{ __('lms_commerce.instructor.commissions.empty') }}</div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.item') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.order') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.base_price') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.commission_rate') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.commission_amount') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('lms_commerce.fields.instructor_earnings') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($items as $item)
                            @php $policy = $item->commission_policy ?? []; @endphp
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ __('lms_commerce.fields.source') }}: {{ $policy['source'] ?? '—' }}
                                        · {{ __('lms_commerce.fields.bearer') }}: {{ __('lms_commerce.bearers.'.($policy['discount_bearer'] ?? 'platform')) }}
                                    </p>
                                    @if ((int) $item->discount_amount > 0)
                                        <p class="text-xs text-slate-500">{{ __('lms_commerce.fields.discount') }}: {{ lms_money((int) ($policy['discount_base'] ?? 0)) }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if ($item->order)
                                        <span class="font-mono text-xs text-slate-600">{{ $item->order->number }}</span>
                                        <p class="text-xs text-slate-500">{{ __('lms_commerce.order_status.'.$item->order->status) }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">{{ lms_money((int) $item->base_price) }}</td>
                                <td class="px-5 py-4">{{ $item->commission_rate }}%@if ((int) $item->commission_fixed > 0) + {{ lms_money((int) $item->commission_fixed) }}@endif</td>
                                <td class="px-5 py-4">{{ lms_money((int) $item->commission_amount) }}</td>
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
