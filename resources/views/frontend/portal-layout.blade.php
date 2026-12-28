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

    $portalArea = $portalArea ?? 'student';
    if (! in_array($portalArea, ['student', 'instructor'], true)) {
        $portalArea = 'student';
    }
    $areaLabel = $portalArea === 'instructor' ? $messages['portal_instructor_area'] : $messages['portal_student_area'];
    $areaIcon = $portalArea === 'instructor' ? 'monitor' : 'graduation-cap';
    $otherArea = $portalArea === 'instructor' ? 'student' : 'instructor';
    $otherAreaLabel = $otherArea === 'instructor' ? $messages['portal_instructor_area'] : $messages['portal_student_area'];
    $otherAreaUrl = $otherArea === 'instructor'
        ? \App\Support\Lms\PublicRoute::url('instructor.dashboard', [], 'instructor')
        : \App\Support\Lms\PublicRoute::url('student.dashboard', [], 'student');

    $metaTitle = trim((string) $__env->yieldContent('title'));
    $metaDescription = trim((string) $__env->yieldContent('meta_description'));
    $canonical = trim((string) $__env->yieldContent('canonical')) ?: url()->current();
    $robots = trim((string) $__env->yieldContent('robots')) ?: 'noindex, nofollow';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $metaTitle !== '' ? $metaTitle.' · ' : '' }}{{ $areaLabel }} · {{ $siteName }}</title>
        @if ($metaDescription !== '')
            <meta name="description" content="{{ $metaDescription }}">
        @endif
        <link rel="canonical" href="{{ $canonical }}">
        <meta name="robots" content="{{ $robots }}">
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:title" content="{{ $metaTitle !== '' ? $metaTitle : $areaLabel }}">
        <meta property="og:url" content="{{ $canonical }}">

        <link rel="icon" type="image/svg+xml" href="{{ \App\Support\ThemeMedia::asset('favicon.svg') }}">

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
                <div class="border-b border-slate-200/70 bg-white/70">
                    <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                @include('frontend.components.icon', ['name' => $areaIcon, 'class' => 'h-5 w-5'])
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold uppercase tracking-[0.16em] text-brand-600">{{ $areaLabel }}</p>
                                <h1 class="truncate text-lg font-extrabold tracking-tight text-slate-900">
                                    {{ $authUser ? __('frontend.portal_welcome', ['name' => $authUser->name]) : __('frontend.portal_guest') }}
                                </h1>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($authUser)
                                <span class="chip bg-slate-100 text-slate-600">
                                    @include('frontend.components.icon', ['name' => 'user', 'class' => 'h-3.5 w-3.5'])
                                    {{ $authUser->email }}
                                </span>
                            @endif
                            <a href="{{ $otherAreaUrl }}" class="btn-secondary !px-3 !py-2 !text-xs">
                                @include('frontend.components.icon', ['name' => 'refresh', 'class' => 'h-3.5 w-3.5'])
                                {{ $otherAreaLabel }}
                            </a>
                        </div>
                    </div>
                </div>

                <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:py-8">
                    <div class="grid gap-6 lg:grid-cols-[17rem_minmax(0,1fr)] lg:gap-8">
                        @if (view()->exists('frontend.'.$portalArea.'.partials.sidebar'))
                            @include('frontend.'.$portalArea.'.partials.sidebar')
                        @endif

                        <div class="min-w-0">
                            @yield('content')
                        </div>
                    </div>
                </div>
            </main>

            @include('frontend.components.footer')
        </div>

        @stack('scripts')
    </body>
</html>
