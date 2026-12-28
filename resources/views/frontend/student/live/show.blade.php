@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', $title)

@section('content')
    <div class="mb-4">
        <a href="{{ lms_route('student.live.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">← {{ __('lms_learning.student.live.back_to_live') }}</a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $session->title }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $session->course?->displayName() ?? '' }}</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">{{ __('lms_learning.student.live.status_'.$session->status) }}</span>
        </div>

        @if ($session->description)
            <p class="mt-4 whitespace-pre-line text-sm text-slate-700">{{ $session->description }}</p>
        @endif

        <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.live.starts_at') }}</dt>
                <dd class="mt-0.5 text-slate-900">{{ $session->starts_at?->format('Y-m-d H:i') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.live.ends_at') }}</dt>
                <dd class="mt-0.5 text-slate-900">{{ $session->ends_at?->format('Y-m-d H:i') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.live.instructor') }}</dt>
                <dd class="mt-0.5 text-slate-900">{{ $session->instructor?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.live.provider') }}</dt>
                <dd class="mt-0.5 text-slate-900">{{ $session->provider ?? 'external' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.live.attendance_status') }}</dt>
                <dd class="mt-0.5 text-slate-900">
                    @if ($attendance)
                        {{ __('lms_learning.instructor.live.status_'.$attendance->status) }}
                        @if ($attendance->duration_seconds > 0)
                            · {{ __('lms_learning.student.live.duration') }}: {{ gmdate('H:i:s', (int) $attendance->duration_seconds) }}
                        @endif
                    @else
                        —
                    @endif
                </dd>
            </div>
        </dl>

        <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4">
            @if ($session->status === \Modules\Lms\Models\LiveSession::STATUS_CANCELLED)
                <p class="text-sm text-slate-600">{{ __('lms_learning.student.live.join_unavailable') }}</p>
            @elseif ($joinable)
                <div class="flex flex-wrap items-center gap-3">
                    <form method="POST" action="{{ lms_route('student.live.join', ['session' => $session->id]) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                            {{ __('lms_learning.student.live.join_now') }}
                        </button>
                    </form>
                    @if ($attendance && $attendance->left_at === null)
                        <form method="POST" action="{{ lms_route('student.live.leave', ['session' => $session->id]) }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                {{ __('lms_learning.student.live.leave_room') }}
                            </button>
                        </form>
                    @endif
                    <p class="text-xs text-slate-500">{{ __('lms_learning.student.live.join_window', ['minutes' => $session->join_opens_minutes]) }}</p>
                </div>
            @elseif ($recordingUrl)
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ $recordingUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                        {{ __('lms_learning.student.live.recording') }}
                    </a>
                </div>
            @else
                <p class="text-sm text-slate-600">{{ __('lms_learning.student.live.join_unavailable') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.student.live.join_window', ['minutes' => $session->join_opens_minutes]) }}</p>
            @endif
        </div>
    </div>
@endsection
