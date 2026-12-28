@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_catalog.instructor.profile.title'))

@section('content')
    @php
        $payment = is_array($paymentDetails ?? null) ? $paymentDetails : [];
        $social = is_array($socialLinks ?? null) ? $socialLinks : [];
        $avatarUrl = $profile->avatarUrl();
        $coverUrl = $profile->coverUrl();
    @endphp

    <div class="mx-auto max-w-3xl space-y-6 pb-10">
        @include('frontend.instructor.partials.flash')

        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ __('lms_catalog.instructor.profile.title') }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __('lms_catalog.instructor.profile.subtitle') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.status') }}</span>
                @include('frontend.instructor.partials.status-badge', ['status' => $profile->status, 'domain' => 'instructor'])
            </div>
        </header>

        <form method="POST" action="{{ lms_route('instructor.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.profile.public_section') }}</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="profile-display-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.display_name') }}</label>
                        <input id="profile-display-name" name="display_name" type="text" required maxlength="255" value="{{ old('display_name', $profile->display_name) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="profile-slug" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.slug') }}</label>
                        <input id="profile-slug" name="slug" type="text" maxlength="170" value="{{ old('slug', $profile->slug) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="profile-headline" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.headline') }}</label>
                        <input id="profile-headline" name="headline" type="text" maxlength="255" value="{{ old('headline', $profile->headline) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="profile-bio" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.bio') }}</label>
                        <textarea id="profile-bio" name="bio" rows="4" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('bio', $profile->bio) }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="profile-expertise" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.expertise') }}</label>
                        <textarea id="profile-expertise" name="expertise" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('expertise', $profile->expertise) }}</textarea>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.profile.social_section') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['website', 'linkedin', 'youtube', 'twitter', 'facebook'] as $network)
                        <div>
                            <label for="profile-social-{{ $network }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.'.$network) }}</label>
                            <input id="profile-social-{{ $network }}" name="social_links[{{ $network }}]" type="url" value="{{ old('social_links.'.$network, $social[$network] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-2 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.profile.payout_section') }}</h2>
                <p class="mb-4 text-xs text-slate-500">{{ __('lms_catalog.instructor.profile.payment_saved') }}</p>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="profile-bank-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.bank_name') }}</label>
                        <input id="profile-bank-name" name="payment[bank_name]" type="text" maxlength="255" value="{{ old('payment.bank_name', $payment['bank_name'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="profile-account-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.account_name') }}</label>
                        <input id="profile-account-name" name="payment[account_name]" type="text" maxlength="255" value="{{ old('payment.account_name', $payment['account_name'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="profile-account-number" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.account_number') }}</label>
                        <input id="profile-account-number" name="payment[account_number]" type="text" maxlength="255" value="{{ old('payment.account_number', $payment['account_number'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="profile-payment-notes" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.payment_notes') }}</label>
                        <textarea id="profile-payment-notes" name="payment[notes]" rows="2" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('payment.notes', $payment['notes'] ?? '') }}</textarea>
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.profile.organization_section') }}</h2>
                <input type="hidden" name="is_organization" value="0" />
                <label for="profile-is-org" class="flex cursor-pointer items-center gap-3 text-sm text-slate-700">
                    <input id="profile-is-org" type="checkbox" name="is_organization" value="1" @checked(old('is_organization', $profile->is_organization)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30" />
                    <span>{{ __('lms_catalog.instructor.profile.fields.is_organization') }}</span>
                </label>
                <div class="mt-4">
                    <label for="profile-org-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.organization_name') }}</label>
                    <input id="profile-org-name" name="organization_name" type="text" maxlength="255" value="{{ old('organization_name', $profile->organization_name) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.profile.media_section') }}</h2>
                <p class="mb-4 text-xs text-slate-500">{{ __('lms_catalog.instructor.profile.fields.upload_hint') }}</p>
                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="profile-avatar" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.avatar') }}</label>
                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="{{ __('lms_catalog.instructor.profile.fields.avatar') }}" class="mb-3 h-24 w-24 rounded-2xl border border-slate-200 object-cover" />
                        @endif
                        <input id="profile-avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100" />
                        <input type="hidden" name="avatar_media_id" value="{{ old('avatar_media_id', $profile->avatar_media_id) }}" />
                    </div>
                    <div>
                        <label for="profile-cover" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.profile.fields.cover') }}</label>
                        @if ($coverUrl)
                            <img src="{{ $coverUrl }}" alt="{{ __('lms_catalog.instructor.profile.fields.cover') }}" class="mb-3 h-24 w-full max-w-xs rounded-2xl border border-slate-200 object-cover" />
                        @endif
                        <input id="profile-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100" />
                        <input type="hidden" name="cover_media_id" value="{{ old('cover_media_id', $profile->cover_media_id) }}" />
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                    {{ __('lms_catalog.instructor.profile.save') }}
                </button>
            </div>
        </form>
    </div>
@endsection
