@php
    $brand = app(\App\Support\BrandData::class);
    $siteName = $brand->name();
    $siteLogo = $brand->logoUrl();
    $messages = trans('frontend');
    $title = $title ?? ($messages['auth_page_title'] ?? '');
    $flash = [
        'success' => session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
    ];
    $panelPoints = [
        $messages['auth_panel_point_1'] ?? '',
        $messages['auth_panel_point_2'] ?? '',
        $messages['auth_panel_point_3'] ?? '',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ $title }} · {{ $siteName }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ \App\Support\ThemeMedia::asset('favicon.svg') }}">

        @if (is_file(public_path('hot')) || is_file(public_path('build/manifest.json')))
            @vite(['resources/js/frontend.js'])
        @endif

        @do_action('auth.head')
        @stack('head')
    </head>
    <body class="font-sans antialiased bg-surface text-slate-800">
        <div class="flex min-h-screen">
            <aside class="relative hidden w-[46%] flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-800 via-brand-600 to-accent-600 p-10 text-white lg:flex xl:p-14">
                <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-accent-400/25 blur-3xl" aria-hidden="true"></div>

                <a href="{{ home_url() }}" class="relative inline-flex items-center gap-2.5" aria-label="{{ $siteName }}">
                    <span class="flex h-11 w-11 items-center justify-center overflow-hidden rounded-xl bg-white/15 backdrop-blur">
                        @if ($siteLogo)
                            <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-full w-full object-contain">
                        @else
                            <img src="{{ \App\Support\ThemeMedia::asset('logo.svg') }}" alt="" class="h-9 w-9">
                        @endif
                    </span>
                    <span class="text-lg font-extrabold tracking-tight text-white">{{ $siteName }}</span>
                </a>

                <div class="relative max-w-lg">
                    <span class="chip bg-white/10 text-white ring-1 ring-white/20">
                        @include('frontend.components.icon', ['name' => 'sparkles', 'class' => 'h-3.5 w-3.5'])
                        {{ $messages['auth_secure_login'] ?? '' }}
                    </span>
                    <p class="mt-5 text-3xl font-black leading-tight tracking-tight xl:text-4xl">{{ $messages['auth_panel_heading'] ?? '' }}</p>
                    <p class="mt-4 text-sm leading-7 text-white/80 xl:text-base">{{ $messages['auth_panel_description'] ?? '' }}</p>

                    <ul class="mt-8 space-y-3">
                        @foreach ($panelPoints as $point)
                            @if ($point !== '')
                                <li class="flex items-start gap-3 text-sm text-white/90">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-white">
                                        @include('frontend.components.icon', ['name' => 'check', 'class' => 'h-3 w-3'])
                                    </span>
                                    <span>{{ $point }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>

                <figure class="relative rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                    <blockquote class="text-sm leading-6 text-white/90">&ldquo;{{ $messages['testimonials_items'][0]['quote'] ?? '' }}&rdquo;</blockquote>
                    <figcaption class="mt-3 text-xs font-semibold text-white/70">
                        {{ $messages['testimonials_items'][0]['name'] ?? '' }} — {{ $messages['testimonials_items'][0]['role'] ?? '' }}
                    </figcaption>
                </figure>
            </aside>

            <main class="flex min-w-0 flex-1 flex-col justify-center px-5 py-10 sm:px-10 lg:px-14">
                <div class="mx-auto w-full max-w-md">
                    <div class="mb-8 flex items-center justify-between gap-4 lg:hidden">
                        <a href="{{ home_url() }}" class="inline-flex items-center gap-2.5" aria-label="{{ $siteName }}">
                            <span class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-brand-600 to-accent-500">
                                @if ($siteLogo)
                                    <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-full w-full object-contain">
                                @else
                                    <img src="{{ \App\Support\ThemeMedia::asset('logo.svg') }}" alt="" class="h-8 w-8">
                                @endif
                            </span>
                            <span class="text-base font-extrabold tracking-tight text-slate-900">{{ $siteName }}</span>
                        </a>
                        <a href="{{ home_url() }}" class="inline-flex min-h-6 items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-brand-700">
                            @include('frontend.components.icon', ['name' => 'arrow-left', 'class' => 'h-3.5 w-3.5'])
                            {{ $messages['back_home'] ?? '' }}
                        </a>
                    </div>

                    @if (! empty($flash['success']))
                        <div role="status" class="mb-4 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                            @include('frontend.components.icon', ['name' => 'check-circle', 'class' => 'mt-0.5 h-4 w-4 shrink-0'])
                            <span>{{ $flash['success'] }}</span>
                        </div>
                    @endif

                    @if (! empty($flash['error']))
                        <div role="alert" class="mb-4 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                            @include('frontend.components.icon', ['name' => 'alert', 'class' => 'mt-0.5 h-4 w-4 shrink-0'])
                            <span>{{ $flash['error'] }}</span>
                        </div>
                    @endif

                    <div class="mb-4 flex justify-end">
                        @include('frontend.components.language-switcher', ['variant' => 'inline'])
                    </div>

                    <div class="card-surface p-6 sm:p-8">
                        @if (! empty($title))
                            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $title }}</h1>
                        @endif
                        @yield('subtitle')

                        <div class="mt-6">
                            @yield('content')
                        </div>
                    </div>

                    <p class="mt-6 text-center text-xs leading-5 text-slate-400">{{ $messages['auth_terms_note'] ?? '' }}</p>
                </div>
            </main>
        </div>

        @do_action('auth.footer')
        @stack('scripts')
    </body>
</html>
