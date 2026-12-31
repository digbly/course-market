@php
    $details = $details ?? [];
    $email = (string) ($details['email'] ?? '');
    $phone = (string) ($details['phone'] ?? '');
    $phoneTel = (string) ($details['phone_tel'] ?? '');
    $address = (string) ($details['address'] ?? '');
@endphp

<section class="card-surface overflow-hidden" aria-labelledby="contact-details-title">
    <div class="border-b border-brand-100 bg-gradient-to-r from-brand-50 via-white to-accent-50 px-6 py-6 sm:px-8">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">{{ __('frontend.contact') }}</p>
        <h2 id="contact-details-title" class="mt-1.5 text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">{{ __('frontend.contact_details_title') }}</h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">{{ __('frontend.contact_details_intro') }}</p>
    </div>

    <div class="grid gap-4 p-6 sm:grid-cols-2 sm:p-8">
        @if ($email !== '')
            <div class="rounded-2xl border border-slate-100 bg-surface/70 p-5">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm shadow-brand-600/20">
                    @include('frontend.components.icon', ['name' => 'mail', 'class' => 'h-5 w-5'])
                </span>
                <h3 class="mt-3 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('frontend.email_label') }}</h3>
                <a href="mailto:{{ $email }}" class="mt-1 inline-flex min-h-6 items-center break-all text-sm font-semibold text-slate-900 hover:text-brand-700">{{ $email }}</a>
                <div class="mt-3">
                    <a href="mailto:{{ $email }}" class="btn-secondary !px-3 !py-2 !text-xs">{{ __('frontend.contact_email_action') }}</a>
                </div>
            </div>
        @endif

        @if ($phone !== '')
            <div class="rounded-2xl border border-slate-100 bg-surface/70 p-5">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm shadow-brand-600/20">
                    @include('frontend.components.icon', ['name' => 'phone', 'class' => 'h-5 w-5'])
                </span>
                <h3 class="mt-3 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('frontend.phone_label') }}</h3>
                <a href="tel:{{ $phoneTel }}" class="mt-1 inline-flex min-h-6 items-center text-sm font-semibold text-slate-900 hover:text-brand-700">{{ $phone }}</a>
                <div class="mt-3">
                    <a href="tel:{{ $phoneTel }}" class="btn-secondary !px-3 !py-2 !text-xs">{{ __('frontend.contact_phone_action') }}</a>
                </div>
            </div>
        @endif

        @if ($address !== '')
            <div class="rounded-2xl border border-slate-100 bg-surface/70 p-5">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm shadow-brand-600/20">
                    @include('frontend.components.icon', ['name' => 'map-pin', 'class' => 'h-5 w-5'])
                </span>
                <h3 class="mt-3 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('frontend.address_label') }}</h3>
                <p class="mt-1 text-sm leading-6 font-semibold text-slate-900">{{ $address }}</p>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-100 bg-surface/70 p-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm shadow-brand-600/20">
                @include('frontend.components.icon', ['name' => 'clock', 'class' => 'h-5 w-5'])
            </span>
            <h3 class="mt-3 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('frontend.contact_hours_label') }}</h3>
            <p class="mt-1 text-sm leading-6 font-semibold text-slate-900">{{ __('frontend.contact_hours_value') }}</p>
            <p class="mt-1.5 text-xs leading-5 text-slate-500">{{ __('frontend.contact_response_note') }}</p>
        </div>
    </div>
</section>
