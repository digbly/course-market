@php
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $siteLogo = $siteLogo ?? null;
    $messages = $messages ?? trans('frontend');
    $navMenu = $navMenu ?? [];
    $secondaryNav = $secondaryNav ?? [];
    $footerCompanyNav = $footerCompanyNav ?? [];
    $footerStudentNav = $footerStudentNav ?? [];
    $footerInstructorNav = $footerInstructorNav ?? [];
    $footerPolicyNav = $footerPolicyNav ?? [];
    $cart = $cart ?? ['count' => 0];
    $flash = $flash ?? [];
    $authUser = $authUser ?? auth('web')->user();
    $authInstructorProfile = $authInstructorProfile ?? null;
    $currentLocale = $currentLocale ?? app()->getLocale();

    // Inline @section('title', '...') values are escaped once by Blade when the
    // section is stored; decode them before the layout escapes attributes so
    // quotes and ampersands are only encoded a single time.
    $metaTitle = html_entity_decode(trim((string) $__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $metaDescription = html_entity_decode(trim((string) $__env->yieldContent('meta_description')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $canonical = trim((string) $__env->yieldContent('canonical')) ?: url()->current();
    $ogTitle = trim((string) $__env->yieldContent('og_title')) ?: ($metaTitle !== '' ? $metaTitle : $siteName);
    $ogDescription = trim((string) $__env->yieldContent('og_description')) ?: $metaDescription;
    $ogImage = trim((string) $__env->yieldContent('og_image'));
    $ogType = trim((string) $__env->yieldContent('og_type')) ?: 'website';
    $robots = trim((string) $__env->yieldContent('robots'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $metaTitle !== '' ? $metaTitle : $siteName }}</title>
        @if ($metaDescription !== '')
            <meta name="description" content="{{ $metaDescription }}">
        @endif
        <link rel="canonical" href="{{ $canonical }}">
        @if ($robots !== '')
            <meta name="robots" content="{{ $robots }}">
        @endif

        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:type" content="{{ $ogType }}">
        <meta property="og:title" content="{{ $ogTitle }}">
        @if ($ogDescription !== '')
            <meta property="og:description" content="{{ $ogDescription }}">
        @endif
        <meta property="og:url" content="{{ $canonical }}">
        @if ($ogImage !== '')
            <meta property="og:image" content="{{ $ogImage }}">
        @endif
        <meta name="twitter:card" content="{{ $ogImage !== '' ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $ogTitle }}">
        @if ($ogDescription !== '')
            <meta name="twitter:description" content="{{ $ogDescription }}">
        @endif
        @if ($ogImage !== '')
            <meta name="twitter:image" content="{{ $ogImage }}">
        @endif

        <link rel="icon" type="image/svg+xml" href="{{ \App\Support\ThemeMedia::asset('favicon.svg') }}">

        {{-- Pages, including 404, must still render before the assets are built. --}}
        @if (is_file(public_path('hot')) || is_file(public_path('build/manifest.json')))
            @vite(['resources/js/frontend.js'])
        @endif

        @stack('head')
    </head>
    <body class="font-sans antialiased bg-surface text-slate-800">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
            {{ $messages['skip_to_content'] ?? 'Skip to content' }}
        </a>

        <div class="flex min-h-screen flex-col">
            @include('frontend.components.header')

            @include('frontend.components.flash', ['flash' => $flash])

            <main id="main-content" class="min-w-0 flex-1">
                @yield('content')
            </main>

            @include('frontend.components.footer')
        </div>

        @stack('scripts')
    </body>
</html>
