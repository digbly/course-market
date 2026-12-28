@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => $title])

    @php
        $baseCurrency = \Modules\Lms\Support\Currency::base();
        $money = fn (?int $minor) => \Modules\Lms\Support\Money::toDecimal($minor, $baseCurrency);
        $hasOld = session()->hasOldInput();
        $selectedCourses = $hasOld ? (array) old('courses', []) : ($plan->exists ? $plan->courses->pluck('id')->all() : []);
        $featuresValue = old('features');
        if (is_array($featuresValue)) {
            $featuresValue = implode("\n", $featuresValue);
        } elseif ($featuresValue === null) {
            $featuresValue = implode("\n", $plan->features ?? []);
        }
        $isActive = $hasOld ? (bool) old('is_active') : (bool) ($plan->is_active ?? true);
        $isAllCourses = $hasOld ? (bool) old('is_all_courses') : (bool) ($plan->is_all_courses ?? false);
        $communityAccess = $hasOld ? (bool) old('community_access') : (bool) ($plan->community_access ?? true);
    @endphp

    <x-ui.card class="p-5">
        <form method="POST" action="{{ $plan->exists ? route('admin.lms.subscription-plans.update', $plan) : route('admin.lms.subscription-plans.store') }}" class="space-y-6">
            @csrf
            @if ($plan->exists)
                @method('PUT')
            @endif

            @include('lms::partials.translations', [
                'model' => $plan,
                'locales' => $locales,
                'withSeo' => false,
            ])

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="price" :label="__('lms_growth.fields.price')" :value="$money($plan->price)" inputmode="decimal" :hint="__('lms_growth.common.currency').': '.$baseCurrency" />
                <x-ui.select name="billing_interval" :label="__('lms_growth.fields.billing_interval')">
                    @foreach (['month', 'year'] as $interval)
                        <option value="{{ $interval }}" @selected(old('billing_interval', $plan->billing_interval ?? 'month') === $interval)>{{ __('lms_growth.intervals.'.$interval) }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="interval_count" type="number" min="1" :label="__('lms_growth.fields.interval_count')" :value="$plan->interval_count ?? 1" />
                <x-ui.input name="position" type="number" min="0" :label="__('lms_growth.fields.position')" :value="$plan->position" />
            </div>

            <div class="flex flex-wrap gap-6">
                <div>
                    <input type="hidden" name="is_active" value="0">
                    <x-ui.checkbox name="is_active" :label="__('lms_growth.fields.is_active')" :checked="$isActive" :use-old="false" />
                </div>
                <div>
                    <input type="hidden" name="is_all_courses" value="0">
                    <x-ui.checkbox name="is_all_courses" :label="__('lms_growth.fields.is_all_courses')" :checked="$isAllCourses" :use-old="false" />
                </div>
                <div>
                    <input type="hidden" name="community_access" value="0">
                    <x-ui.checkbox name="community_access" :label="__('lms_growth.fields.community_access')" :checked="$communityAccess" :use-old="false" />
                </div>
            </div>

            <div>
                <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('lms_growth.fields.features') }}</p>
                <textarea
                    name="features"
                    rows="5"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                >{{ $featuresValue }}</textarea>
                <p class="mt-1 text-xs text-slate-500">{{ __('lms_growth.subscription_plans.features_hint') }}</p>
            </div>

            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('lms_growth.fields.courses') }}</p>
                <div class="max-h-72 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/80 p-3 dark:border-white/[0.08] dark:bg-slate-900/60">
                    @forelse ($courses as $course)
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                            <input type="checkbox" name="courses[]" value="{{ $course->id }}" @checked(in_array($course->id, $selectedCourses, true))>
                            <span>{{ $course->displayName() ?: $course->id }}</span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('lms_growth.common.empty') }}</p>
                    @endforelse
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ __('lms_growth.subscription_plans.all_courses_hint') }}</p>
            </div>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.lms.subscription-plans.index')">{{ __('lms_growth.common.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('lms_growth.common.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
