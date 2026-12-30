@extends('frontend.layout')

@section('title', $metaTitle ?? ($post['title'] ?? ''))
@section('meta_description', $metaDescription ?? ($post['description'] ?? ''))
@section('og_type', 'article')
@section('og_title', $post['title'] ?? '')
@section('og_description', $post['description'] ?? '')
@section('canonical', $post['url'] ?? url()->current())

@php
    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post['title'] ?? '',
        'description' => $post['description'] ?? null,
        'datePublished' => $post['created_at'] ?? null,
        'author' => ! empty($post['author_name']) ? ['@type' => 'Person', 'name' => $post['author_name']] : null,
        'publisher' => ['@type' => 'Organization', 'name' => $siteName],
        'mainEntityOfPage' => $post['url'] ?? url()->current(),
    ]);
@endphp

@push('head')
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    @php
        $commentStatus = $commentStatus ?? null;
        $comments = $comments ?? ['data' => [], 'total' => 0];
        $relatedPosts = $relatedPosts ?? [];
        $formatDate = fn (?string $value): string => ! empty($value)
            ? \Illuminate\Support\Carbon::parse($value)->format('M j, Y')
            : '';
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="{{ __('frontend.breadcrumb_label') }}">
            <a href="{{ home_url() }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.home') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <a href="{{ \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog') }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.blog') }}</a>
        </nav>

        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_19rem]">
            <article class="min-w-0">
                <header class="overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-600 to-accent-600 px-6 py-10 text-white sm:px-10 sm:py-12">
                    @if (count($post['categories'] ?? []) > 0)
                        <div class="mb-4 flex flex-wrap gap-2">
                            @foreach ($post['categories'] as $category)
                                <a href="{{ $category['url'] ?? '#' }}" class="chip bg-white/15 text-white hover:bg-white/25">{{ $category['name'] }}</a>
                            @endforeach
                        </div>
                    @endif

                    <h1 class="text-3xl font-black leading-tight tracking-tight sm:text-4xl">{{ $post['title'] ?? '' }}</h1>

                    @if (! empty($post['description']))
                        <p class="mt-3 max-w-2xl text-base leading-7 text-white/85">{{ $post['description'] }}</p>
                    @endif

                    <div class="mt-5 flex flex-wrap items-center gap-3 text-xs text-white/85">
                        <span class="inline-flex items-center gap-1.5">
                            @include('frontend.components.icon', ['name' => 'user', 'class' => 'h-3.5 w-3.5'])
                            {{ $post['author_name'] ?? $siteName }}
                        </span>
                        <span aria-hidden="true">&bull;</span>
                        <span class="inline-flex items-center gap-1.5">
                            @include('frontend.components.icon', ['name' => 'calendar', 'class' => 'h-3.5 w-3.5'])
                            {{ $formatDate($post['created_at'] ?? null) }}
                        </span>
                        <span aria-hidden="true">&bull;</span>
                        <span class="inline-flex items-center gap-1.5">
                            @include('frontend.components.icon', ['name' => 'eye', 'class' => 'h-3.5 w-3.5'])
                            {{ $post['views'] ?? 0 }} {{ __('frontend.views') }}
                        </span>
                    </div>
                </header>

                <div class="card-surface mt-6 p-6 sm:p-9">
                    <div class="article-content">{!! $post['content'] ?? '' !!}</div>
                </div>

                <section id="comments" class="mt-10 border-t border-slate-200 pt-8">
                    <h2 class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-slate-900">
                        {{ __('frontend.comments') }}
                        <span class="text-sm font-semibold text-slate-400">({{ $comments['total'] ?? 0 }})</span>
                    </h2>

                    @if (! empty($commentStatus))
                        <p class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">{{ $commentStatus }}</p>
                    @endif

                    <div class="mt-6">
                        @include('frontend.components.comments.comment-list', ['postId' => $post['id'] ?? null, 'comments' => $comments['data'] ?? []])
                    </div>

                    @include('frontend.components.pagination', ['paginator' => $comments])

                    <div class="card-surface mt-8 p-6">
                        <h3 class="mb-4 flex items-center gap-2 text-base font-bold text-slate-900">
                            @include('frontend.components.icon', ['name' => 'message-square', 'class' => 'h-4 w-4 text-brand-600'])
                            {{ __('frontend.leave_comment') }}
                        </h3>
                        @include('frontend.components.comments.comment-form', [
                            'postId' => $post['id'] ?? null,
                            'submitLabel' => __('frontend.submit_comment'),
                        ])
                    </div>
                </section>
            </article>

            <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start">
                @if (count($relatedPosts) > 0)
                    <section class="card-surface p-5">
                        <h2 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-slate-900">
                            @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-4 w-4 text-brand-600'])
                            {{ __('frontend.related_posts') }}
                        </h2>
                        <ul class="space-y-4">
                            @foreach ($relatedPosts as $related)
                                <li>
                                    <a href="{{ $related['url'] ?? '#' }}" class="block py-1 text-sm font-semibold leading-snug text-slate-700 transition-colors hover:text-brand-700">{{ $related['title'] }}</a>
                                    <span class="mt-0.5 block text-xs text-slate-400">{{ $formatDate($related['created_at'] ?? null) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if (count($post['categories'] ?? []) > 0)
                    <section class="card-surface p-5">
                        <h2 class="mb-3 text-sm font-bold uppercase tracking-wider text-slate-900">{{ __('frontend.categories') }}</h2>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($post['categories'] as $category)
                                <a href="{{ $category['url'] ?? '#' }}" class="chip bg-brand-50 text-brand-700 hover:bg-brand-100">{{ $category['name'] }}</a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </div>
@endsection
