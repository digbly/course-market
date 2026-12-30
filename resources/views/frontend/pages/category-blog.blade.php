@extends('frontend.layout')

@section('title', $heading ?? '')
@section('meta_description', $subheading ?? '')

@section('content')
    @php
        $posts = $posts ?? ['data' => []];
        $category = $category ?? ['name' => $heading ?? '', 'url' => null];
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="{{ __('frontend.breadcrumb_label') }}">
            <a href="{{ home_url() }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.home') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <a href="{{ \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog') }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.blog') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <span class="font-semibold text-slate-800">{{ $heading ?? '' }}</span>
        </nav>

        <header class="mb-8 rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-9 sm:px-10">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ __('frontend.blog_category_title') }}</p>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $heading ?? '' }}</h1>
            @if (! empty($subheading))
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-base">{{ $subheading }}</p>
            @endif
        </header>

        @if (count($posts['data'] ?? []) === 0)
            <div class="card-surface flex flex-col items-center px-6 py-12 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    @include('frontend.components.icon', ['name' => 'file-text', 'class' => 'h-7 w-7'])
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">{{ __('frontend.blog_empty_title') }}</h2>
                <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.blog_empty_description') }}</p>
                <a href="{{ \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog') }}" class="btn-secondary mt-5">{{ __('frontend.blog_back') }}</a>
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts['data'] as $post)
                    @include('frontend.components.post-card', ['post' => $post])
                @endforeach
            </div>
        @endif

        @include('frontend.components.pagination', ['paginator' => $posts])
    </div>
@endsection
