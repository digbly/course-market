@extends('frontend.layout')

@section('title', $heading ?? __('frontend.blog_title'))
@section('meta_description', $subheading ?? __('frontend.blog_subtitle'))

@section('content')
    @php
        $categories = $categories ?? [];
        $posts = $posts ?? ['data' => []];
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <header class="mb-8 rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-10 sm:px-10">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ __('frontend.blog') }}</p>
            <h1 class="mt-1.5 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $heading ?? __('frontend.blog_title') }}</h1>
            <p class="mt-2 max-w-xl text-sm leading-6 text-slate-500 sm:text-base">{{ $subheading ?? '' }}</p>
        </header>

        @if (count($categories) > 0)
            <nav class="mb-8 flex flex-wrap items-center gap-2" aria-label="{{ __('frontend.blog_categories') }}">
                <a href="{{ \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog') }}" class="chip bg-brand-600 text-white shadow-sm">{{ __('frontend.blog_all_categories') }}</a>
                @foreach ($categories as $category)
                    <a href="{{ $category['url'] ?? '#' }}" class="chip bg-white text-slate-600 ring-1 ring-slate-200 transition-colors hover:bg-brand-50 hover:text-brand-700">{{ $category['name'] }}</a>
                @endforeach
            </nav>
        @endif

        @if (count($posts['data'] ?? []) === 0)
            <div class="card-surface flex flex-col items-center px-6 py-12 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    @include('frontend.components.icon', ['name' => 'file-text', 'class' => 'h-7 w-7'])
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">{{ __('frontend.blog_empty_title') }}</h2>
                <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.blog_empty_description') }}</p>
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
