@php
    $messages = $messages ?? trans('frontend');
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $siteLogo = $siteLogo ?? null;
    $secondaryNav = $secondaryNav ?? [];
    $navMenu = $navMenu ?? [];
    $cart = $cart ?? ['count' => 0];
    $cartCount = (int) ($cart['count'] ?? 0);
    $authUser = $authUser ?? auth('web')->user();
    $authInstructorProfile = $authInstructorProfile ?? null;

    $announcement = (string) (theme_setting('announcement') ?: $messages['announcement_default']);
    $topLinkClass = 'inline-flex min-h-6 items-center text-white/85 transition-colors hover:text-white';
    $loginUrl = \App\Support\LocaleUrl::auth('login');
    $registerUrl = \App\Support\LocaleUrl::auth('register');
    $logoutUrl = \App\Support\LocaleUrl::auth('logout');
    $studentUrl = \App\Support\Lms\PublicRoute::url('student.dashboard', [], 'student');
    $instructorUrl = \App\Support\Lms\PublicRoute::url('instructor.dashboard', [], 'instructor');
    $cartUrl = \App\Support\Lms\PublicRoute::url('cart.index', [], 'cart');
    $logoUrl = $siteLogo ?: \App\Support\ThemeMedia::asset('logo.svg');
@endphp

{{-- The wrapper owns the drawer state so the fixed drawer can live outside the
     backdrop-blur header (which otherwise becomes its containing block). --}}
