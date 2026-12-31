@extends('frontend.layout')

@section('title', $heading ?? '')
@section('meta_description', $subheading ?? $metaDescription ?? '')

@section('content')
    @php
        $template = $template ?? null;
        $blocks = $blocks ?? [];
        $hasBlocks = $template !== null && count($blocks) > 0;
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-12">
        @if ($hasBlocks)
            <div class="space-y-12 lg:space-y-16">
                @foreach ($template['blocks'] ?? [] as $container => $containerLabel)
                    @foreach ($blocks[$container] ?? [] as $block)
                        @include('frontend.components.block-renderer', ['block' => $block])
                    @endforeach
                @endforeach
            </div>
        @else
            <article class="mx-auto max-w-3xl">
                @if (! empty($heading))
                    <header class="mb-6">
                        <span class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ $siteName }}</span>
                        <h1 class="mt-1.5 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $heading }}</h1>
                    </header>
                @endif

                <div class="card-surface p-6 sm:p-9">
                    @if (! empty($content))
                        <div class="article-content">{!! $content !!}</div>
                    @else
                        <p class="text-sm text-slate-500">{{ __('frontend.no_content') }}</p>
                    @endif
                </div>
            </article>

            @if (! empty($contactDetails))
                <div class="mx-auto mt-8 max-w-3xl">
                    @include('frontend.components.contact-details', ['details' => $contactDetails])
                </div>
            @endif
        @endif
    </div>
@endsection
