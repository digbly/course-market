@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', __('lms_learning.student.certificates.title'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.student.certificates.title') }}</h1>
    </div>

    @forelse ($certificates as $certificate)
        <div class="mb-3 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-semibold text-slate-900">{{ $certificate->course?->displayName() ?? '—' }}</h2>
                    @if ($certificate->isRevoked())
                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">{{ __('lms_learning.student.certificates.revoked') }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_learning.student.certificates.number', ['number' => $certificate->certificate_number]) }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('lms_learning.student.certificates.issued_at', ['date' => $certificate->issued_at?->format('Y-m-d') ?? '—']) }}</p>
                @if ($certificate->isRevoked() && $certificate->revoked_reason)
                    <p class="mt-1 text-xs text-rose-600">{{ __('lms_learning.student.certificates.revoked_reason', ['reason' => $certificate->revoked_reason]) }}</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if (! $certificate->isRevoked())
                    <a href="{{ lms_route('student.certificates.download', ['certificate' => $certificate->id]) }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                        {{ __('lms_learning.student.certificates.download') }}
                    </a>
                @endif
                @php $verifyUrl = \Modules\Lms\Services\Learning\LearningLinks::route('certificates.verify.show', ['code' => $certificate->certificate_number]); @endphp
                @if ($verifyUrl)
                    <a href="{{ $verifyUrl }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('lms_learning.student.certificates.verify') }}
                    </a>
                @endif
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">
            {{ __('lms_learning.student.certificates.empty') }}
        </div>
    @endforelse
@endsection
