@php
    $data = $data ?? [];
    $title = $data['title'] ?? __('frontend.block_newsletter_title');
    $description = $data['description'] ?? __('frontend.block_newsletter_description');
    $blogUrl = \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog');
    $coursesUrl = \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses');
@endphp

<section class="relative overflow-hidden rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-9 sm:px-10">
    <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-accent-200/40 blur-3xl" aria-hidden="true"></div>
    <div class="relative grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:gap-10">
        <div>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.18em] text-brand-700">
                @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-3.5 w-3.5'])
                {{ __('frontend.block_newsletter_eyebrow') }}
            </span>
            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $title }}</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">{{ $description }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ $blogUrl }}" class="btn-primary">
                {{ __('frontend.block_newsletter_cta_blog') }}
                @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
            </a>
            <a href="{{ $coursesUrl }}" class="btn-secondary">{{ __('frontend.block_newsletter_cta_courses') }}</a>
        </div>
    </div>
</section>
