@extends('auth::layouts.auth')

@php $title = __('frontend.auth_register_title'); @endphp

@section('subtitle')
    <p class="mt-1.5 text-sm text-slate-500">{{ __('frontend.auth_register_subtitle') }}</p>
@endsection

@section('content')
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ \App\Support\LocaleUrl::auth('register') }}" class="space-y-4" x-data="{ showPassword: false }" novalidate>
        @csrf

        <div>
            <label for="register-name" class="field-label">{{ __('frontend.auth_name_label') }}</label>
            <input
                id="register-name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                autocomplete="name"
                placeholder="{{ __('frontend.auth_name_placeholder') }}"
                required
                class="input-field @error('name') !border-rose-400 @enderror"
            >
            @error('name')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="register-email" class="field-label">{{ __('frontend.auth_email_label') }}</label>
            <input
                id="register-email"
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

        <div>
            <label for="register-password" class="field-label">{{ __('frontend.auth_password_label') }}</label>
            <div class="relative">
                <input
                    id="register-password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    placeholder="{{ __('frontend.auth_password_placeholder') }}"
                    required
                    minlength="8"
                    class="input-field pr-11 @error('password') !border-rose-400 @enderror"
                    x-bind:type="showPassword ? 'text' : 'password'"
                >
                <button
                    type="button"
                    class="absolute right-3 top-1/2 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? @js(__('frontend.auth_hide_password')) : @js(__('frontend.auth_show_password'))"
                    :aria-pressed="showPassword.toString()"
                >
                    <span x-show="!showPassword">@include('frontend.components.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])</span>
                    <span x-show="showPassword" x-cloak>@include('frontend.components.icon', ['name' => 'eye-off', 'class' => 'h-4 w-4'])</span>
                </button>
            </div>
            <p class="mt-1.5 text-xs text-slate-400">{{ __('frontend.auth_password_hint') }}</p>
            @error('password')
                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="register-password-confirmation" class="field-label">{{ __('frontend.auth_password_confirm_label') }}</label>
            <input
                id="register-password-confirmation"
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                placeholder="{{ __('frontend.auth_password_placeholder') }}"
                required
                minlength="8"
                class="input-field"
                x-bind:type="showPassword ? 'text' : 'password'"
            >
        </div>

        @do_action('auth.register.form')

        <button type="submit" class="btn-primary w-full !py-3">
            {{ __('frontend.auth_register_submit') }}
            @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        {{ __('frontend.auth_has_account') }}
        <a href="{{ \App\Support\LocaleUrl::auth('login') }}" class="inline-block py-1 font-semibold text-brand-600 hover:text-brand-700">{{ __('frontend.auth_sign_in') }}</a>
    </p>
@endsection
