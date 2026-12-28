@extends('frontend.layout')

@section('title', $metaTitle ?? __('frontend.bundles_title'))
@section('meta_description', $metaDescription ?? __('frontend.bundles_subtitle'))
@section('canonical', $canonical ?? \App\Support\Lms\PublicRoute::url('bundles.index', [], 'bundles'))

@section('content')
    @php
        $bundles = $bundles ?? [];
        $search = $search ?? '';
        $total = method_exists($bundles, 'total') ? (int) $bundles->total() : count($bundles);
        $bundlesUrl = \App\Support\Lms\PublicRoute::url('bundles.index', [], 'bundles');
        $searchUrl = \App\Support\Lms\PublicRoute::url('bundles.index', ['q' => $search], 'bundles?q='.urlencode($search));
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <header class="mb-8 overflow-hidden rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-10 sm:px-10">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ __('frontend.bundles') }}</p>
            <h1 class="mt-1.5 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $heading ?? __('frontend.bundles_title') }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-base">{{ $subheading ?? __('frontend.bundles_subtitle') }}</p>

            <form action="{{ $bundlesUrl }}" method="get" role="search" class="mt-5 flex max-w-xl flex-col gap-2 sm:flex-row">
                <label for="bundles-search" class="sr-only">{{ __('frontend.search') }}</label>
                <input
                    id="bundles-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="{{ __('frontend.bundles_search_placeholder') }}"
                    class="input-field min-w-0 flex-1"
                >
                <button type="submit" class="btn-primary shrink-0">
                    @include('frontend.components.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                    {{ __('frontend.search') }}
                </button>
                @if ($search !== '')
                    <a href="{{ $bundlesUrl }}" class="btn-secondary shrink-0">{{ __('frontend.clear_filters') }}</a>
                @endif
            </form>
        </header>

        @if ($total === 0)
            <div class="card-surface flex flex-col items-center px-6 py-12 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-7 w-7'])
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">
                    @if ($search !== '')
                        {{ __('frontend.search_empty_title', ['query' => $search]) }}
                    @else
                        {{ __('frontend.bundles_empty_title') }}
                    @endif
                </h2>
                <p class="mt-1 max-w-md text-sm text-slate-500">
                    @if ($search !== '')
                        {{ __('frontend.search_empty_description') }}
                    @else
                        {{ __('frontend.bundles_empty_description') }}
                    @endif
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-3">
                    <a href="{{ $search !== '' ? $bundlesUrl : \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-primary">
                        {{ $search !== '' ? __('frontend.clear_filters') : __('frontend.bundles_browse_courses') }}
                    </a>
                    @if ($search !== '')
                        <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-secondary">{{ __('frontend.bundles_browse_courses') }}</a>
                    @endif
                </div>
            </div>
        @else
            <p class="mb-5 text-sm font-semibold text-slate-600">
                @if ($search !== '')
                    {{ __('frontend.results_for', ['query' => $search]) }} · {{ __('frontend.bundles_found', ['count' => $total]) }}
                @else
                    {{ __('frontend.bundles_found', ['count' => $total]) }}
                @endif
            </p>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($bundles as $bundle)
                    @include('frontend.components.bundle-card', ['bundle' => $bundle])
                @endforeach
            </div>

            @include('frontend.components.pagination', ['paginator' => $bundles])
        @endif
    </div>
@endsection
