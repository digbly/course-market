@extends('frontend.layout')

@section('title', $metaTitle ?? __('frontend.certificates_verify_title'))
@section('meta_description', $metaDescription ?? __('frontend.certificates_verify_subtitle'))
@section('robots', $robots ?? 'noindex, nofollow')

@section('content')
    @php
        $found = $found ?? false;
        $valid = $valid ?? false;
        $code = $code ?? '';
        $certificate = $certificate ?? null;
        $verifyUrl = \App\Support\Lms\PublicRoute::url('certificates.verify', [], 'certificates/verify');
    @endphp

    <div class="mx-auto w-full max-w-3xl px-4 py-10 sm:px-6 lg:py-14">
        <header class="text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-600 to-accent-500 text-white shadow-lg shadow-brand-600/25">
                @include('frontend.components.icon', ['name' => 'badge-check', 'class' => 'h-7 w-7'])
            </span>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $heading ?? __('frontend.certificates_verify_title') }}</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-500 sm:text-base">{{ __('frontend.certificates_verify_subtitle') }}</p>
        </header>

        <form method="get" action="{{ $verifyUrl }}" class="card-surface mt-8 flex flex-col gap-3 p-5 sm:flex-row sm:items-end sm:p-6" role="search">
            <div class="min-w-0 flex-1">
                <label for="certificate-code" class="field-label">{{ __('frontend.certificate_code_label') }}</label>
                <input
                    id="certificate-code"
                    type="text"
                    name="code"
                    value="{{ $code }}"
                    required
                    placeholder="{{ __('frontend.certificate_code_placeholder') }}"
                    class="input-field"
                >
            </div>
            <button type="submit" class="btn-primary shrink-0">
                @include('frontend.components.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                {{ __('frontend.certificate_verify_button') }}
            </button>
        </form>

        @if ($code !== '')
            <div class="mt-8">
                @if ($found && $valid)
                    <section class="card-surface overflow-hidden" aria-live="polite">
                        <div class="flex flex-col items-center gap-3 border-b border-emerald-100 bg-emerald-50/70 px-6 py-8 text-center">
                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-500 text-white shadow-lg shadow-emerald-500/25">
                                @include('frontend.components.icon', ['name' => 'check', 'class' => 'h-7 w-7'])
                            </span>
                            <h2 class="text-xl font-extrabold tracking-tight text-emerald-900">{{ __('frontend.certificate_valid') }}</h2>
                            <p class="text-sm text-emerald-800">{{ __('frontend.certificate_valid_description') }}</p>
                        </div>

                        <dl class="grid gap-x-6 gap-y-5 p-6 sm:grid-cols-2 sm:p-8">
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_number') }}</dt>
                                <dd class="mt-1 break-all text-sm font-bold text-slate-900">{{ $certificate->certificate_number }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_holder') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $certificate->user?->name ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_course') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">
                                    @if ($certificate->course)
                                        @if ($certificate->course->isPublic())
                                            <a href="{{ \App\Support\Lms\PublicRoute::url('courses.show', ['slug' => $certificate->course->displaySlug()], 'courses/'.$certificate->course->displaySlug()) }}" class="text-brand-700 hover:text-brand-800">{{ $certificate->course->displayName() }}</a>
                                        @else
                                            {{ $certificate->course->displayName() }}
                                        @endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_instructor') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $certificate->course?->instructor?->name ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_issued_at') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $certificate->issued_at?->format('M j, Y') ?? '—' }}</dd>
                            </div>
                        </dl>
                    </section>
                @elseif ($found && ! $valid)
                    <section class="card-surface overflow-hidden" aria-live="polite">
                        <div class="flex flex-col items-center gap-3 border-b border-rose-100 bg-rose-50/70 px-6 py-8 text-center">
                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-500 text-white shadow-lg shadow-rose-500/25">
                                @include('frontend.components.icon', ['name' => 'alert', 'class' => 'h-7 w-7'])
                            </span>
                            <h2 class="text-xl font-extrabold tracking-tight text-rose-900">{{ __('frontend.certificate_revoked') }}</h2>
                            <p class="text-sm text-rose-800">{{ __('frontend.certificate_revoked_description') }}</p>
                        </div>

                        <dl class="grid gap-x-6 gap-y-5 p-6 sm:grid-cols-2 sm:p-8">
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_number') }}</dt>
                                <dd class="mt-1 break-all text-sm font-bold text-slate-900">{{ $certificate->certificate_number }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_holder') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $certificate->user?->name ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_course') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $certificate->course?->displayName() ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_instructor') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $certificate->course?->instructor?->name ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_issued_at') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $certificate->issued_at?->format('M j, Y') ?? '—' }}</dd>
                            </div>
                            @if ($certificate->revoked_at)
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_revoked_at') }}</dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $certificate->revoked_at->format('M j, Y') }}</dd>
                                </div>
                            @endif
                            @if ($certificate->revoked_reason)
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('frontend.certificate_revoked_reason') }}</dt>
                                    <dd class="mt-1 text-sm text-slate-700">{{ $certificate->revoked_reason }}</dd>
                                </div>
                            @endif
                        </dl>
                    </section>
                @else
                    <section class="card-surface flex flex-col items-center px-6 py-10 text-center" aria-live="polite">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                            @include('frontend.components.icon', ['name' => 'help', 'class' => 'h-7 w-7'])
                        </span>
                        <h2 class="mt-4 text-lg font-bold text-slate-900">{{ __('frontend.certificate_not_found') }}</h2>
                        <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.certificate_not_found_description') }}</p>
                    </section>
                @endif

                @if ($found)
                    <div class="mt-5 text-center">
                        <a href="{{ $verifyUrl }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700">
                            @include('frontend.components.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4'])
                            {{ __('frontend.certificate_verify_another') }}
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
