@php
    $data = $data ?? [];
    $eyebrow = $data['eyebrow'] ?? __('frontend.hero_eyebrow_default');
    $title = $data['title'] ?? __('frontend.hero_title_default');
    $description = $data['description'] ?? __('frontend.hero_subtitle_default');
    $primaryLabel = $data['primary_label'] ?? __('frontend.hero_cta_default');
    $primaryUrl = $data['primary_url'] ?? \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses');
    $secondaryLabel = $data['secondary_label'] ?? __('frontend.hero_secondary_cta_default');
    $secondaryUrl = $data['secondary_url'] ?? \App\Support\Lms\PublicRoute::url('instructor.apply', [], 'instructor/apply');
    $image = $data['image'] ?? \App\Support\ThemeMedia::asset('hero-illustration.svg');
    $imageAlt = $data['image_alt'] ?? __('frontend.hero_image_alt');
    $stats = $data['stats'] ?? [];
@endphp

<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-600 to-accent-600 px-6 py-12 text-white shadow-xl shadow-brand-900/15 sm:px-10 lg:px-14 lg:py-16">
    <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-28 -left-16 h-72 w-72 rounded-full bg-accent-400/25 blur-3xl" aria-hidden="true"></div>

    <div class="relative grid items-center gap-10 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-12">
        <div class="reveal-up">
            @if (! empty($eyebrow))
                <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-white/95 backdrop-blur">
                    @include('frontend.components.icon', ['name' => 'sparkles', 'class' => 'h-3.5 w-3.5'])
                    {{ $eyebrow }}
                </span>
            @endif

            <h1 class="mt-5 text-3xl font-black leading-[1.12] tracking-tight sm:text-4xl lg:text-[2.85rem]">{{ $title }}</h1>
            <p class="mt-4 max-w-xl text-base leading-7 text-white/85">{{ $description }}</p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                <a href="{{ $primaryUrl }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-700 shadow-lg shadow-brand-950/10 transition-colors hover:bg-brand-50">
                    {{ $primaryLabel }}
                    @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
                </a>
                <a href="{{ $secondaryUrl }}" class="btn-light">
                    @include('frontend.components.icon', ['name' => 'users', 'class' => 'h-4 w-4'])
                    {{ $secondaryLabel }}
                </a>
            </div>

            @if (count($stats) > 0)
                <dl class="mt-9 grid max-w-lg grid-cols-3 gap-4 border-t border-white/20 pt-6">
                    @foreach ($stats as $stat)
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-white/70">{{ $stat['label'] ?? '' }}</dt>
                            <dd class="mt-0.5 text-xl font-extrabold tracking-tight text-white sm:text-2xl">{{ $stat['value'] ?? '' }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>

        <div class="relative hidden lg:block">
            <div class="hero-float relative rounded-3xl border border-white/20 bg-white/10 p-4 shadow-2xl shadow-brand-950/25 backdrop-blur">
                <img src="{{ $image }}" alt="{{ $imageAlt }}" class="h-auto w-full rounded-2xl" loading="eager">
            </div>
            <div class="absolute -bottom-4 -left-5 flex items-center gap-3 rounded-2xl border border-white/20 bg-white px-4 py-3 text-slate-800 shadow-xl shadow-brand-950/20">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    @include('frontend.components.icon', ['name' => 'badge-check', 'class' => 'h-5 w-5'])
                </span>
                <div class="leading-tight">
                    <p class="text-xs font-bold text-slate-900">{{ __('frontend.certificate_included') }}</p>
                    <p class="text-[11px] text-slate-500">{{ __('frontend.hero_stat_courses') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
