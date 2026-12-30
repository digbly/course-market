@extends('auth::layouts.auth')

@php $title = __('frontend.auth_login_title'); @endphp

@section('subtitle')
    <p class="mt-1.5 text-sm text-slate-500">{{ __('frontend.auth_login_subtitle') }}</p>
@endsection

@section('content')
    @if ($errors->any() && ! $errors->has('email'))
        <div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ \App\Support\LocaleUrl::auth('login.attempt') }}" class="space-y-4" x-data="{ showPassword: false }" novalidate>
        @csrf
        <input type="hidden" name="redirect" value="{{ old('redirect', $redirect ?? '') }}">

        <div>
            <label for="login-email" class="field-label">{{ __('frontend.auth_email_label') }}</label>
            <input
                id="login-email"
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
            <div class="mb-1.5 flex items-center justify-between gap-2">
                <label for="login-password" class="!mb-0 field-label">{{ __('frontend.auth_password_label') }}</label>
                <a href="{{ \App\Support\LocaleUrl::auth('password.request') }}" class="inline-flex min-h-6 items-center text-xs font-semibold text-brand-600 hover:text-brand-700">{{ __('frontend.auth_forgot_password') }}</a>
            </div>
            <div class="relative">
                <input
                    id="login-password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    placeholder="{{ __('frontend.auth_password_placeholder') }}"
                    required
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
            @error('password')
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <input type="hidden" name="remember" value="0">
            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="h-6 w-6 rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(old('remember', true))>
                <span>{{ __('frontend.auth_remember_me') }}</span>
            </label>
        </div>

        @do_action('auth.login.form')

        <button type="submit" class="btn-primary w-full !py-3">
            {{ __('frontend.auth_login_submit') }}
            @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
        </button>
    </form>

    @if (! empty($providers))
        <div class="mt-6">
            <p class="mb-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('frontend.auth_or_continue') }}</p>
            <div class="grid grid-cols-2 gap-3">
                @foreach ($providers as $provider)
                    @php
                        $providerParams = ['driver' => $provider['value']];
                        if (! empty($redirect)) {
                            $providerParams['redirect'] = $redirect;
                        }
                    @endphp
                    <a href="{{ \App\Support\LocaleUrl::auth('social.redirect', $providerParams) }}" class="btn-secondary w-full !py-2 !text-xs">
                        {{ $provider['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <p class="mt-6 text-center text-sm text-slate-500">
        {{ __('frontend.auth_no_account') }}
        <a href="{{ \App\Support\LocaleUrl::auth('register') }}" class="inline-block py-1 font-semibold text-brand-600 hover:text-brand-700">{{ __('frontend.auth_create_account') }}</a>
    </p>
@endsection
