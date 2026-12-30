@extends('frontend.layout')

@php
    /** @var \Modules\Lms\Models\Bundle $bundle */
    $name = $bundle->displayName();
    $slug = $bundle->displaySlug();
    $bundleUrl = $canonical ?? \App\Support\Lms\PublicRoute::url('bundles.show', ['slug' => $slug], 'bundles/'.$slug);
    $rawDescription = $bundle->displayDescription();
    $safeDescription = $rawDescription
        ? app(\Digbly\Core\Support\HtmlSanitizer::class)->sanitize($rawDescription)
        : null;
    $descriptionHasHtml = $rawDescription !== null && $rawDescription !== strip_tags($rawDescription);
    $includedCourses = $includedCourses ?? collect();
    $relatedBundles = $relatedBundles ?? collect();
    $coursesCount = (int) ($coursesCount ?? $includedCourses->count());
    $lessonsCount = (int) ($lessonsCount ?? 0);
    $durationMinutes = (int) ($durationMinutes ?? 0);
    $price = (int) ($price ?? max(0, (int) $bundle->price));
    $compareAt = (int) ($compareAt ?? ($bundle->compare_at_price ?? 0));
    $savingsAmount = (int) ($savingsAmount ?? 0);
    $savingsPercent = (int) ($savingsPercent ?? $bundle->savingsPercent());
    $isAuthenticated = auth('web')->check();
    $hasCartRoute = $hasCartRoute ?? \App\Support\Lms\PublicRoute::has('cart.items.store');
    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $name,
        'description' => $metaDescription ?: ($rawDescription ?: __('frontend.bundles_meta_description_default')),
        'image' => $thumbnail ?? null,
        'sku' => (string) $bundle->getKey(),
        'brand' => ['@type' => 'Organization', 'name' => $siteName],
        'offers' => [
            '@type' => 'Offer',
            'price' => $schemaPrice ?? '0.00',
            'priceCurrency' => $schemaCurrency ?? 'USD',
            'availability' => 'https://schema.org/InStock',
            'url' => $bundleUrl,
        ],
    ]);
@endphp

@section('title', $metaTitle ?? $name)
@section('meta_description', $metaDescription ?? ($rawDescription ?: __('frontend.bundles_meta_description_default')))
@section('canonical', $canonical ?? url()->current())
@section('og_type', $ogType ?? 'product')
@section('og_title', $metaTitle ?? $name)
@section('og_description', $metaDescription ?? ($rawDescription ?: ''))
@section('og_image', $ogImage ?? $thumbnail ?? '')

