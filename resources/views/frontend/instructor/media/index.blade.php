@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_catalog.instructor.media.title'))

@section('content')
    @php
        $formatSize = fn (int $bytes): string => $bytes >= 1048576
            ? number_format($bytes / 1048576, 2).' MB'
            : ($bytes >= 1024 ? number_format($bytes / 1024, 1).' KB' : $bytes.' B');
    @endphp

    <div class="space-y-6 pb-10">
        @include('frontend.instructor.partials.flash')

        <header>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ __('lms_catalog.instructor.media.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('lms_catalog.instructor.media.subtitle') }}</p>
        </header>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <form method="GET" action="{{ lms_route('instructor.media.index') }}" class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[200px] flex-1">
                        <label for="media-search" class="sr-only">{{ __('lms.common.search') }}</label>
                        <input id="media-search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('lms_catalog.instructor.media.filters.search_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="media-type" class="sr-only">{{ __('lms_catalog.instructor.media.filters.type') }}</label>
                        <select id="media-type" name="type" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                            <option value="">{{ __('lms_catalog.instructor.media.filters.all_types') }}</option>
                            @foreach ($types as $typeOption)
                                <option value="{{ $typeOption }}" @selected($filters['type'] === $typeOption)>{{ __('lms_catalog.status.media_type.'.$typeOption) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.media.filters.apply') }}</button>
                </form>

                @if ($assets->isEmpty())
                    <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-10 text-center">
                        <p class="text-sm text-slate-500">{{ __('lms_catalog.instructor.media.empty') }}</p>
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($assets as $asset)
                            @php
                                $assetUrl = $asset->url();
                                $isImage = $asset->type === 'image';
                            @endphp
                            <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                                <div class="flex h-32 items-center justify-center bg-slate-100">
                                    @if ($isImage)
                                        <img src="{{ $assetUrl }}" alt="{{ $asset->title }}" class="h-full w-full object-cover" />
                                    @else
                                        <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_catalog.status.media_type.'.$asset->type) }}</span>
                                    @endif
                                </div>
                                <div class="flex flex-1 flex-col gap-2 p-4">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-900">{{ $asset->title }}</p>
                                            <p class="truncate text-xs text-slate-500">{{ $asset->original_name }}</p>
                                        </div>
                                        @include('frontend.instructor.partials.status-badge', ['status' => $asset->status, 'domain' => 'media'])
                                    </div>
                                    <p class="text-xs text-slate-500">
                                        {{ __('lms_catalog.status.media_type.'.$asset->type) }} · {{ $formatSize((int) $asset->size) }}
                                    </p>
                                    <div class="mt-auto flex flex-wrap items-center gap-2 pt-2">
                                        @if ($assetUrl)
                                            <a href="{{ $assetUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.admin.media.download') }}</a>
                                            <button type="button" data-url="{{ $assetUrl }}" onclick="navigator.clipboard?.writeText(this.dataset.url)" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.media.copy_url') }}</button>
                                        @endif
                                        <form method="POST" action="{{ lms_route('instructor.media.destroy', $asset) }}" onsubmit="return confirm(@js(__('lms_catalog.instructor.media.confirm_delete')))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50">{{ __('lms_catalog.instructor.media.delete') }}</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @include('frontend.instructor.partials.pagination', ['paginator' => $assets])
                @endif
            </div>

            <aside>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.media.upload_title') }}</h2>
                    <form method="POST" action="{{ lms_route('instructor.media.store') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.media.file') }}</span>
                            <input type="file" name="file" required class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100" />
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.media.title_field') }}</span>
                            <input type="text" name="title" maxlength="255" value="{{ old('title') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                        </label>
                        <button type="submit" class="w-full rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">{{ __('lms_catalog.instructor.media.upload') }}</button>
                    </form>
                    <p class="mt-4 text-xs text-slate-500">
                        {{ __('lms_catalog.instructor.media.upload_hint', [
                            'video' => $maxSizes['video'],
                            'audio' => $maxSizes['audio'],
                            'document' => $maxSizes['document'],
                        ]) }}
                    </p>
                </div>
            </aside>
        </div>
    </div>
@endsection
