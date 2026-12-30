@extends('frontend.layout')

@section('title', $metaTitle ?? ($heading ?? __('frontend.categories_title')))
@section('meta_description', $metaDescription ?? ($subheading ?? ''))
@section('canonical', $canonical ?? url()->current())

@section('content')
    @php
        $courses = $courses ?? [];
        $children = $children ?? collect();
        $categories = $categories ?? collect();
        $levels = $levels ?? [];
        $languages = $languages ?? [];
        $total = method_exists($courses, 'total') ? $courses->total() : count($courses);
        $categoryUrl = \App\Support\Lms\PublicRoute::url('categories.show', ['slug' => ($category->translated()?->slug ?? "")], 'categories/'.($category->translated()?->slug ?? ""));
        $current = fn (string $key, string $default = '') => (string) request()->query($key, $default);
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="{{ __('frontend.breadcrumb_label') }}">
            <a href="{{ home_url() }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.home') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.courses') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <span class="font-semibold text-slate-800">{{ $heading ?? '' }}</span>
        </nav>

        <header class="mb-8 overflow-hidden rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-9 sm:px-10">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-brand-100">
                    <img src="{{ $categoryImage }}" alt="{{ $heading }}" class="h-full w-full object-cover">
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ __('frontend.category_breadcrumb') }}</p>
                    <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $heading }}</h1>
                    @if (! empty($subheading))
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-base">{{ $subheading }}</p>
                    @endif
                    <p class="mt-2 text-sm font-semibold text-brand-700">{{ trans_choice('frontend.category_courses_count', $total) }}</p>
                </div>
            </div>

            @if ($children->isNotEmpty())
                <div class="mt-5 border-t border-brand-100/70 pt-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.category_subcategories') }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($children as $child)
                            <a href="{{ \App\Support\Lms\PublicRoute::url('categories.show', ['slug' => ($child->translated()?->slug ?? "")], 'categories/'.($child->translated()?->slug ?? "")) }}" class="chip bg-white text-brand-700 ring-1 ring-brand-100 hover:bg-brand-50">
                                {{ $child->displayName() }}
                                <span class="text-[10px] text-slate-400">({{ (int) ($child->published_courses_count ?? 0) }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </header>

        <details class="card-surface mb-6 p-4 lg:hidden">
            <summary class="flex cursor-pointer items-center justify-between gap-3 text-sm font-bold text-slate-900">
                <span class="inline-flex items-center gap-2">
                    @include('frontend.components.icon', ['name' => 'sliders', 'class' => 'h-4 w-4 text-brand-600'])
                    {{ __('frontend.filters') }}
                </span>
                @include('frontend.components.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4 text-slate-400'])
            </summary>
            <div class="mt-4 border-t border-slate-100 pt-4">
                @include('frontend.components.course-filters', [
                    'prefix' => 'mobile',
                    'action' => $categoryUrl,
                    'showCategory' => false,
                    'categories' => $categories,
                    'levels' => $levels,
                    'languages' => $languages,
                    'clearUrl' => $categoryUrl,
                ])
            </div>
        </details>

        <div class="grid gap-8 lg:grid-cols-[17rem_minmax(0,1fr)]">
            <aside class="hidden lg:block">
                <div class="card-surface sticky top-28 p-5">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-slate-900">
                        @include('frontend.components.icon', ['name' => 'sliders', 'class' => 'h-4 w-4 text-brand-600'])
                        {{ __('frontend.filters') }}
                    </h2>
                    @include('frontend.components.course-filters', [
                        'prefix' => 'desktop',
                        'action' => $categoryUrl,
                        'showCategory' => false,
                        'categories' => $categories,
                        'levels' => $levels,
                        'languages' => $languages,
                        'clearUrl' => $categoryUrl,
                    ])
                </div>
            </aside>

            <div class="min-w-0">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-extrabold tracking-tight text-slate-900">{{ __('frontend.category_courses_title', ['name' => $heading]) }}</h2>
                    <p class="text-sm font-semibold text-slate-600">{{ trans_choice('frontend.courses_found', $total) }}</p>
                </div>

                @if ($total === 0)
                    <div class="card-surface flex flex-col items-center px-6 py-12 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                            @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-7 w-7'])
                        </span>
                        <h3 class="mt-4 text-lg font-bold text-slate-900">{{ __('frontend.category_empty_title') }}</h3>
                        <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.category_empty_description') }}</p>
                        <div class="mt-5 flex flex-wrap justify-center gap-3">
                            <a href="{{ home_url('courses') }}" class="btn-primary">{{ __('frontend.browse_categories') }}</a>
                            <a href="{{ $categoryUrl }}" class="btn-secondary">{{ __('frontend.clear_filters') }}</a>
                        </div>
                    </div>
                @else
                    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($courses as $course)
                            @include('frontend.components.course-card', ['course' => $course])
                        @endforeach
                    </div>
                    @include('frontend.components.pagination', ['paginator' => $courses])
                @endif
            </div>
        </div>
    </div>
@endsection
