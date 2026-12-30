@extends('frontend.layout')

@section('title'){{ $title }}@endsection

@section('content')
    @php
        $currency = $summary['currency'];
        $money = fn (int $minor) => \Modules\Lms\Support\Money::format($minor, $currency);
        $availableItems = array_values(array_filter($summary['items'], fn ($item) => $item['available']));
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_commerce.checkout.title') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.checkout.subtitle') }}</p>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <form method="POST" action="{{ lms_route('checkout.store') }}" class="space-y-6">
            @csrf

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('lms_commerce.checkout.billing') }}</h2>
                    <form id="checkout-currency-form" method="POST" action="{{ lms_route('cart.currency') }}" class="hidden">
                        @csrf
                    </form>
                    <select name="currency" form="checkout-currency-form" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700">
                        @foreach ($currencies as $entry)
                            <option value="{{ $entry['code'] }}" @selected($currency === $entry['code'])>{{ $entry['code'] }} — {{ $entry['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="checkout-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.name') }}</label>
                        <input id="checkout-name" type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="checkout-email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.email') }}</label>
                        <input id="checkout-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="checkout-phone" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.phone') }}</label>
                        <input id="checkout-phone" type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="checkout-address" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.address') }}</label>
                        <input id="checkout-address" type="text" name="address" value="{{ old('address') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">
                    </div>
                </div>
                <div class="mt-4">
                    <label for="checkout-notes" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.notes') }}</label>
                    <textarea id="checkout-notes" name="notes" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">{{ __('lms_commerce.checkout.payment_method') }}</h2>
                @if ($methods->isEmpty())
                    <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">{{ __('lms_commerce.checkout.no_methods') }}</p>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($methods as $index => $method)
                            <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-indigo-300">
                                <input type="radio" name="payment_method_id" value="{{ $method->id }}" @checked(old('payment_method_id', $methods->first()->id) === $method->id) class="mt-0.5 h-4 w-4 text-indigo-600">
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-slate-900">{{ $method->displayName() }}</span>
                                    @if ($method->displayInstructions())
                                        <span class="mt-1 block text-xs text-slate-500">{{ $method->displayInstructions() }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <label class="flex items-start gap-3 text-sm text-slate-600">
                    <input type="checkbox" name="terms" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600" @checked(old('terms'))>
                    <span>{{ __('lms_commerce.checkout.terms_agree') }}</span>
                </label>
                @if ($refundPolicy)
                    <p class="mt-3 whitespace-pre-line text-xs text-slate-500">{{ $refundPolicy }}</p>
                @endif
            </div>

            <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500">
                {{ $summary['total'] > 0 ? __('lms_commerce.checkout.place_order') : __('lms_commerce.checkout.complete_free') }}
            </button>
        </form>

        <aside class="space-y-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold text-slate-900">{{ __('lms_commerce.checkout.order_summary') }}</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($availableItems as $item)
                        <div class="flex items-start justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-800">{{ $item['name'] }}</p>
                                <p class="text-xs text-slate-500">{{ $item['type_label'] }}</p>
                            </div>
                            <span class="shrink-0 font-medium text-slate-900">{{ $money((int) $item['price']) }}</span>
                        </div>
                    @endforeach
                </div>
                <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('lms_commerce.fields.subtotal') }}</dt><dd>{{ $money((int) $summary['subtotal']) }}</dd></div>
                    @if ($summary['coupon_code'])
                        <div class="flex justify-between"><dt class="text-slate-500">{{ __('lms_commerce.fields.coupon') }} ({{ $summary['coupon_code'] }})</dt><dd class="text-emerald-600">-{{ $money((int) $summary['discount']) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-slate-100 pt-3 text-base"><dt class="font-semibold">{{ __('lms_commerce.fields.total') }}</dt><dd class="font-bold">{{ $money((int) $summary['total']) }}</dd></div>
                </dl>
                @if ($summary['coupon_error'])
                    <p class="mt-3 text-xs text-amber-600">{{ $summary['coupon_error'] }}</p>
                @endif
                <a href="{{ lms_route('cart.index') }}" class="mt-4 inline-flex min-h-6 items-center text-xs font-medium text-indigo-600 hover:underline">{{ __('lms_commerce.checkout.edit_cart') }}</a>
            </div>
        </aside>
    </div>
    </div>
@endsection
