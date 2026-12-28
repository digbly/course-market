@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_catalog.instructor.apply.title'))

@section('content')
    @php
        $payment = is_array($paymentDetails ?? null) ? $paymentDetails : [];
        $social = is_array($socialLinks ?? null) ? $socialLinks : [];
        $pending = $profile !== null && in_array($profile->status, ['submitted', 'under_review'], true);
        $showForm = ! $pending;
    @endphp

    <div class="mx-auto max-w-3xl space-y-6 pb-10">
        @include('frontend.instructor.partials.flash')

        <header class="space-y-2">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ __('lms_catalog.instructor.apply.title') }}</h1>
            <p class="text-sm text-slate-600">{{ __('lms_catalog.instructor.apply.subtitle') }}</p>
        </header>

        @if ($profile && ! $showForm)
            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-900">{{ __('lms_catalog.instructor.apply.status_title') }}</h2>
                    @include('frontend.instructor.partials.status-badge', ['status' => $profile->status, 'domain' => 'instructor'])
                </div>
                <p class="mt-3 text-sm font-semibold text-slate-900">{{ $profile->displayName() }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ __('lms_catalog.instructor.apply.status.'.$profile->status) }}</p>
                @if ($profile->submitted_at)
                    <p class="mt-2 text-xs text-slate-500">
                        {{ __('lms_catalog.instructor.apply.submitted_at') }}: {{ $profile->submitted_at->format('Y-m-d H:i') }}
                    </p>
                @endif
                @if ($profile->review_notes)
                    <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-amber-700">{{ __('lms_catalog.instructor.apply.review_notes') }}</p>
                        <p class="whitespace-pre-line">{{ $profile->review_notes }}</p>
                    </div>
                @endif
            </section>
        @endif

        @if ($showForm)
            @if ($profile)
                <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold text-slate-900">{{ __('lms_catalog.instructor.apply.status_title') }}</h2>
                        @include('frontend.instructor.partials.status-badge', ['status' => $profile->status, 'domain' => 'instructor'])
                    </div>
                    <p class="mt-3 text-sm text-slate-600">{{ __('lms_catalog.instructor.apply.status.'.$profile->status) }}</p>
                    @if ($profile->review_notes)
                        <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-amber-700">{{ __('lms_catalog.instructor.apply.review_notes') }}</p>
                            <p class="whitespace-pre-line">{{ $profile->review_notes }}</p>
                        </div>
                    @endif
                </section>
            @endif

            <form method="POST" action="{{ lms_route('instructor.apply.store') }}" class="space-y-6">
                @csrf

                <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.apply.profile_section') }}</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="apply-display-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.display_name') }}</label>
                            <input id="apply-display-name" name="display_name" type="text" required maxlength="255" value="{{ old('display_name', $profile?->display_name ?? auth()->user()?->name ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                        </div>
                        <div>
                            <label for="apply-slug" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.slug') }}</label>
                            <input id="apply-slug" name="slug" type="text" maxlength="170" value="{{ old('slug', $profile?->slug ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                            <p class="mt-1 text-xs text-slate-500">{{ __('lms_catalog.instructor.apply.fields.slug_hint') }}</p>
                        </div>
                        <div>
                            <label for="apply-headline" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.headline') }}</label>
                            <input id="apply-headline" name="headline" type="text" maxlength="255" value="{{ old('headline', $profile?->headline ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                            <p class="mt-1 text-xs text-slate-500">{{ __('lms_catalog.instructor.apply.fields.headline_hint') }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="apply-bio" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.bio') }}</label>
                            <textarea id="apply-bio" name="bio" rows="4" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('bio', $profile?->bio ?? '') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="apply-expertise" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.expertise') }}</label>
                            <textarea id="apply-expertise" name="expertise" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('expertise', $profile?->expertise ?? '') }}</textarea>
                            <p class="mt-1 text-xs text-slate-500">{{ __('lms_catalog.instructor.apply.fields.expertise_hint') }}</p>
                        </div>
                    </div>

                    <h3 class="mb-3 mt-6 text-sm font-semibold text-slate-900">{{ __('lms_catalog.instructor.profile.social_section') }}</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach (['website', 'linkedin', 'youtube', 'twitter', 'facebook'] as $network)
                            <div>
                                <label for="apply-social-{{ $network }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.'.$network) }}</label>
                                <input id="apply-social-{{ $network }}" name="social_links[{{ $network }}]" type="url" value="{{ old('social_links.'.$network, $social[$network] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.apply.payout_section') }}</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="apply-bank-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.bank_name') }}</label>
                            <input id="apply-bank-name" name="payment[bank_name]" type="text" required maxlength="255" value="{{ old('payment.bank_name', $payment['bank_name'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                        </div>
                        <div>
                            <label for="apply-account-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.account_name') }}</label>
                            <input id="apply-account-name" name="payment[account_name]" type="text" required maxlength="255" value="{{ old('payment.account_name', $payment['account_name'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                        </div>
                        <div>
                            <label for="apply-account-number" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.account_number') }}</label>
                            <input id="apply-account-number" name="payment[account_number]" type="text" required maxlength="255" value="{{ old('payment.account_number', $payment['account_number'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                        </div>
                        <div>
                            <label for="apply-payment-notes" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.payment_notes') }}</label>
                            <textarea id="apply-payment-notes" name="payment[notes]" rows="2" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('payment.notes', $payment['notes'] ?? '') }}</textarea>
                        </div>
                    </div>
                </section>

                <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.apply.organization_section') }}</h2>
                    <input type="hidden" name="is_organization" value="0" />
                    <label for="apply-is-org" class="flex cursor-pointer items-center gap-3 text-sm text-slate-700">
                        <input id="apply-is-org" type="checkbox" name="is_organization" value="1" @checked(old('is_organization', $profile?->is_organization ?? false)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30" />
                        <span>{{ __('lms_catalog.instructor.apply.fields.is_organization') }}</span>
                    </label>
                    <div class="mt-4">
                        <label for="apply-org-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.apply.fields.organization_name') }}</label>
                        <input id="apply-org-name" name="organization_name" type="text" maxlength="255" value="{{ old('organization_name', $profile?->organization_name ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                </section>

                <section class="rounded-3xl border border-indigo-100 bg-indigo-50/60 p-6">
                    <h2 class="mb-3 text-base font-semibold text-indigo-900">{{ __('lms_catalog.instructor.apply.verification_section') }}</h2>
                    <p class="text-sm text-indigo-800">{{ __('lms_catalog.instructor.apply.verification_info') }}</p>
                    <h3 class="mb-2 mt-5 text-sm font-semibold text-indigo-900">{{ __('lms_catalog.instructor.apply.terms_section') }}</h3>
                    <p class="text-sm text-indigo-800">{{ __('lms_catalog.instructor.apply.terms_text') }}</p>
                    <label for="apply-terms" class="mt-4 flex cursor-pointer items-start gap-3 text-sm text-indigo-900">
                        <input id="apply-terms" type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms')) class="mt-0.5 h-4 w-4 rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500/30" />
                        <span>{{ __('lms_catalog.instructor.apply.fields.accept_terms') }}</span>
                    </label>
                </section>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                        {{ $profile ? __('lms_catalog.instructor.apply.resubmit') : __('lms_catalog.instructor.apply.submit') }}
                    </button>
                </div>
            </form>
        @endif
    </div>
@endsection