@push('head')
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    @php
        $bundlesUrl = \App\Support\Lms\PublicRoute::url('bundles.index', [], 'bundles');
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="{{ __('frontend.breadcrumb_label') }}">
            <a href="{{ home_url() }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.home') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <a href="{{ $bundlesUrl }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.bundles') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <span class="min-w-0 truncate font-semibold text-slate-800">{{ $name }}</span>
        </nav>

        <header class="relative mb-8 overflow-hidden rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-8 sm:px-10">
            <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-brand-100/60 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-20 -left-16 h-56 w-56 rounded-full bg-accent-100/60 blur-2xl" aria-hidden="true"></div>

            <div class="relative grid items-center gap-8 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-10">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="chip bg-brand-600 text-white shadow-sm">
                            @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-3.5 w-3.5'])
                            {{ __('frontend.bundles') }}
                        </span>
                        @if ($savingsPercent > 0)
                            <span class="chip bg-rose-50 text-rose-600 ring-1 ring-rose-200">{{ __('frontend.bundles_savings_badge', ['percent' => $savingsPercent]) }}</span>
                        @endif
                        @if ($price === 0)
                            <span class="chip bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">{{ __('frontend.free') }}</span>
                        @endif
                    </div>

                    <h1 class="mt-4 text-3xl font-black leading-tight tracking-tight text-slate-900 sm:text-4xl">{{ $name }}</h1>

                    @if ($safeDescription)
                        @if ($descriptionHasHtml)
                            <div class="article-content mt-3 max-w-2xl">{!! $safeDescription !!}</div>
                        @else
                            <p class="mt-3 max-w-2xl whitespace-pre-line text-base leading-7 text-slate-600">{{ $rawDescription }}</p>
                        @endif
                    @endif

                    <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-600">
                        <span class="inline-flex items-center gap-1.5">
                            @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-4 w-4 text-brand-600'])
                            {{ trans_choice('frontend.bundles_course_count', $coursesCount) }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            @include('frontend.components.icon', ['name' => 'file-text', 'class' => 'h-4 w-4 text-brand-600'])
                            {{ trans_choice('frontend.lessons_count', $lessonsCount) }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            @include('frontend.components.icon', ['name' => 'clock', 'class' => 'h-4 w-4 text-brand-600'])
                            {{ lms_duration($durationMinutes) }}
                        </span>
                    </div>
                </div>

                <div class="relative">
                    <div class="overflow-hidden rounded-2xl border border-white/70 bg-white p-2 shadow-xl shadow-brand-900/10">
                        <img src="{{ $thumbnail }}" alt="{{ $name }}" class="aspect-[16/10] w-full rounded-xl object-cover" loading="eager">
                    </div>
                </div>
            </div>
        </header>

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="min-w-0 space-y-12">
                <section id="courses" class="scroll-mt-28 space-y-6">
                    @include('frontend.components.section-heading', [
                        'sectionEyebrow' => __('frontend.bundles_includes'),
                        'sectionTitle' => __('frontend.bundles_included_courses'),
                        'sectionDescription' => __('frontend.bundles_included_courses_description'),
                    ])

                    @if ($includedCourses->isEmpty())
                        <div class="card-surface flex flex-col items-center px-6 py-12 text-center">
                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                                @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-7 w-7'])
                            </span>
                            <h2 class="mt-4 text-lg font-bold text-slate-900">{{ __('frontend.bundles_empty_courses_title') }}</h2>
                            <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.bundles_empty_courses_description') }}</p>
                            <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-primary mt-5">{{ __('frontend.bundles_browse_courses') }}</a>
                        </div>
                    @else
                        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($includedCourses as $course)
                                @include('frontend.components.course-card', ['course' => $course])
                            @endforeach
                        </div>
                    @endif
                </section>

                @if ($relatedBundles->isNotEmpty())
                    <section class="space-y-6">
                        @include('frontend.components.section-heading', [
                            'sectionEyebrow' => __('frontend.bundles'),
                            'sectionTitle' => __('frontend.bundles_other'),
                            'sectionDescription' => __('frontend.bundles_other_description'),
                            'sectionActionUrl' => $bundlesUrl,
                            'sectionActionLabel' => __('frontend.block_view_all_bundles'),
                        ])
                        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($relatedBundles as $related)
                                @include('frontend.components.bundle-card', ['bundle' => $related])
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <aside class="space-y-5">
                <div class="card-surface sticky top-28 overflow-hidden">
                    <div class="space-y-4 p-5">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.bundles_price') }}</p>
                            <div class="mt-1 flex flex-wrap items-baseline gap-2">
                                @if ($price === 0)
                                    <span class="text-2xl font-black tracking-tight text-emerald-600">{{ __('frontend.free') }}</span>
                                @else
                                    <span class="text-2xl font-black tracking-tight text-slate-900">{{ lms_money($price) }}</span>
                                    @if ($compareAt > $price)
                                        <span class="text-sm font-medium text-slate-400 line-through"><span class="sr-only">{{ __('frontend.original_price') }}: </span>{{ lms_money($compareAt) }}</span>
                                    @endif
                                @endif
                            </div>
                        </div>

                        @if ($savingsAmount > 0)
                            <div class="rounded-xl border border-emerald-100 bg-emerald-50 px-3.5 py-3">
                                <p class="flex items-center gap-1.5 text-sm font-bold text-emerald-800">
                                    @include('frontend.components.icon', ['name' => 'percent', 'class' => 'h-4 w-4'])
                                    {{ __('frontend.bundles_savings', ['amount' => lms_money($savingsAmount)]) }} · {{ __('frontend.bundles_savings_percent', ['percent' => $savingsPercent]) }}
                                </p>
                                @if ($compareAt > $price)
                                    <p class="mt-1 text-xs text-emerald-700">{{ __('frontend.original_price') }}: {{ lms_money($compareAt) }}</p>
                                @endif
                            </div>
                        @endif

                        @if ($hasCartRoute)
                            <form method="POST" action="{{ \App\Support\Lms\PublicRoute::url('cart.items.store') }}" class="space-y-2.5">
                                @csrf
                                <input type="hidden" name="item_type" value="bundle">
                                <input type="hidden" name="item_id" value="{{ $bundle->getKey() }}">
                                <button type="submit" class="btn-primary w-full" name="buy_now" value="1">
                                    @include('frontend.components.icon', ['name' => 'shopping-cart', 'class' => 'h-4 w-4'])
                                    {{ $price === 0 ? __('frontend.enroll_now') : __('frontend.bundles_buy_now') }}
                                </button>
                                <button type="submit" class="btn-secondary w-full">
                                    {{ __('frontend.bundles_add_to_cart') }}
                                </button>
                            </form>
                        @else
                            <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-center text-sm text-slate-500">{{ __('frontend.bundles_cart_unavailable') }}</p>
                            <a href="{{ $bundlesUrl }}" class="btn-secondary w-full">{{ __('frontend.block_view_all_bundles') }}</a>
                        @endif

                        <p class="flex items-start gap-2 rounded-xl bg-surface/80 px-3.5 py-3 text-xs leading-5 text-slate-500">
                            @include('frontend.components.icon', ['name' => $isAuthenticated ? 'check-circle' : 'info', 'class' => 'mt-0.5 h-4 w-4 shrink-0 text-brand-600'])
                            <span>{{ $isAuthenticated ? __('frontend.bundles_signed_in_note') : __('frontend.bundles_guest_note') }}</span>
                        </p>

                        <div class="border-t border-slate-100 pt-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('frontend.bundles_includes') }}</p>
                            <ul class="mt-3 space-y-2.5 text-sm text-slate-600">
                                <li class="flex items-center gap-2.5">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ trans_choice('frontend.bundles_courses_included', $coursesCount) }}</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'file-text', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ __('frontend.lessons_count', ['count' => $lessonsCount]) }}</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'clock', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ lms_duration($durationMinutes) }}</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'unlock', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ __('frontend.lifetime_access') }}</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'award', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ __('frontend.certificate_included') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
