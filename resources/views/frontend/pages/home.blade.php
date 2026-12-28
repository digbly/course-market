@extends('frontend.layout')

@section('title', $heading ?? __('frontend.home_title_default'))
@section('meta_description', $subheading ?? __('frontend.home_meta_description_default'))

@section('content')
    @php
        $template = $template ?? null;
        $blocks = $blocks ?? [];
        $hasBlocks = $template !== null && count($blocks) > 0;
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:py-10">
        @if ($hasBlocks)
            <div class="space-y-12 lg:space-y-16">
                @foreach ($template['blocks'] ?? [] as $container => $containerLabel)
                    @foreach ($blocks[$container] ?? [] as $block)
                        @include('frontend.components.block-renderer', ['block' => $block])
                    @endforeach
                @endforeach
            </div>
        @else
            <section class="card-surface px-6 py-12 text-center sm:px-10">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    @include('frontend.components.icon', ['name' => 'graduation-cap', 'class' => 'h-7 w-7'])
                </span>
                <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $heading ?? __('frontend.home_title_default') }}</h1>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-500">{{ $subheading ?? __('frontend.home_meta_description_default') }}</p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-primary">{{ __('frontend.hero_cta_default') }}</a>
                    <a href="{{ \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog') }}" class="btn-secondary">{{ __('frontend.page_explore_blog') }}</a>
                </div>
            </section>
        @endif
    </div>
@endsection
