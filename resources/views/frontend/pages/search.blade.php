@extends('frontend.layout')

@section('title', $search !== '' ? __('frontend.search_results', ['query' => $search]) : __('frontend.search_title'))
@section('meta_description', __('frontend.search_heading'))

@section('content')
    @php
        $posts = $posts ?? ['data' => []];
        $courses = $courses ?? collect();
        $coursesTotal = (int) ($coursesTotal ?? 0);
        $postsTotal = (int) ($posts['total'] ?? 0);
        $hasQuery = $search !== '';
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <header class="overflow-hidden rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-10 sm:px-10">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ __('frontend.search_title') }}</p>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                @if ($hasQuery)
                    {{ __('frontend.search_results', ['query' => $search]) }}
                @else
                    {{ __('frontend.search_heading') }}
                @endif
            </h1>

            <form action="{{ home_url('search') }}" method="get" role="search" class="mt-5 flex max-w-xl flex-col gap-2 sm:flex-row">
                <label for="search-page-input" class="sr-only">{{ __('frontend.search') }}</label>
                <input
                    id="search-page-input"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="{{ __('frontend.search_site_placeholder') }}"
                    class="input-field min-w-0 flex-1"
                >
                <button type="submit" class="btn-primary shrink-0">
                    @include('frontend.components.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                    {{ __('frontend.search') }}
                </button>
            </form>

            @if (! $hasQuery)
                <div class="mt-4">
                    <p class="text-sm text-slate-500">{{ __('frontend.search_no_query') }}</p>
                    <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('frontend.search_suggestions') }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ((array) __('frontend.search_suggestions_items') as $suggestion)
                            <a href="{{ home_url('search', app()->getLocale()).'?q='.urlencode($suggestion) }}" class="chip bg-white text-brand-700 ring-1 ring-brand-100 hover:bg-brand-50">{{ $suggestion }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        </header>

        @if ($hasQuery && count($courses) === 0 && count($posts['data'] ?? []) === 0)
            <div class="card-surface mt-8 flex flex-col items-center px-6 py-12 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    @include('frontend.components.icon', ['name' => 'search', 'class' => 'h-7 w-7'])
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">{{ __('frontend.search_empty_title', ['query' => $search]) }}</h2>
                <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.search_empty_description') }}</p>
                <div class="mt-5 flex flex-wrap justify-center gap-3">
                    <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-primary">{{ __('frontend.hero_cta_default') }}</a>
                    <a href="{{ home_url() }}" class="btn-secondary">{{ __('frontend.back_home') }}</a>
                </div>
            </div>
        @endif

        @if ($hasQuery && count($courses) > 0)
            <section class="mt-10 space-y-5">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ __('frontend.search_courses_section') }}</h2>
                        <p class="text-sm text-slate-500">{{ trans_choice('frontend.search_courses_count', $coursesTotal) }}</p>
                    </div>
                    <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', ['q' => $search], 'courses?q='.urlencode($search)) }}" class="inline-flex min-h-6 items-center gap-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700">
                        {{ __('frontend.search_view_all_courses') }}
                        @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
                    </a>
                </div>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($courses as $course)
                        @include('frontend.components.course-card', ['course' => $course])
                    @endforeach
                </div>
            </section>
        @endif

        @if ($hasQuery && count($posts['data'] ?? []) > 0)
            <section class="mt-12 space-y-5">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ __('frontend.search_posts_section') }}</h2>
                        <p class="text-sm text-slate-500">{{ trans_choice('frontend.search_posts_count', $postsTotal) }}</p>
                    </div>
                    <a href="{{ \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog') }}" class="inline-flex min-h-6 items-center gap-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700">
                        {{ __('frontend.search_view_all_posts') }}
                        @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
                    </a>
                </div>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts['data'] as $post)
                        @include('frontend.components.post-card', ['post' => $post])
                    @endforeach
                </div>
                @include('frontend.components.pagination', ['paginator' => $posts])
            </section>
        @endif
    </div>
@endsection
