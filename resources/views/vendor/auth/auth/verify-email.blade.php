@extends('auth::layouts.auth')

@php $title = __('frontend.auth_verify_title'); @endphp

@section('subtitle')
    <p class="mt-1.5 text-sm text-slate-500">{{ __('frontend.auth_verify_description', ['email' => $email ?? '']) }}</p>
@endsection

@section('content')
    <div class="space-y-6 text-center">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
            @include('frontend.components.icon', ['name' => 'mail', 'class' => 'h-8 w-8'])
        </span>

        <div class="space-y-3">
            <a href="{{ admin_url() }}" class="btn-primary w-full">
                {{ __('frontend.auth_verify_continue') }}
                @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
            </a>

            <form method="POST" action="{{ \App\Support\LocaleUrl::auth('verification.send') }}">
                @csrf
                <button type="submit" class="btn-secondary w-full">
                    @include('frontend.components.icon', ['name' => 'refresh', 'class' => 'h-4 w-4'])
                    {{ __('frontend.auth_verify_resend') }}
                </button>
            </form>
        </div>
    </div>
@endsection
