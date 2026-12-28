@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => $title])

    <x-ui.card class="p-5">
        <form method="POST" action="{{ $template->exists ? route('admin.lms.certificates.templates.update', $template) : route('admin.lms.certificates.templates.store') }}" class="space-y-5">
            @csrf
            @if ($template->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="name" :label="__('lms_learning.fields.name')" :value="$template->name" required maxlength="255" />
                <x-ui.input name="title" :label="__('lms_learning.fields.title')" :value="$template->title" required maxlength="255" />
            </div>

            <div>
                <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('lms_learning.fields.body') }}</p>
                <x-ui.rich-text-editor name="body" :value="$template->body" media />
                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_learning.admin.templates.placeholders_hint') }}</p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="signature_name" :label="__('lms_learning.fields.signature_name')" :value="$template->signature_name" maxlength="255" />
                <div class="flex items-end pb-2">
                    <x-ui.checkbox name="is_default" :label="__('lms_learning.fields.is_default')" :checked="$template->is_default" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin::media-field
                    name="background_media_id"
                    :label="__('lms_learning.fields.background')"
                    :value="$template->background_media_id"
                    :preview="$previews[$template->background_media_id] ?? null"
                />
                <x-admin::media-field
                    name="signature_media_id"
                    :label="__('lms_learning.fields.signature')"
                    :value="$template->signature_media_id"
                    :preview="$previews[$template->signature_media_id] ?? null"
                />
            </div>

            <div class="flex justify-end gap-3">
                <x-ui.button variant="outline" :href="route('admin.lms.certificates.templates.index')">{{ __('lms.common.back') }}</x-ui.button>
                <x-ui.button type="submit">{{ __('lms.common.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
@endsection
