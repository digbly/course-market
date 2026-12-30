@php
    $messages = $messages ?? trans('frontend');
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $siteLogo = $siteLogo ?? null;
    $footerCompanyNav = $footerCompanyNav ?? [];
    $footerStudentNav = $footerStudentNav ?? [];
    $footerInstructorNav = $footerInstructorNav ?? [];
    $footerPolicyNav = $footerPolicyNav ?? [];

    $footerText = (string) (theme_setting('footer_text') ?: (theme_setting('footer_about') ?: $messages['footer_text_default']));
    $footerNote = (string) (theme_setting('footer_note') ?: $messages['footer_note_default']);
    $newsletterTitle = (string) (theme_setting('newsletter_title') ?: $messages['newsletter_title_default']);
    $newsletterDescription = (string) (theme_setting('newsletter_description') ?: $messages['newsletter_description_default']);

    $email = (string) (theme_setting('email') ?: theme_setting('contact_email') ?: '');
    $phone = (string) (theme_setting('phone') ?: theme_setting('contact_phone') ?: '');
    $address = (string) (theme_setting('address') ?: theme_setting('contact_address') ?: '');
    $phoneTel = preg_replace('/[^0-9+]/', '', $phone);

    $socials = array_values(array_filter([
        ['key' => 'facebook', 'label' => 'Facebook', 'url' => (string) theme_setting('social_facebook')],
        ['key' => 'youtube', 'label' => 'YouTube', 'url' => (string) theme_setting('social_youtube')],
        ['key' => 'instagram', 'label' => 'Instagram', 'url' => (string) theme_setting('social_instagram')],
        ['key' => 'tiktok', 'label' => 'TikTok', 'url' => (string) theme_setting('social_tiktok')],
        ['key' => 'linkedin', 'label' => 'LinkedIn', 'url' => (string) theme_setting('social_linkedin')],
    ], fn (array $social) => $social['url'] !== ''));

    $fallbackCompany = [
        ['label' => $messages['about'], 'url' => home_url('about')],
        ['label' => $messages['contact'], 'url' => home_url('contact')],
        ['label' => $messages['blog'], 'url' => \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog')],
    ];
    $fallbackStudent = [
        ['label' => $messages['courses'], 'url' => \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses')],
        ['label' => $messages['instructors'], 'url' => \App\Support\Lms\PublicRoute::url('instructors.index', [], 'instructors')],
        ['label' => $messages['pricing'], 'url' => \App\Support\Lms\PublicRoute::url('pricing', [], 'pricing')],
        ['label' => $messages['certificates_verify_title'], 'url' => \App\Support\Lms\PublicRoute::url('certificates.verify', [], 'certificates/verify')],
    ];
    $fallbackInstructor = [
        ['label' => $messages['become_instructor'], 'url' => \App\Support\Lms\PublicRoute::url('instructor.apply', [], 'instructor/apply')],
        ['label' => $messages['instructor_dashboard'], 'url' => \App\Support\Lms\PublicRoute::url('instructor.dashboard', [], 'instructor')],
    ];
    $fallbackPolicy = [
        ['label' => $messages['privacy'], 'url' => home_url('privacy')],
        ['label' => $messages['terms'], 'url' => home_url('terms')],
        ['label' => $messages['refund_policy'], 'url' => home_url('refund-policy')],
    ];

    $newsletterUrl = \App\Support\Lms\PublicRoute::optionalUrl('newsletter.subscribe');
    $footerLinkClass = 'inline-flex min-h-6 items-center text-sm text-slate-300 transition-colors hover:text-white';
@endphp

<footer class="mt-16 bg-slate-950 text-slate-300">
    <div class="border-b border-white/10 bg-gradient-to-r from-brand-700 via-brand-600 to-accent-600">
        <div class="mx-auto grid max-w-7xl gap-5 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,28rem)] lg:items-center lg:gap-12">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight text-white sm:text-xl">{{ $newsletterTitle }}</h2>
                <p class="mt-1.5 text-sm leading-6 text-white/80">{{ $newsletterDescription }}</p>
            </div>

            <div class="w-full">
                @if ($newsletterUrl)
                    <form method="POST" action="{{ $newsletterUrl }}" class="flex flex-col gap-2 sm:flex-row" x-data="{ submitted: false }" @submit="submitted = true">
                        @csrf
                        <label for="newsletter-email" class="sr-only">{{ $messages['email_placeholder'] }}</label>
                        <input
                            id="newsletter-email"
                            type="email"
                            name="email"
                            required
                            autocomplete="email"
                            value="{{ old('email') }}"
                            placeholder="{{ $messages['email_placeholder'] }}"
                            class="min-w-0 flex-1 rounded-xl border-0 bg-white px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-white"
                        >
                        <button type="submit" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-slate-950 px-5 py-3 text-sm font-bold text-white transition-colors hover:bg-slate-900">
                            <span>{{ $messages['subscribe'] }}</span>
                            @include('frontend.components.icon', ['name' => 'send', 'class' => 'h-4 w-4'])
                        </button>
                    </form>
                    @if (isset($errors) && $errors->has('email') && ! $errors->has('name') && ! $errors->has('content'))
                        <p class="mt-2 text-sm font-medium text-white">{{ $errors->first('email') }}</p>
                    @endif
                @else
                    <p class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm text-white/80">{{ $messages['newsletter_unavailable'] }}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-2 lg:grid-cols-6">
        <div class="md:col-span-2 lg:col-span-2">
            <a href="{{ home_url() }}" class="inline-flex items-center gap-2.5" aria-label="{{ $siteName }}">
                <span class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-xl bg-white/10">
                    @if ($siteLogo)
                        <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-full w-full object-contain">
                    @else
                        <img src="{{ \App\Support\ThemeMedia::asset('logo.svg') }}" alt="" class="h-8 w-8">
                    @endif
                </span>
                <span class="text-lg font-extrabold tracking-tight text-white">{{ $siteName }}</span>
            </a>
            <p class="mt-4 max-w-sm text-sm leading-6 text-slate-300">{{ $footerText }}</p>

            @if (count($socials) > 0)
                <div class="mt-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-brand-300">{{ $messages['follow_us'] }}</p>
                    <ul class="mt-2.5 flex flex-wrap items-center gap-2">
                        @foreach ($socials as $social)
                            <li>
                                <a href="{{ $social['url'] }}" target="_blank" rel="noreferrer noopener" aria-label="{{ $social['label'] }}" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 text-white transition-colors hover:bg-brand-500">
                                    @include('frontend.components.icon', ['name' => $social['key'], 'class' => 'h-4 w-4'])
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-white">{{ $messages['footer_company'] }}</h3>
            <ul class="mt-3 space-y-2">
                @foreach (count($footerCompanyNav) > 0 ? $footerCompanyNav : $fallbackCompany as $item)
                    <li>@include('frontend.components.nav-link', ['item' => $item, 'class' => $footerLinkClass])</li>
                @endforeach
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-white">{{ $messages['footer_students'] }}</h3>
            <ul class="mt-3 space-y-2">
                @foreach (count($footerStudentNav) > 0 ? $footerStudentNav : $fallbackStudent as $item)
                    <li>@include('frontend.components.nav-link', ['item' => $item, 'class' => $footerLinkClass])</li>
                @endforeach
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-white">{{ $messages['footer_instructors'] }}</h3>
            <ul class="mt-3 space-y-2">
                @foreach (count($footerInstructorNav) > 0 ? $footerInstructorNav : $fallbackInstructor as $item)
                    <li>@include('frontend.components.nav-link', ['item' => $item, 'class' => $footerLinkClass])</li>
                @endforeach
            </ul>

            <h3 class="mt-6 text-sm font-bold uppercase tracking-wider text-white">{{ $messages['footer_policies'] }}</h3>
            <ul class="mt-3 space-y-2">
                @foreach (count($footerPolicyNav) > 0 ? $footerPolicyNav : $fallbackPolicy as $item)
                    <li>@include('frontend.components.nav-link', ['item' => $item, 'class' => $footerLinkClass])</li>
                @endforeach
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-white">{{ $messages['footer_contact'] }}</h3>
            <ul class="mt-3 space-y-3 text-sm text-slate-300">
                @if ($email !== '')
                    <li class="flex items-start gap-2">
                        @include('frontend.components.icon', ['name' => 'mail', 'class' => 'mt-0.5 h-4 w-4 shrink-0 text-brand-300'])
                        <span><span class="block text-xs uppercase tracking-wide text-slate-300">{{ $messages['email_label'] }}</span>
                            <a href="mailto:{{ $email }}" class="inline-flex min-h-6 items-center hover:text-white">{{ $email }}</a>
                        </span>
                    </li>
                @endif
                @if ($phone !== '')
                    <li class="flex items-start gap-2">
                        @include('frontend.components.icon', ['name' => 'phone', 'class' => 'mt-0.5 h-4 w-4 shrink-0 text-brand-300'])
                        <span><span class="block text-xs uppercase tracking-wide text-slate-300">{{ $messages['phone_label'] }}</span>
                            <a href="tel:{{ $phoneTel }}" class="inline-flex min-h-6 items-center hover:text-white">{{ $phone }}</a>
                        </span>
                    </li>
                @endif
                @if ($address !== '')
                    <li class="flex items-start gap-2">
                        @include('frontend.components.icon', ['name' => 'map-pin', 'class' => 'mt-0.5 h-4 w-4 shrink-0 text-brand-300'])
                        <span><span class="block text-xs uppercase tracking-wide text-slate-300">{{ $messages['address_label'] }}</span>
                            {{ $address }}
                        </span>
                    </li>
                @endif
            </ul>
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs text-slate-300 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p>&copy; {{ date('Y') }} {{ $siteName }}. {{ $footerNote }}</p>
            <p class="inline-flex items-center gap-1.5">
                @include('frontend.components.icon', ['name' => 'shield', 'class' => 'h-3.5 w-3.5 text-brand-300'])
                {{ $messages['secure_checkout'] }}
            </p>
        </div>
    </div>
</footer>
