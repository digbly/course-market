@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => $title])

    @php
        $baseCurrency = \Modules\Lms\Support\Currency::base();
        $money = fn (?int $minor) => \Modules\Lms\Support\Money::toDecimal($minor, $baseCurrency);
        $hasOld = session()->hasOldInput();
        $selectedCourses = $hasOld ? (array) old('courses', []) : ($bundle->exists ? $bundle->courses->pluck('id')->all() : []);
        $thumbUrl = $bundle->thumbnail_media_id ? lms_media_url($bundle->thumbnail_media_id) : null;
        $thumbPreview = $thumbUrl ? ['url' => $thumbUrl, 'thumb_url' => $thumbUrl] : null;
    @endphp

    <x-ui.card class="p-5">
        <form method="POST" action="{{ $bundle->exists ? route('admin.lms.bundles.update', $bundle) : route('admin.lms.bundles.store') }}" class="space-y-6">
            @csrf
            @if ($bundle->exists)
                @method('PUT')
            @endif

            @include('lms::partials.translations', [
                'model' => $bundle,
                'locales' => $locales,
                'withSeo' => true,
            ])

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="price" :label="__('lms_growth.fields.price')" :value="$money($bundle->price)" inputmode="decimal" :hint="__('lms_growth.common.currency').': '.$baseCurrency" />
                <x-ui.input name="compare_at_price" :label="__('lms_growth.fields.compare_at_price')" :value="$bundle->compare_at_price !== null ? $money($bundle->compare_at_price) : ''" inputmode="decimal" :hint="__('lms_growth.common.currency').': '.$baseCurrency" />
                <x-ui.select name="status" :label="__('lms_growth.fields.status')">
                    @foreach (['draft', 'published'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $bundle->status ?? 'draft') === $status)>{{ __('lms_growth.statuses.'.$status) }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="position" type="number" min="0" :label="__('lms_growth.fields.position')" :value="$bundle->position" />
                <div class="sm:col-span-2">
                    <x-admin::media-field
                        name="thumbnail_media_id"
                        :label="__('lms_growth.fields.thumbnail')"
                        :value="old('thumbnail_media_id', $bundle->thumbnail_media_id)"
                        :preview="$thumbPreview"
                    />
                </div>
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
                <p class="mt-1 text-xs text-slate-500">{{ __('lms_growth.bundles.courses_hint') }}</p>
            </div>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.lms.bundles.index')">{{ __('lms_growth.common.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('lms_growth.common.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
