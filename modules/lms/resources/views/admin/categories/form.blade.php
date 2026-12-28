@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', [
        'title' => $title,
        'createUrl' => route('admin.lms.categories.index'),
        'createLabel' => __('lms.common.back'),
    ])

    <x-ui.card class="p-5">
        <form method="POST" action="{{ $category->exists ? route('admin.lms.categories.update', $category) : route('admin.lms.categories.store') }}" class="space-y-5">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            @include('lms::partials.translations', [
                'model' => $category,
                'locales' => $locales,
                'withSeo' => true,
            ])

            <x-ui.select name="parent_id" :label="__('lms_catalog.admin.categories.fields.parent')">
                <option value="">{{ __('lms_catalog.admin.categories.fields.none') }}</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) === $parent->id)>
                        {{ $parent->displayName() }}
                    </option>
                @endforeach
            </x-ui.select>

            <x-admin::media-field
                name="image_media_id"
                :label="__('lms_catalog.admin.categories.fields.image')"
                :value="$category->image_media_id"
                :preview="$imagePreview"
            />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="position" type="number" min="0" :label="__('lms_catalog.admin.categories.fields.position')" :value="$category->position ?? 0" />

                <div style="padding-top:1.5rem">
                    <input type="hidden" name="is_active" value="0" />
                    <x-ui.checkbox
                        name="is_active"
                        value="1"
                        :checked="$category->exists ? (bool) $category->is_active : true"
                        :label="__('lms_catalog.admin.categories.fields.is_active')"
                    />
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.lms.categories.index')">{{ __('lms.common.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('lms.common.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
