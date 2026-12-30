@extends('frontend.layout')

@section('title', $metaTitle ?? $instructor->displayName())
@section('meta_description', $metaDescription ?? '')
@section('canonical', $canonical ?? url()->current())
@section('og_type', 'profile')
@section('og_image', $avatar ?? '')

@section('content')
    @php
        $stats = $stats ?? [];
        $socialLinks = $socialLinks ?? [];
        $expertise = is_string($instructor->expertise) ? $instructor->expertise : '';
        $coursesCount = (int) ($stats['courses'] ?? 0);
        $studentsCount = (int) ($stats['students'] ?? 0);
        $rating = (float) ($stats['rating'] ?? $instructor->rating_avg);
        $ratingCount = (int) ($stats['rating_count'] ?? $instructor->rating_count);
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="{{ __('frontend.breadcrumb_label') }}">
            <a href="{{ home_url() }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.home') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <a href="{{ \App\Support\Lms\PublicRoute::url('instructors.index', [], 'instructors') }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.instructors') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <span class="font-semibold text-slate-800">{{ $instructor->displayName() }}</span>
        </nav>

        <section class="card-surface mb-10 overflow-hidden">
            <div class="relative h-40 overflow-hidden bg-gradient-to-br from-brand-700 via-brand-600 to-accent-600 sm:h-52">
                @if ($cover)
                    <img src="{{ $cover }}" alt="{{ __('frontend.instructor_cover_alt') }}" class="h-full w-full object-cover">
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/50 to-transparent" aria-hidden="true"></div>
            </div>

            <div class="relative px-6 pb-8 sm:px-10">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                        <img
                            src="{{ $avatar }}"
                            alt="{{ __('frontend.instructor_avatar_alt') }}: {{ $instructor->displayName() }}"
                            class="-mt-12 h-28 w-28 shrink-0 rounded-3xl border-4 border-white bg-brand-50 object-cover shadow-lg shadow-brand-900/15 sm:-mt-16 sm:h-32 sm:w-32"
                        >
                        <div class="min-w-0 pb-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $instructor->displayName() }}</h1>
                                @if ($instructor->isApproved())
                                    <span class="inline-flex items-center gap-1 chip bg-brand-50 text-brand-700">
                                        @include('frontend.components.icon', ['name' => 'check-circle', 'class' => 'h-3.5 w-3.5'])
                                        {{ __('frontend.instructor_verified') }}
                                    </span>
                                @endif
                                @if ($rating >= 4.5 && $ratingCount > 0)
                                    <span class="inline-flex items-center gap-1 chip bg-amber-50 text-amber-700">
                                        @include('frontend.components.icon', ['name' => 'star', 'class' => 'h-3.5 w-3.5'])
                                        {{ __('frontend.instructor_top_rated') }}
                                    </span>
                                @endif
                            </div>
                            @if ($instructor->headline)
                                <p class="mt-1 text-sm font-medium text-slate-600 sm:text-base">{{ $instructor->headline }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 sm:gap-6">
                        <div class="rounded-2xl bg-surface px-4 py-3 text-center">
                            <p class="text-lg font-extrabold text-slate-900">{{ $coursesCount }}</p>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('frontend.instructor_stats_courses') }}</p>
                        </div>
                        <div class="rounded-2xl bg-surface px-4 py-3 text-center">
                            <p class="text-lg font-extrabold text-slate-900">{{ number_format($studentsCount) }}</p>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('frontend.instructor_stats_students') }}</p>
                        </div>
                        <div class="rounded-2xl bg-surface px-4 py-3 text-center">
                            <p class="inline-flex items-center gap-1 text-lg font-extrabold text-slate-900">
                                @include('frontend.components.icon', ['name' => 'star', 'class' => 'h-4 w-4 text-amber-400'])
                                {{ number_format($rating, 1) }}
                            </p>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('frontend.instructor_stats_rating') }} ({{ $ratingCount }})</p>
                        </div>
                    </div>
                </div>

                <div class="mt-7 grid gap-8 border-t border-slate-100 pt-6 lg:grid-cols-[minmax(0,1fr)_16rem]">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">{{ __('frontend.instructor_about') }}</h2>
                        @if ($instructor->bio)
                            <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $instructor->bio }}</p>
                        @else
                            <p class="mt-3 text-sm text-slate-500">{{ __('frontend.instructor_courses_title', ['name' => $instructor->displayName()]) }}</p>
                        @endif
                    </div>

                    <div class="space-y-5">
                        @if ($expertise !== '')
                            <div>
                                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">{{ __('frontend.instructor_expertise') }}</h2>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @foreach (preg_split('/[,;\n]+/', $expertise) ?: [] as $skill)
                                        @if (trim($skill) !== '')
                                            <span class="chip bg-brand-50 text-brand-700">{{ trim($skill) }}</span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (count($socialLinks) > 0)
                            <div>
                                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">{{ __('frontend.instructor_social') }}</h2>
                                <ul class="mt-2.5 space-y-2">
                                    @foreach ($socialLinks as $link)
                                        <li>
                                            <a href="{{ $link['url'] }}" target="_blank" rel="noreferrer noopener" class="inline-flex min-h-6 items-center gap-2 text-sm font-medium text-brand-600 hover:text-brand-700">
                                                @include('frontend.components.icon', ['name' => 'external', 'class' => 'h-3.5 w-3.5'])
                                                {{ $link['label'] }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('frontend.instructor_courses_title', ['name' => $instructor->displayName()]) }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ trans_choice('frontend.courses_found', $courses->total()) }}</p>
                </div>
                <a href="{{ \App\Support\Lms\PublicRoute::url('instructors.index', [], 'instructors') }}" class="btn-secondary !py-2 !text-xs">{{ __('frontend.block_view_all_instructors') }}</a>
            </div>

            @if ($courses->isEmpty())
                <div class="card-surface flex flex-col items-center px-6 py-12 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                        @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-7 w-7'])
                    </span>
                    <p class="mt-4 text-sm font-medium text-slate-600">{{ __('frontend.instructor_no_courses') }}</p>
                    <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-primary mt-5">{{ __('frontend.instructor_empty_cta') }}</a>
                </div>
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($courses as $course)
                        @include('frontend.components.course-card', ['course' => $course])
                    @endforeach
                </div>
                @include('frontend.components.pagination', ['paginator' => $courses])
            @endif
        </section>
    </div>
@endsection
