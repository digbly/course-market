@extends('frontend.layout')

@section('title', $metaTitle ?? ($heading ?? __('frontend.courses_title')))
@section('meta_description', $metaDescription ?? ($subheading ?? ''))
@section('canonical', \App\Support\Lms\PublicRoute::url('courses.index'))

@section('content')
    @php
        $courses = $courses ?? [];
        $categories = $categories ?? collect();
        $levels = $levels ?? [];
        $languages = $languages ?? [];
        $total = method_exists($courses, 'total') ? $courses->total() : count($courses);
        $current = fn (string $key, string $default = '') => (string) request()->query($key, $default);
        $removeQuery = fn (string $key) => request()->fullUrlWithQuery([$key => null]);

        $activeFilters = [];
        if ($current('q') !== '') {
            $activeFilters[] = ['label' => __('frontend.filter_search').': '.$current('q'), 'url' => $removeQuery('q')];
        }
        if ($current('category') !== '') {
            $activeCategory = $categories->first(fn ($cat) => ($cat->translated()?->slug ?? "") === $current('category') || (string) $cat->getKey() === $current('category'));
            $activeFilters[] = ['label' => __('frontend.filter_category').': '.($activeCategory?->displayName() ?? $current('category')), 'url' => $removeQuery('category')];
        }
        if ($current('level') !== '') {
            $activeFilters[] = ['label' => __('frontend.level_label').': '.__('frontend.level_'.$current('level')), 'url' => $removeQuery('level')];
        }
        if ($current('language') !== '') {
            $activeFilters[] = ['label' => __('frontend.language_label').': '.strtoupper($current('language')), 'url' => $removeQuery('language')];
        }
        if ($current('price') !== '') {
            $activeFilters[] = ['label' => __('frontend.filter_price').': '.__('frontend.filter_price_'.$current('price')), 'url' => $removeQuery('price')];
        }
        if ($current('duration') !== '') {
            $activeFilters[] = ['label' => __('frontend.filter_duration').': '.__('frontend.filter_duration_'.$current('duration')), 'url' => $removeQuery('duration')];
        }
        if ($current('rating') !== '') {
            $activeFilters[] = ['label' => __('frontend.filter_rating').': '.$current('rating').'+', 'url' => $removeQuery('rating')];
        }
        if ($current('min_price') !== '' || $current('max_price') !== '') {
            $range = $current('min_price', '0').' – '.($current('max_price') !== '' ? $current('max_price') : '∞');
            $activeFilters[] = ['label' => __('frontend.price_range').': '.$range, 'url' => request()->fullUrlWithQuery(['min_price' => null, 'max_price' => null])];
        }
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <header class="mb-8 rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-9 sm:px-10">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ __('frontend.courses') }}</p>
            <h1 class="mt-1.5 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $heading ?? __('frontend.courses_title') }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-base">{{ $subheading ?? __('frontend.courses_subtitle') }}</p>
        </header>

        <details class="card-surface mb-6 p-4 lg:hidden">
            <summary class="flex cursor-pointer items-center justify-between gap-3 text-sm font-bold text-slate-900">
                <span class="inline-flex items-center gap-2">
                    @include('frontend.components.icon', ['name' => 'sliders', 'class' => 'h-4 w-4 text-brand-600'])
                    {{ __('frontend.filters') }}
                    @if (count($activeFilters) > 0)
                        <span class="rounded-full bg-brand-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ count($activeFilters) }}</span>
                    @endif
                </span>
                @include('frontend.components.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4 text-slate-400'])
            </summary>
            <div class="mt-4 border-t border-slate-100 pt-4">
                @include('frontend.components.course-filters', [
                    'prefix' => 'mobile',
                    'action' => home_url('courses'),
                    'categories' => $categories,
                    'levels' => $levels,
                    'languages' => $languages,
                    'clearUrl' => home_url('courses'),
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
                        'action' => home_url('courses'),
                        'categories' => $categories,
                        'levels' => $levels,
                        'languages' => $languages,
                        'clearUrl' => home_url('courses'),
                    ])
                </div>
            </aside>

            <div class="min-w-0">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-semibold text-slate-600">{{ __('frontend.courses_found', ['count' => $total]) }}</p>
                    @if ($current('q') !== '')
                        <p class="text-sm text-slate-500">{{ __('frontend.results_for', ['query' => $current('q')]) }}</p>
                    @endif
                </div>

                @if (count($activeFilters) > 0)
                    <div class="mb-6 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.active_filters') }}</span>
                        @foreach ($activeFilters as $filter)
                            <a href="{{ $filter['url'] }}" class="chip bg-brand-50 text-brand-700 hover:bg-brand-100">
                                {{ $filter['label'] }}
                                @include('frontend.components.icon', ['name' => 'x', 'class' => 'h-3 w-3'])
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($total === 0)
                    <div class="card-surface flex flex-col items-center px-6 py-12 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                            @include('frontend.components.icon', ['name' => 'search', 'class' => 'h-7 w-7'])
                        </span>
                        <h2 class="mt-4 text-lg font-bold text-slate-900">{{ __('frontend.empty_courses_title') }}</h2>
                        <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.empty_courses_description') }}</p>
                        <a href="{{ home_url('courses') }}" class="btn-secondary mt-5">{{ __('frontend.clear_filters') }}</a>

                        @if ($categories->isNotEmpty())
                            <div class="mt-6 w-full max-w-2xl">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.browse_categories') }}</p>
                                <div class="mt-3 flex flex-wrap justify-center gap-2">
                                    @foreach ($categories->take(6) as $cat)
                                        <a href="{{ \App\Support\Lms\PublicRoute::url('categories.show', ['slug' => ($cat->translated()?->slug ?? "")], 'categories/'.($cat->translated()?->slug ?? "")) }}" class="chip bg-white text-brand-700 ring-1 ring-brand-100 hover:bg-brand-50">{{ $cat->displayName() }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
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
