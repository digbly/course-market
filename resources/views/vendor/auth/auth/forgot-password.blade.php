@extends('auth::layouts.auth')

@if (session('success'))
    @php $title = __('frontend.auth_forgot_sent_title'); @endphp
@else
    @php $title = __('frontend.auth_forgot_title'); @endphp
@endif

@section('subtitle')
    <p class="mt-1.5 text-sm text-slate-500">{{ __('frontend.auth_forgot_subtitle') }}</p>
@endsection

@section('content')
    @if (session('success'))
        <div class="space-y-6 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                @include('frontend.components.icon', ['name' => 'check-circle', 'class' => 'h-7 w-7'])
            </span>
            <p class="text-sm leading-6 text-slate-600">{{ __('frontend.auth_forgot_sent_description') }}</p>
            <a href="{{ \App\Support\LocaleUrl::auth('password.request') }}" class="btn-secondary w-full">{{ __('frontend.auth_send_another') }}</a>
            <a href="{{ \App\Support\LocaleUrl::auth('login') }}" class="inline-flex min-h-6 items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                @include('frontend.components.icon', ['name' => 'arrow-left', 'class' => 'h-3.5 w-3.5'])
                {{ __('frontend.auth_back_to_login') }}
            </a>
        </div>
    @else
        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ \App\Support\LocaleUrl::auth('password.email') }}" class="space-y-4" novalidate>
            @csrf
            <div>
                <label for="forgot-email" class="field-label">{{ __('frontend.auth_email_label') }}</label>
                <input
                    id="forgot-email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    placeholder="{{ __('frontend.auth_email_placeholder') }}"
                    required
                    class="input-field @error('email') !border-rose-400 @enderror"
                >
                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-primary w-full !py-3">
                @include('frontend.components.icon', ['name' => 'send', 'class' => 'h-4 w-4'])
                {{ __('frontend.auth_forgot_submit') }}
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="{{ \App\Support\LocaleUrl::auth('login') }}" class="inline-flex min-h-6 items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                @include('frontend.components.icon', ['name' => 'arrow-left', 'class' => 'h-3.5 w-3.5'])
                {{ __('frontend.auth_back_to_login') }}
            </a>
        </div>
    @endif
@endsection
