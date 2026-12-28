@php
    $data = $data ?? [];
    $title = $data['title'] ?? (string) theme_setting('newsletter_title', __('frontend.newsletter_title_default'));
    $description = $data['description'] ?? (string) theme_setting('newsletter_description', __('frontend.newsletter_description_default'));
    $newsletterUrl = \App\Support\Lms\PublicRoute::optionalUrl('newsletter.subscribe');
@endphp

<section class="overflow-hidden rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-10 sm:px-10">
    <div class="mx-auto max-w-2xl text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-600/25">
            @include('frontend.components.icon', ['name' => 'mail', 'class' => 'h-5 w-5'])
        </span>
        <h2 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $title }}</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600 sm:text-base">{{ $description }}</p>

        @if ($newsletterUrl)
            <form method="POST" action="{{ $newsletterUrl }}" class="mx-auto mt-6 flex max-w-lg flex-col gap-2 sm:flex-row">
                @csrf
                <label for="block-newsletter-email" class="sr-only">{{ __('frontend.email_placeholder') }}</label>
                <input
                    id="block-newsletter-email"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
                    placeholder="{{ __('frontend.email_placeholder') }}"
                    class="input-field min-w-0 flex-1"
                >
                <button type="submit" class="btn-primary shrink-0">
                    {{ __('frontend.subscribe') }}
                    @include('frontend.components.icon', ['name' => 'send', 'class' => 'h-4 w-4'])
                </button>
            </form>
        @else
            <p class="mx-auto mt-5 max-w-md rounded-xl border border-brand-100 bg-white/80 px-4 py-3 text-sm text-slate-500">{{ __('frontend.newsletter_unavailable') }}</p>
        @endif
    </div>
</section>
