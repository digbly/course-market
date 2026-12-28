@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', __('lms_learning.student.live.title'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.student.live.title') }}</h1>
    </div>

    <section class="mb-8">
        <h2 class="mb-3 text-lg font-semibold text-slate-900">{{ __('lms_learning.student.live.upcoming') }}</h2>
        @forelse ($upcoming as $session)
            @php $att = $attendance->get((string) $session->id); @endphp
            <div class="mb-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-semibold text-slate-900">{{ $session->title }}</h3>
                            <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">{{ __('lms_learning.student.live.status_'.$session->status) }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-500">{{ $session->course?->displayName() ?? '' }} · {{ $session->starts_at?->format('Y-m-d H:i') }} — {{ $session->ends_at?->format('H:i') }}</p>
                        @if ($att)
                            <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.student.live.attendance') }}: {{ __('lms_learning.instructor.live.status_'.$att->status) }}</p>
                        @endif
                    </div>
                    <a href="{{ lms_route('student.live.show', ['session' => $session->id]) }}" class="inline-flex shrink-0 items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                        {{ __('lms_learning.student.live.session_details') }}
                    </a>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center text-sm text-slate-500">
                {{ __('lms_learning.student.live.no_upcoming') }}
            </div>
        @endforelse
    </section>

    <section>
        <h2 class="mb-3 text-lg font-semibold text-slate-900">{{ __('lms_learning.student.live.past') }}</h2>
        @forelse ($past as $session)
            @php $att = $attendance->get((string) $session->id); @endphp
            <div class="mb-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-semibold text-slate-900">{{ $session->title }}</h3>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ __('lms_learning.student.live.status_'.$session->status) }}</span>
                            @if ($att)
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">{{ __('lms_learning.instructor.live.status_'.$att->status) }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-slate-500">{{ $session->course?->displayName() ?? '' }} · {{ $session->starts_at?->format('Y-m-d H:i') }}</p>
                    </div>
                    <a href="{{ lms_route('student.live.show', ['session' => $session->id]) }}" class="inline-flex shrink-0 items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('lms_learning.student.live.session_details') }}
                    </a>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center text-sm text-slate-500">
                {{ __('lms_learning.student.live.no_past') }}
            </div>
        @endforelse
    </section>
@endsection
