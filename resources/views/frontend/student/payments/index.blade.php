@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title'){{ $title }}@endsection

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.payments.subtitle') }}</p>
    </div>

    @if ($payments->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">{{ __('lms_commerce.payments.empty') }}</div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.reference') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.order') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.payment_method') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.amount') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.status') }}</th>
                            <th class="px-5 py-3">{{ __('lms_commerce.fields.date') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="px-5 py-3 font-mono text-xs break-all">{{ $payment->reference ?: '—' }}</td>
                                <td class="px-5 py-3">
                                    @if ($payment->order)
                                        <a href="{{ lms_route('student.orders.show', $payment->order) }}" class="text-indigo-600 hover:underline">{{ $payment->order->number }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-5 py-3">{{ $payment->paymentMethod?->displayName() ?? $payment->gateway }}</td>
                                <td class="px-5 py-3">{{ \Modules\Lms\Support\Money::format((int) $payment->amount, $payment->currency ?: \Modules\Lms\Support\Currency::base()) }}</td>
                                <td class="px-5 py-3">{{ __('lms_commerce.payment_status.'.$payment->status) }}</td>
                                <td class="px-5 py-3 text-xs text-slate-500">{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-6">{{ $payments->links() }}</div>
    @endif
@endsection
