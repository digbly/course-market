@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_catalog.instructor.courses.preview_title'))

@section('content')
    @php
        $thumbnailUrl = $course->thumbnailUrl();
    @endphp

    <div class="mx-auto max-w-4xl space-y-6 pb-10">
        @include('frontend.instructor.partials.flash')

        <header class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="mb-1 flex items-center gap-2">
                    @include('frontend.instructor.partials.status-badge', ['status' => $course->status, 'domain' => 'course'])
                    <span class="text-xs text-slate-500">{{ $course->displaySlug() }}</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $course->displayName() }}</h1>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ lms_route('instructor.courses.edit', $course) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.courses.actions.edit') }}</a>
                <a href="{{ lms_route('instructor.courses.curriculum', $course) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.courses.actions.curriculum') }}</a>
            </div>
        </header>

        <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
            @if ($thumbnailUrl)
                <img src="{{ $thumbnailUrl }}" alt="{{ $course->displayName() }}" class="h-56 w-full object-cover" />
            @else
                <div class="flex h-56 w-full items-center justify-center bg-slate-100 text-sm text-slate-400">{{ __('lms_catalog.instructor.courses.fields.thumbnail') }}</div>
            @endif
            <div class="space-y-4 p-6">
                <div class="flex flex-wrap items-center gap-3 text-sm text-slate-600">
                    <span class="font-semibold text-slate-900">{{ lms_money($course->effectivePrice()) }}</span>
                    <span>·</span>
                    <span>{{ __('lms_catalog.status.level.'.$course->level) }}</span>
                    <span>·</span>
                    <span>{{ lms_duration((int) $course->duration_minutes) }}</span>
                    @if ($course->category)
                        <span>·</span>
                        <span>{{ $course->category->displayName() }}</span>
                    @endif
                </div>
                @if ($course->displayShortDescription())
                    <p class="text-base text-slate-700">{{ $course->displayShortDescription() }}</p>
                @endif
                @if ($course->displayDescription())
                    <div class="prose prose-slate max-w-none text-sm text-slate-700">{!! nl2br(e($course->displayDescription())) !!}</div>
                @endif
                @if ($course->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach ($course->tags as $tag)
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $tag->name }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.admin.courses.curriculum.title') }}</h2>
            @if ($course->chapters->isEmpty())
                <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.courses.curriculum.empty') }}</p>
            @else
                <div class="space-y-5">
                    @foreach ($course->chapters as $chapter)
                        <div>
                            <div class="mb-2 flex items-center gap-2">
                                <h3 class="text-sm font-semibold text-slate-900">{{ $chapter->displayTitle() }}</h3>
                                <span class="text-xs text-slate-500">{{ $chapter->lessons->count() }} {{ __('lms_catalog.admin.courses.curriculum.lessons') }}</span>
                            </div>
                            <ul class="divide-y divide-slate-100 text-sm">
                                @foreach ($chapter->lessons as $lesson)
                                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                        <span class="text-slate-700">{{ $lesson->displayTitle() }}</span>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs text-slate-500">{{ __('lms_catalog.status.lesson_type.'.$lesson->type) }}</span>
                                            @if ($lesson->is_free_preview)
                                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">{{ __('lms_catalog.admin.courses.curriculum.free_preview') }}</span>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
