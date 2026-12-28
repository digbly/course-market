@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => $title])

    @php
        $baseCurrency = \Modules\Lms\Support\Currency::base();
        $money = fn (?int $minor) => \Modules\Lms\Support\Money::toDecimal($minor, $baseCurrency);
        $hasOld = session()->hasOldInput();
        $type = old('type', $coupon->type ?? 'percent');
        $value = $coupon->value === null ? '' : ($coupon->type === 'percent' ? $coupon->value : $money((int) $coupon->value));
        $selectedCourses = $hasOld ? (array) old('courses', []) : ($coupon->exists ? $coupon->courses->pluck('id')->all() : []);
        $selectedCategories = $hasOld ? (array) old('categories', []) : ($coupon->exists ? $coupon->categories->pluck('id')->all() : []);
        $isActive = $hasOld ? (bool) old('is_active') : (bool) ($coupon->is_active ?? true);
        $firstOrderOnly = $hasOld ? (bool) old('first_order_only') : (bool) ($coupon->first_order_only ?? false);
    @endphp

    <x-ui.card class="p-5">
        <form method="POST" action="{{ $coupon->exists ? route('admin.lms.coupons.update', $coupon) : route('admin.lms.coupons.store') }}" class="space-y-6">
            @csrf
            @if ($coupon->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="code" :label="__('lms_growth.fields.code')" :value="$coupon->code" maxlength="50" />
                <x-ui.select name="type" :label="__('lms_growth.fields.type')">
                    @foreach (['percent', 'fixed'] as $option)
                        <option value="{{ $option }}" @selected($type === $option)>{{ __('lms_growth.types.'.$option) }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="value" :label="__('lms_growth.fields.value')" :value="$value" inputmode="decimal" :hint="__('lms_growth.coupons.value_hint', ['currency' => $baseCurrency])" />
                <x-ui.input name="min_subtotal" :label="__('lms_growth.fields.min_subtotal')" :value="$coupon->min_subtotal ? $money((int) $coupon->min_subtotal) : ''" inputmode="decimal" :hint="__('lms_growth.common.currency').': '.$baseCurrency" />
                <x-ui.input name="max_discount" :label="__('lms_growth.fields.max_discount')" :value="$coupon->max_discount !== null ? $money((int) $coupon->max_discount) : ''" inputmode="decimal" :hint="__('lms_growth.common.currency').': '.$baseCurrency" />
                <x-ui.input name="usage_limit" type="number" min="1" :label="__('lms_growth.fields.usage_limit')" :value="$coupon->usage_limit" />
                <x-ui.input name="per_user_limit" type="number" min="1" :label="__('lms_growth.fields.per_user_limit')" :value="$coupon->per_user_limit" />
                <x-ui.input name="starts_at" type="datetime-local" :label="__('lms_growth.fields.starts_at')" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
                <x-ui.input name="expires_at" type="datetime-local" :label="__('lms_growth.fields.expires_at')" :value="$coupon->expires_at?->format('Y-m-d\TH:i')" />
                <x-ui.select name="applies_to" :label="__('lms_growth.fields.applies_to')">
                    @foreach (['all', 'courses', 'categories', 'instructor'] as $scope)
                        <option value="{{ $scope }}" @selected(old('applies_to', $coupon->applies_to ?? 'all') === $scope)>{{ __('lms_growth.applies_to.'.$scope) }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="instructor_id" :label="__('lms_growth.fields.instructor')">
                    <option value="">{{ __('lms_growth.common.none') }}</option>
                    @foreach ($instructors as $instructor)
                        <option value="{{ $instructor->user_id }}" @selected(old('instructor_id', $coupon->instructor_id) === $instructor->user_id)>
                            {{ $instructor->displayName() }}
                        </option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="discount_bearer" :label="__('lms_growth.fields.discount_bearer')">
                    @foreach (['platform', 'instructor'] as $bearer)
                        <option value="{{ $bearer }}" @selected(old('discount_bearer', $coupon->discount_bearer ?? 'platform') === $bearer)>{{ __('lms_growth.bearers.'.$bearer) }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="flex flex-wrap gap-6">
                <div>
                    <input type="hidden" name="is_active" value="0">
                    <x-ui.checkbox name="is_active" :label="__('lms_growth.fields.is_active')" :checked="$isActive" :use-old="false" />
                </div>
                <div>
                    <input type="hidden" name="first_order_only" value="0">
                    <x-ui.checkbox name="first_order_only" :label="__('lms_growth.fields.first_order_only')" :checked="$firstOrderOnly" :use-old="false" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('lms_growth.fields.courses') }}</p>
                    <div class="max-h-64 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/80 p-3 dark:border-white/[0.08] dark:bg-slate-900/60">
                        @forelse ($courses as $course)
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                                <input type="checkbox" name="courses[]" value="{{ $course->id }}" @checked(in_array($course->id, $selectedCourses, true))>
                                <span>{{ $course->displayName() ?: $course->id }}</span>
                            </label>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('lms_growth.common.empty') }}</p>
                        @endforelse
                    </div>
                </div>
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('lms_growth.fields.categories') }}</p>
                    <div class="max-h-64 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/80 p-3 dark:border-white/[0.08] dark:bg-slate-900/60">
                        @forelse ($categories as $category)
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                                <input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, $selectedCategories, true))>
                                <span>{{ $category->displayName() ?: $category->id }}</span>
                            </label>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('lms_growth.common.empty') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.lms.coupons.index')">{{ __('lms_growth.common.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('lms_growth.common.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
