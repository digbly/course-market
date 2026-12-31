@extends('frontend.layout')

@section('title'){{ $title }}@endsection

@section('content')
    @php
        $currency = $summary['currency'];
        $money = fn (int $minor) => \Modules\Lms\Support\Money::format($minor, $currency);
        $availableItems = array_values(array_filter($summary['items'], fn ($item) => $item['available']));
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_commerce.cart.title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.cart.subtitle') }}</p>
        </div>
        <form method="POST" action="{{ lms_route('cart.currency') }}" class="flex items-center gap-2">
            @csrf
            <label for="cart-currency" class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.currency') }}</label>
            <select id="cart-currency" name="currency" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">
                @foreach ($currencies as $entry)
                    <option value="{{ $entry['code'] }}" @selected($currency === $entry['code'])>{{ $entry['code'] }} — {{ $entry['name'] }}</option>
                @endforeach
            </select>
        </form>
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

    @if (count($summary['items']) === 0)
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <p class="text-base font-semibold text-slate-800">{{ __('lms_commerce.cart.empty') }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ __('lms_commerce.cart.empty_hint') }}</p>
            <a href="{{ \Modules\Lms\Services\CommerceUrl::routeOr('courses.index', []) }}" class="mt-5 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_commerce.cart.continue_shopping') }}</a>
        </div>
    @else
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="min-w-0 space-y-4">
                @foreach ($summary['items'] as $item)
                    @php
                        $thumbnail = $item['thumbnail_url']
                            ?: match ($item['item_type']) {
                                'course' => \App\Support\ThemeMedia::coursePlaceholder((string) $item['item_id']),
                                'bundle' => \App\Support\ThemeMedia::asset('bundle-placeholder.svg'),
                                default => null,
                            };
                        $fallbackIcon = $item['item_type'] === 'bundle' ? 'book-open' : ($item['item_type'] === 'course' ? 'graduation-cap' : 'award');
                    @endphp
                    <div class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-4">
                        <div class="h-20 w-28 shrink-0 overflow-hidden rounded-xl bg-brand-50">
                            @if ($thumbnail)
                                <img src="{{ $thumbnail }}" alt="{{ $item['name'] }}" class="h-full w-full object-cover">
                            @else
                                <span class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-500 to-accent-500 text-white" aria-hidden="true">
                                    @include('frontend.components.icon', ['name' => $fallbackIcon, 'class' => 'h-6 w-6'])
                                </span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $item['type_label'] }}</p>
                            <a href="{{ $item['url'] }}" class="mt-0.5 block truncate text-base font-semibold text-slate-900 hover:text-indigo-600">{{ $item['name'] }}</a>
                            @if (! $item['available'])
                                <p class="mt-1 text-xs text-rose-500">{{ __('lms_commerce.cart.unavailable_message') }}</p>
                            @endif
                        </div>
                        <div class="flex flex-col items-end justify-between gap-2">
                            <span class="text-base font-semibold text-slate-900">{{ $money((int) $item['price']) }}</span>
                            <form method="POST" action="{{ lms_route('cart.items.destroy', $item['id']) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-6 min-w-6 items-center justify-center text-xs font-medium text-rose-500 hover:text-rose-600">{{ __('lms_commerce.cart.remove') }}</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <aside class="min-w-0 space-y-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('lms_commerce.cart.summary') }}</h2>

                    <form method="POST" action="{{ lms_route('cart.coupon.store') }}" class="mt-4 flex gap-2">
                        @csrf
                        <input type="text" name="code" value="{{ $summary['coupon_code'] }}" placeholder="{{ __('lms_commerce.cart.coupon_placeholder') }}" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800">
                        <button type="submit" class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-medium text-white">{{ __('lms_commerce.cart.coupon_apply') }}</button>
                    </form>

                    @if ($summary['coupon_code'])
                        <div class="mt-3 flex items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm">
                            <span class="font-medium text-slate-700">{{ $summary['coupon_code'] }}</span>
                            <form method="POST" action="{{ lms_route('cart.coupon.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-6 min-w-6 items-center justify-center text-xs font-medium text-rose-500">{{ __('lms_commerce.cart.coupon_remove') }}</button>
                            </form>
                        </div>
                    @endif

                    @if ($summary['coupon_error'])
                        <p class="mt-2 text-xs text-amber-600">{{ $summary['coupon_error'] }}</p>
                    @endif

                    <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-500">{{ __('lms_commerce.fields.subtotal') }}</dt><dd class="font-medium text-slate-900">{{ $money((int) $summary['subtotal']) }}</dd></div>
                        @if ($summary['discount'] > 0)
                            <div class="flex justify-between"><dt class="text-slate-500">{{ __('lms_commerce.fields.discount') }}</dt><dd class="font-medium text-emerald-600">-{{ $money((int) $summary['discount']) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t border-slate-100 pt-3 text-base"><dt class="font-semibold text-slate-900">{{ __('lms_commerce.fields.total') }}</dt><dd class="font-bold text-slate-900">{{ $money((int) $summary['total']) }}</dd></div>
                    </dl>

                    <a href="{{ auth()->check() ? lms_route('checkout.show') : \App\Support\LocaleUrl::auth('login') }}" class="mt-5 flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                        {{ auth()->check() ? __('lms_commerce.cart.checkout') : __('lms_commerce.cart.login_to_checkout') }}
                    </a>
                    @guest
                        <p class="mt-2 text-center text-xs text-slate-500">{{ __('lms_commerce.cart.login_hint') }}</p>
                    @endguest
                </div>

                @if ($methods->isEmpty())
                    <p class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">{{ __('lms_commerce.checkout.no_methods') }}</p>
                @endif
            </aside>
        </div>
    @endif
    </div>
@endsection
