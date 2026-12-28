@php
    $data = $data ?? [];
    $title = $data['title'] ?? __('frontend.block_instructor_cta_title');
    $description = $data['description'] ?? __('frontend.block_instructor_cta_description');
    $ctaLabel = $data['cta_label'] ?? __('frontend.instructor_apply_cta');
    $ctaUrl = $data['cta_url'] ?? \App\Support\Lms\PublicRoute::url('instructor.apply', [], 'instructor/apply');
    $image = $data['image'] ?? \App\Support\ThemeMedia::asset('instructor-cta.svg');
@endphp

<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-brand-900 to-accent-800 px-6 py-10 text-white sm:px-10 lg:px-14 lg:py-12">
    <div class="pointer-events-none absolute -right-16 top-1/2 h-64 w-64 -translate-y-1/2 rounded-full bg-accent-500/25 blur-3xl" aria-hidden="true"></div>
    <div class="relative grid items-center gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div>
            <span class="chip bg-white/10 text-white ring-1 ring-white/20">
                @include('frontend.components.icon', ['name' => 'graduation-cap', 'class' => 'h-3.5 w-3.5'])
                {{ __('frontend.become_instructor') }}
            </span>
            <h2 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $title }}</h2>
            <p class="mt-3 max-w-xl text-sm leading-7 text-white/80">{{ $description }}</p>
            <p class="mt-2 text-xs font-medium text-white/60">{{ __('frontend.instructor_apply_meta') }}</p>
            <a href="{{ $ctaUrl }}" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-800 transition-colors hover:bg-brand-50">
                {{ $ctaLabel }}
                @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
            </a>
        </div>
        <img src="{{ $image }}" alt="" class="hidden h-auto w-full max-w-xs justify-self-end lg:block" loading="lazy">
    </div>
</section>
