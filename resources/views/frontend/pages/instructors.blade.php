@extends('frontend.layout')

@section('title', $metaTitle ?? __('frontend.instructors_title'))
@section('meta_description', $metaDescription ?? __('frontend.instructors_subtitle'))
@section('canonical', \App\Support\Lms\PublicRoute::url('instructors.index'))

@section('content')
    @php
        $stats = $stats ?? [];
        $search = $search ?? '';
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <header class="mb-8 overflow-hidden rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-10 sm:px-10">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ __('frontend.instructors') }}</p>
            <h1 class="mt-1.5 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $heading ?? __('frontend.instructors_title') }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-base">{{ $subheading ?? '' }}</p>

            <form action="{{ \App\Support\Lms\PublicRoute::url('instructors.index', [], 'instructors') }}" method="get" role="search" class="mt-5 flex max-w-xl flex-col gap-2 sm:flex-row">
                <label for="instructor-search" class="sr-only">{{ __('frontend.search') }}</label>
                <input
                    id="instructor-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="{{ __('frontend.instructor_search_placeholder') }}"
                    class="input-field min-w-0 flex-1"
                >
                <button type="submit" class="btn-primary shrink-0">
                    @include('frontend.components.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                    {{ __('frontend.search') }}
                </button>
                @if ($search !== '')
                    <a href="{{ \App\Support\Lms\PublicRoute::url('instructors.index', [], 'instructors') }}" class="btn-secondary shrink-0">{{ __('frontend.clear_filters') }}</a>
                @endif
            </form>
        </header>

        @if ($instructors->isEmpty())
            <div class="card-surface flex flex-col items-center px-6 py-12 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    @include('frontend.components.icon', ['name' => 'users', 'class' => 'h-7 w-7'])
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">{{ __('frontend.instructor_empty_title') }}</h2>
                <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.instructor_empty_description') }}</p>
                <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-primary mt-5">{{ __('frontend.instructor_empty_cta') }}</a>
            </div>
        @else
            <p class="mb-5 text-sm font-semibold text-slate-600">{{ trans_choice('frontend.instructors_found', $instructors->total()) }}</p>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($instructors as $instructor)
                    @include('frontend.components.instructor-card', [
                        'instructor' => $instructor,
                        'stats' => $stats[(string) $instructor->user_id] ?? [],
                    ])
                @endforeach
            </div>
            @include('frontend.components.pagination', ['paginator' => $instructors])
        @endif

        <section class="mt-14 overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-brand-900 to-accent-800 px-6 py-10 text-white sm:px-10">
            <div class="flex flex-col items-start gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="max-w-xl">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-200">{{ __('frontend.instructors_apply_banner') }}</p>
                    <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ __('frontend.instructor_apply_title') }}</h2>
                    <p class="mt-2 text-sm leading-7 text-white/80">{{ __('frontend.instructor_apply_description') }}</p>
                </div>
                <a href="{{ \App\Support\Lms\PublicRoute::url('instructor.apply', [], 'instructor/apply') }}" class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-800 transition-colors hover:bg-brand-50">
                    {{ __('frontend.instructor_apply_cta') }}
                    @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
                </a>
            </div>
        </section>
    </div>
@endsection
