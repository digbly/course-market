@extends('auth::layouts.auth')

@if (empty($token))
    @php $title = __('frontend.auth_invalid_link_title'); @endphp
@else
    @php $title = __('frontend.auth_reset_title'); @endphp
@endif

@section('subtitle')
    <p class="mt-1.5 text-sm text-slate-500">{{ empty($token) ? __('frontend.auth_invalid_link_description') : __('frontend.auth_reset_subtitle') }}</p>
@endsection

@section('content')
    @if (empty($token))
        <div class="space-y-5 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                @include('frontend.components.icon', ['name' => 'alert', 'class' => 'h-7 w-7'])
            </span>
            <a href="{{ \App\Support\LocaleUrl::auth('password.request') }}" class="btn-primary w-full">{{ __('frontend.auth_forgot_title') }}</a>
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

        <form method="POST" action="{{ \App\Support\LocaleUrl::auth('password.update') }}" class="space-y-4" x-data="{ showPassword: false }" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ old('token', $token) }}">

            <div>
                <label for="reset-email" class="field-label">{{ __('frontend.auth_email_label') }}</label>
                <input
                    id="reset-email"
                    type="email"
                    name="email"
                    value="{{ old('email', $email ?? '') }}"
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
                <label for="reset-password" class="field-label">{{ __('frontend.auth_new_password_label') }}</label>
                <div class="relative">
                    <input
                        id="reset-password"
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
                <label for="reset-password-confirmation" class="field-label">{{ __('frontend.auth_confirm_password_label') }}</label>
                <input
                    id="reset-password-confirmation"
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

            <button type="submit" class="btn-primary w-full !py-3">
                @include('frontend.components.icon', ['name' => 'shield', 'class' => 'h-4 w-4'])
                {{ __('frontend.auth_reset_submit') }}
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="{{ \App\Support\LocaleUrl::auth('login') }}" class="inline-flex min-h-6 items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
                @include('frontend.components.icon', ['name' => 'arrow-left', 'class' => 'h-3.5 w-3.5'])
                {{ __('frontend.auth_cancel_login') }}
            </a>
        </div>
    @endif
@endsection
