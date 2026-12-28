@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', __('lms_learning.student.assignments.title'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.student.assignments.title') }}</h1>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @php
            $tabs = [
                '' => __('lms_learning.student.assignments.filter_all'),
                'pending' => __('lms_learning.student.assignments.filter_pending'),
                'submitted' => __('lms_learning.student.assignments.filter_submitted'),
                'graded' => __('lms_learning.student.assignments.filter_graded'),
                'overdue' => __('lms_learning.student.assignments.filter_overdue'),
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <a
                href="{{ lms_route('student.assignments.index', array_filter(['status' => $key])) }}"
                class="rounded-xl px-3.5 py-2 text-sm font-medium {{ $status === $key ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}"
            >{{ $label }}</a>
        @endforeach
    </div>

    @if ($assignments->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">
            {{ __('lms_learning.student.assignments.empty') }}
        </div>
    @else
        <div class="space-y-3">
            @foreach ($assignments as $assignment)
                @php
                    $submission = $latestSubmissions->get((string) $assignment->id);
                    $isOverdue = $assignment->due_at !== null && $assignment->due_at->isPast() && $submission === null;
                @endphp
                <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-slate-900">{{ $assignment->title }}</h2>
                            @if ($submission)
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $submission->status === 'graded' ? 'bg-emerald-50 text-emerald-700' : ($submission->status === 'returned' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ __('lms_learning.status.assignment.'.$submission->status) }}
                                </span>
                            @elseif ($isOverdue)
                                <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">{{ __('lms_learning.student.assignments.past_due') }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $assignment->course?->displayName() ?? '' }} ·
                            @if ($assignment->due_at)
                                {{ __('lms_learning.student.assignments.due_at', ['date' => $assignment->due_at->format('Y-m-d H:i')]) }}
                            @else
                                {{ __('lms_learning.student.assignments.no_due') }}
                            @endif
                        </p>
                        @if ($submission && $submission->score !== null)
                            <p class="mt-1 text-xs text-slate-600">{{ __('lms_learning.student.assignments.score') }}: {{ (float) $submission->score }} / {{ $assignment->max_score }}</p>
                        @endif
                    </div>
                    <a href="{{ lms_route('student.assignments.show', ['assignment' => $assignment->id]) }}" class="inline-flex shrink-0 items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                        {{ $submission ? __('lms_learning.student.assignments.details') : __('lms_learning.student.assignments.submit') }}
                    </a>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $assignments->links() }}</div>
    @endif
@endsection
