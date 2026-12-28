@extends('frontend.portal-layout', ['portalArea' => 'instructor', 'authUser' => auth()->user()])

@section('title', $title)

@section('content')
    @php
        $indexUrl = \App\Support\Lms\PublicRoute::url('instructor.coupons.index', [], 'instructor/coupons');
        $actionUrl = $coupon->exists
            ? \App\Support\Lms\PublicRoute::url('instructor.coupons.update', ['coupon' => $coupon->id], 'instructor/coupons/'.$coupon->id)
            : \App\Support\Lms\PublicRoute::url('instructor.coupons.store', [], 'instructor/coupons');
        $baseCurrency = \Modules\Lms\Support\Currency::base();
        $money = fn (?int $minor) => \Modules\Lms\Support\Money::toDecimal($minor, $baseCurrency);
        $hasOld = session()->hasOldInput();
        $value = $coupon->value === null ? '' : ($coupon->type === 'percent' ? $coupon->value : $money((int) $coupon->value));
        $selectedCourses = $hasOld ? (array) old('courses', []) : ($coupon->exists ? $coupon->courses->pluck('id')->all() : []);
        $isActive = $hasOld ? (bool) old('is_active') : (bool) ($coupon->is_active ?? true);
        $firstOrderOnly = $hasOld ? (bool) old('first_order_only') : (bool) ($coupon->first_order_only ?? false);
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600';
    @endphp

    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $actionUrl }}" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @if ($coupon->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="coupon-code" class="{{ $labelClass }}">{{ __('lms_growth.fields.code') }}</label>
                    <input id="coupon-code" name="code" type="text" maxlength="50" value="{{ old('code', $coupon->code) }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="coupon-type" class="{{ $labelClass }}">{{ __('lms_growth.fields.type') }}</label>
                    <select id="coupon-type" name="type" class="{{ $inputClass }}">
                        @foreach (['percent', 'fixed'] as $option)
                            <option value="{{ $option }}" @selected(old('type', $coupon->type ?? 'percent') === $option)>{{ __('lms_growth.types.'.$option) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="coupon-value" class="{{ $labelClass }}">{{ __('lms_growth.fields.value') }}</label>
                    <input id="coupon-value" name="value" type="text" inputmode="decimal" value="{{ old('value', $value) }}" class="{{ $inputClass }}">
                    <p class="mt-1 text-xs text-slate-500">{{ __('lms_growth.coupons.value_hint', ['currency' => $baseCurrency]) }}</p>
                </div>
                <div>
                    <label for="coupon-min-subtotal" class="{{ $labelClass }}">{{ __('lms_growth.fields.min_subtotal') }}</label>
                    <input id="coupon-min-subtotal" name="min_subtotal" type="text" inputmode="decimal" value="{{ old('min_subtotal', $coupon->min_subtotal ? $money((int) $coupon->min_subtotal) : '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="coupon-max-discount" class="{{ $labelClass }}">{{ __('lms_growth.fields.max_discount') }}</label>
                    <input id="coupon-max-discount" name="max_discount" type="text" inputmode="decimal" value="{{ old('max_discount', $coupon->max_discount !== null ? $money((int) $coupon->max_discount) : '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="coupon-usage-limit" class="{{ $labelClass }}">{{ __('lms_growth.fields.usage_limit') }}</label>
                    <input id="coupon-usage-limit" name="usage_limit" type="number" min="1" value="{{ old('usage_limit', $coupon->usage_limit) }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="coupon-per-user-limit" class="{{ $labelClass }}">{{ __('lms_growth.fields.per_user_limit') }}</label>
                    <input id="coupon-per-user-limit" name="per_user_limit" type="number" min="1" value="{{ old('per_user_limit', $coupon->per_user_limit) }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="coupon-starts-at" class="{{ $labelClass }}">{{ __('lms_growth.fields.starts_at') }}</label>
                    <input id="coupon-starts-at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="coupon-expires-at" class="{{ $labelClass }}">{{ __('lms_growth.fields.expires_at') }}</label>
                    <input id="coupon-expires-at" name="expires_at" type="datetime-local" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label for="coupon-discount-bearer" class="{{ $labelClass }}">{{ __('lms_growth.fields.discount_bearer') }}</label>
                    <select id="coupon-discount-bearer" name="discount_bearer" class="{{ $inputClass }}">
                        @foreach (['instructor', 'platform'] as $bearer)
                            <option value="{{ $bearer }}" @selected(old('discount_bearer', $coupon->discount_bearer ?? 'instructor') === $bearer)>{{ __('lms_growth.bearers.'.$bearer) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-6">
                <div>
                    <input type="hidden" name="is_active" value="0">
                    <label class="flex cursor-pointer items-center gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" @checked($isActive) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>{{ __('lms_growth.fields.is_active') }}</span>
                    </label>
                </div>
                <div>
                    <input type="hidden" name="first_order_only" value="0">
                    <label class="flex cursor-pointer items-center gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="first_order_only" value="1" @checked($firstOrderOnly) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>{{ __('lms_growth.fields.first_order_only') }}</span>
                    </label>
                </div>
            </div>

            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_growth.fields.courses') }}</p>
                <div class="max-h-72 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/80 p-3">
                    @forelse ($courses as $course)
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="courses[]" value="{{ $course->id }}" @checked(in_array($course->id, $selectedCourses, true))>
                            <span>{{ $course->displayName() ?: $course->id }}</span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('lms_growth.common.empty') }}</p>
                    @endforelse
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ __('lms_growth.instructor_coupons.own_courses_hint') }}</p>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ $indexUrl }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    {{ __('lms_growth.common.back') }}
                </a>
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                    {{ __('lms_growth.common.save') }}
                </button>
            </div>
        </form>
    </div>
@endsection