<div x-data="{ mobileOpen: false }" @keydown.escape.window="mobileOpen = false">
    <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/90 backdrop-blur">
        <div class="bg-gradient-to-r from-brand-700 via-brand-600 to-accent-600 text-white">
            <div class="mx-auto flex min-h-9 max-w-7xl items-center justify-between gap-4 px-4 py-1.5 text-[11px] sm:px-6 sm:text-xs">
                <p class="min-w-0 flex-1 truncate font-medium text-white/90">{{ $announcement }}</p>
                @if (count($secondaryNav) > 0)
                    <nav class="hidden shrink-0 items-center gap-4 md:flex" aria-label="{{ $messages['nav_secondary'] ?? '' }}">
                        @foreach ($secondaryNav as $item)
                            @include('frontend.components.nav-link', ['item' => $item, 'class' => $topLinkClass])
                        @endforeach
                    </nav>
                @endif
            </div>
        </div>

        <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 sm:px-6 lg:gap-5">
            <a href="{{ home_url() }}" class="flex shrink-0 items-center gap-2.5" aria-label="{{ $siteName }}">
                <span class="brand-mark flex h-10 w-10 items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-brand-600 to-accent-500 shadow-md shadow-brand-600/25">
                    @if ($siteLogo)
                        <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-full w-full object-contain">
                    @else
                        <img src="{{ $logoUrl }}" alt="" class="h-8 w-8">
                    @endif
                </span>
                <span class="text-base font-extrabold tracking-tight text-slate-900 sm:text-lg">{{ $siteName }}</span>
            </a>

            <form action="{{ home_url('courses') }}" method="get" role="search" class="hidden min-w-0 flex-1 md:block">
                <div class="relative mx-auto max-w-xl">
                    <label for="header-search" class="sr-only">{{ $messages['search_courses'] }}</label>
                    <input
                        id="header-search"
                        type="search"
                        name="q"
                        value="{{ request()->routeIs('frontend.courses.*') || request()->routeIs('frontend.locale.courses.*') ? request()->query('q', '') : '' }}"
                        placeholder="{{ $messages['search_courses_placeholder'] }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-4 pr-11 text-sm text-slate-700 transition-colors placeholder:text-slate-400 focus:border-brand-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                    >
                    <button type="submit" class="absolute right-1 top-1/2 inline-flex h-8 w-9 -translate-y-1/2 items-center justify-center rounded-lg bg-brand-600 text-white transition-colors hover:bg-brand-700" aria-label="{{ $messages['search'] }}">
                        @include('frontend.components.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                    </button>
                </div>
            </form>

            @include('frontend.components.nav-menu', ['items' => $navMenu, 'variant' => 'desktop'])

            <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
                <div class="hidden sm:block">
                    @include('frontend.components.language-switcher', ['variant' => 'inline'])
                </div>

                <a href="{{ $cartUrl }}" class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition-colors hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700" aria-label="{{ $messages['cart'] }} ({{ trans_choice('frontend.cart_count', $cartCount) }})">
                    @include('frontend.components.icon', ['name' => 'shopping-cart', 'class' => 'h-5 w-5'])
                    @if ($cartCount > 0)
                        <span class="absolute -right-1.5 -top-1.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-accent-600 px-1 text-[10px] font-extrabold text-white shadow-sm">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                    @endif
                </a>

                @if ($authUser)
                    <div class="relative hidden sm:block" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700" @click="open = !open" :aria-expanded="open" aria-haspopup="true">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-accent-500 text-[11px] font-bold text-white">{{ mb_strtoupper(mb_substr((string) $authUser->name, 0, 1)) }}</span>
                            <span class="hidden max-w-28 truncate lg:inline">{{ $authUser->name }}</span>
                            @include('frontend.components.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4'])
                        </button>
                        <div x-show="open" x-cloak class="absolute right-0 top-full z-50 mt-2 w-56 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10">
                            <a href="{{ $studentUrl }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700">
                                @include('frontend.components.icon', ['name' => 'graduation-cap', 'class' => 'h-4 w-4'])
                                {{ $messages['my_learning'] }}
                            </a>
                            @if ($authInstructorProfile)
                                <a href="{{ $instructorUrl }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700">
                                    @include('frontend.components.icon', ['name' => 'monitor', 'class' => 'h-4 w-4'])
                                    {{ $messages['instructor_dashboard'] }}
                                </a>
                            @endif
                            <form method="POST" action="{{ $logoutUrl }}" class="mt-1 border-t border-slate-100 pt-1">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm font-medium text-slate-700 hover:bg-rose-50 hover:text-rose-700">
                                    @include('frontend.components.icon', ['name' => 'logout', 'class' => 'h-4 w-4'])
                                    {{ $messages['logout'] }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ $loginUrl }}" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-100 hover:text-brand-700 sm:inline-flex">{{ $messages['login'] }}</a>
                    <a href="{{ $registerUrl }}" class="hidden rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-brand-600/20 transition-colors hover:bg-brand-700 md:inline-flex">{{ $messages['register'] }}</a>
                @endif

                <button
                    type="button"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 transition-colors hover:bg-slate-50 lg:hidden"
                    @click="mobileOpen = true"
                    :aria-expanded="mobileOpen"
                    aria-controls="mobile-menu"
                    aria-label="{{ $messages['toggle_menu'] }}"
                >
                    @include('frontend.components.icon', ['name' => 'menu', 'class' => 'h-5 w-5'])
                </button>
            </div>
        </div>

        <div class="border-t border-slate-100 px-4 pb-3 pt-0 md:hidden">
            <form action="{{ home_url('courses') }}" method="get" role="search" class="pt-2.5">
                <div class="relative">
                    <label for="mobile-search" class="sr-only">{{ $messages['search_courses'] }}</label>
                    <input
                        id="mobile-search"
                        type="search"
                        name="q"
                        value="{{ request()->query('q', '') }}"
                        placeholder="{{ $messages['search_courses_placeholder'] }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-4 pr-11 text-sm text-slate-700 placeholder:text-slate-400 focus:border-brand-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                    >
                    <button type="submit" class="absolute right-1 top-1/2 inline-flex h-8 w-9 -translate-y-1/2 items-center justify-center rounded-lg bg-brand-600 text-white" aria-label="{{ $messages['search'] }}">
                        @include('frontend.components.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                    </button>
                </div>
            </form>
        </div>
    </header>

    {{-- Mobile navigation drawer (sibling of header so it covers the viewport) --}}
    <div id="mobile-menu" x-show="mobileOpen" x-cloak class="fixed inset-0 z-[60] lg:hidden" role="dialog" aria-modal="true" aria-label="{{ $messages['mobile_nav_label'] }}">
        <div class="absolute inset-0 bg-slate-900/50" @click="mobileOpen = false" aria-hidden="true"></div>
        <div class="absolute inset-y-0 right-0 flex h-full w-80 max-w-[85vw] flex-col bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 bg-gradient-to-r from-brand-700 to-accent-600 px-4 py-3 text-white">
                <span class="text-sm font-bold uppercase tracking-wide">{{ $messages['menu'] }}</span>
                <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-white/90 hover:bg-white/10" @click="mobileOpen = false" aria-label="{{ $messages['close'] }}">
                    @include('frontend.components.icon', ['name' => 'x', 'class' => 'h-5 w-5'])
                </button>
            </div>

            <nav class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-3 py-3" aria-label="{{ $messages['mobile_nav_label'] }}">
                <div class="flex flex-col gap-1">
                    <a href="{{ home_url() }}" class="flex items-center gap-2 rounded-xl px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-700">
                        @include('frontend.components.icon', ['name' => 'home', 'class' => 'h-4 w-4'])
                        {{ $messages['home'] }}
                    </a>

                    @foreach ($navMenu as $item)
                        @if (! empty($item['children']))
                            <div x-data="{ expanded: false }">
                                <div class="flex items-center gap-1">
                                    <div class="min-w-0 flex-1">
                                        @include('frontend.components.nav-link', ['item' => $item, 'class' => 'flex items-center justify-between gap-2 rounded-xl px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-700'])
                                    </div>
                                    <button type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-brand-50 hover:text-brand-700" @click="expanded = !expanded" :aria-expanded="expanded" aria-label="{{ $messages['toggle_submenu'] }}: {{ $item['label'] ?? '' }}">
                                        @include('frontend.components.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4'])
                                    </button>
                                </div>
                                <div x-show="expanded" x-cloak class="ml-2 mt-1 space-y-0.5 border-l border-slate-200 pl-2">
                                    @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => 'block rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-brand-50 hover:text-brand-700'])
                                </div>
                            </div>
                        @else
                            @include('frontend.components.nav-link', ['item' => $item, 'class' => 'flex items-center justify-between gap-2 rounded-xl px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-700'])
                        @endif
                    @endforeach

                    @if (count($navMenu) === 0)
                        @foreach ([
                            ['label' => $messages['courses'], 'url' => \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses')],
                            ['label' => $messages['instructors'], 'url' => \App\Support\Lms\PublicRoute::url('instructors.index', [], 'instructors')],
                            ['label' => $messages['pricing'], 'url' => \App\Support\Lms\PublicRoute::url('pricing', [], 'pricing')],
                            ['label' => $messages['blog'], 'url' => \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog')],
                        ] as $fallbackItem)
                            @include('frontend.components.nav-link', ['item' => $fallbackItem, 'class' => 'flex items-center justify-between gap-2 rounded-xl px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-700'])
                        @endforeach
                    @endif

                    <div class="my-2 border-t border-slate-100"></div>

                    @if ($authUser)
                        <a href="{{ $studentUrl }}" class="flex items-center gap-2 rounded-xl px-3 py-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                            @include('frontend.components.icon', ['name' => 'graduation-cap', 'class' => 'h-4 w-4'])
                            {{ $messages['my_learning'] }}
                        </a>
                        @if ($authInstructorProfile)
                            <a href="{{ $instructorUrl }}" class="flex items-center gap-2 rounded-xl px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-brand-50">
                                @include('frontend.components.icon', ['name' => 'monitor', 'class' => 'h-4 w-4'])
                                {{ $messages['instructor_dashboard'] }}
                            </a>
                        @endif
                        <form method="POST" action="{{ $logoutUrl }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-3 text-left text-sm font-semibold text-rose-600 hover:bg-rose-50">
                                @include('frontend.components.icon', ['name' => 'logout', 'class' => 'h-4 w-4'])
                                {{ $messages['logout'] }}
                            </button>
                        </form>
                    @else
                        <a href="{{ $loginUrl }}" class="flex items-center justify-center rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700">{{ $messages['login'] }}</a>
                        <a href="{{ $registerUrl }}" class="flex items-center justify-center rounded-xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white">{{ $messages['register'] }}</a>
                    @endif
                </div>

                @include('frontend.components.language-switcher', ['variant' => 'drawer'])
            </nav>
        </div>
    </div>
</div>
