@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => $title])

    @php
        $baseCurrency = \Modules\Lms\Support\Currency::base();
        $money = fn (?int $minor) => \Modules\Lms\Support\Money::toDecimal($minor, $baseCurrency);
        $hasOld = session()->hasOldInput();
        $value = $promotion->value === null ? '' : ($promotion->type === 'percent' ? $promotion->value : $money((int) $promotion->value));
        $selectedCourses = $hasOld ? (array) old('courses', []) : ($promotion->exists ? $promotion->courses->pluck('id')->all() : []);
        $selectedCategories = $hasOld ? (array) old('categories', []) : ($promotion->exists ? $promotion->categories->pluck('id')->all() : []);
        $isActive = $hasOld ? (bool) old('is_active') : (bool) ($promotion->is_active ?? true);
        $bannerUrl = $promotion->banner_media_id ? lms_media_url($promotion->banner_media_id) : null;
        $bannerPreview = $bannerUrl ? ['url' => $bannerUrl, 'thumb_url' => $bannerUrl] : null;
    @endphp

    <x-ui.card class="p-5">
        <form method="POST" action="{{ $promotion->exists ? route('admin.lms.promotions.update', $promotion) : route('admin.lms.promotions.store') }}" class="space-y-6">
            @csrf
            @if ($promotion->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="name" :label="__('lms_growth.fields.name')" :value="$promotion->name" />
                <x-ui.input name="slug" :label="__('lms_growth.fields.slug')" :value="$promotion->slug" maxlength="190" :hint="__('lms_growth.promotions.slug_hint')" />
            </div>

            @include('lms::partials.textarea', [
                'name' => 'description',
                'label' => __('lms_growth.fields.description'),
                'value' => old('description', $promotion->description ?? ''),
            ])

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.select name="type" :label="__('lms_growth.fields.type')">
                    @foreach (['percent', 'fixed'] as $option)
                        <option value="{{ $option }}" @selected(old('type', $promotion->type ?? 'percent') === $option)>{{ __('lms_growth.types.'.$option) }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="value" :label="__('lms_growth.fields.value')" :value="$value" inputmode="decimal" :hint="__('lms_growth.promotions.value_hint', ['currency' => $baseCurrency])" />
                <x-ui.input name="starts_at" type="datetime-local" :label="__('lms_growth.fields.starts_at')" :value="$promotion->starts_at?->format('Y-m-d\TH:i')" />
                <x-ui.input name="ends_at" type="datetime-local" :label="__('lms_growth.fields.ends_at')" :value="$promotion->ends_at?->format('Y-m-d\TH:i')" />
                <x-ui.select name="applies_to" :label="__('lms_growth.fields.applies_to')">
                    @foreach (['all', 'courses', 'categories'] as $scope)
                        <option value="{{ $scope }}" @selected(old('applies_to', $promotion->applies_to ?? 'all') === $scope)>{{ __('lms_growth.applies_to.'.$scope) }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="priority" type="number" min="0" :label="__('lms_growth.fields.priority')" :value="$promotion->priority" />
            </div>

            <div>
                <input type="hidden" name="is_active" value="0">
                <x-ui.checkbox name="is_active" :label="__('lms_growth.fields.is_active')" :checked="$isActive" :use-old="false" />
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                <div class="space-y-4">
                    <x-admin::media-field
                        name="banner_media_id"
                        :label="__('lms_growth.fields.banner')"
                        :value="old('banner_media_id', $promotion->banner_media_id)"
                        :preview="$bannerPreview"
                    />
                    <div>
                        <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('lms_growth.fields.content') }}</p>
                        <x-ui.rich-text-editor name="content" :value="$promotion->content ?? ''" />
                    </div>
                </div>

                <div class="space-y-5">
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
            </div>

            @if ($promotion->exists)
                <div class="rounded-xl border border-slate-200/70 bg-slate-50/50 p-4 text-sm text-slate-600 dark:border-white/[0.08] dark:bg-white/[0.02] dark:text-slate-300">
                    {{ __('lms_growth.promotions.stats') }}:
                    <span class="font-semibold">{{ __('lms_growth.fields.views') }}: {{ $promotion->views_count }}</span>
                    ·
                    <span class="font-semibold">{{ __('lms_growth.fields.conversions') }}: {{ $promotion->conversions_count }}</span>
                </div>
            @endif

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.lms.promotions.index')">{{ __('lms_growth.common.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('lms_growth.common.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
