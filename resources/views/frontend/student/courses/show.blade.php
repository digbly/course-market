@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', $course->displayName())

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ lms_route('student.courses.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">← {{ __('lms_learning.student.courses.title') }}</a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $course->displayName() }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('lms_learning.student.courses.instructor') }}: {{ $course->instructor?->name ?? '—' }}</p>
        </div>
        @if ($canLearn && ! ($enrollment?->isExpired() ?? false))
            <a href="{{ $learnUrl }}" class="inline-flex shrink-0 items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                {{ __('lms_learning.student.courses.start_learning') }}
            </a>
        @endif
    </div>

    @if ($enrollment?->isExpired())
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ __('lms_learning.student.courses.expired_notice') }}
        </div>
    @endif

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.courses.progress_label') }}</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">{{ __('lms_learning.student.dashboard.progress', ['percent' => number_format($state['percent'], 0)]) }}</p>
            </div>
            <p class="text-sm text-slate-500">{{ $state['completed'] }}/{{ $state['required'] }} {{ __('lms_learning.student.courses.lessons') }}</p>
        </div>
        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, max(0, $state['percent'])) }}%"></div>
        </div>
        @if ($progress?->completed_at)
            <p class="mt-3 text-sm font-medium text-emerald-700">{{ __('lms_learning.student.dashboard.completed_badge') }} · {{ $progress->completed_at->format('Y-m-d') }}</p>
        @endif
    </div>

    @if ($course->displayDescription())
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-2 text-base font-semibold text-slate-900">{{ __('lms_learning.student.courses.about') }}</h2>
            <div class="prose prose-sm max-w-none text-slate-700">{!! $course->displayDescription() !!}</div>
        </div>
    @endif

    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_learning.student.courses.curriculum') }}</h2>
        @php $hasLessons = false; @endphp
        <div class="space-y-5">
            @foreach ($course->chapters as $chapter)
                @if ($chapter->lessons->isNotEmpty())
                    @php $hasLessons = true; @endphp
                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-slate-800">{{ $chapter->displayTitle() }}</h3>
                        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                            @foreach ($chapter->lessons as $lesson)
                                <li class="flex items-center justify-between gap-3 px-4 py-3">
                                    <div class="flex min-w-0 items-center gap-2">
                                        @if ($completedMap[(string) $lesson->getKey()] ?? false)
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs text-emerald-700">✓</span>
                                        @else
                                            <span class="h-5 w-5 shrink-0 rounded-full border border-slate-300"></span>
                                        @endif
                                        <span class="truncate text-sm text-slate-800">{{ $lesson->displayTitle() }}</span>
                                    </div>
                                    <span class="shrink-0 text-xs text-slate-500">{{ __('lms_learning.student.learn.'.$lesson->type) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach

            @if ($looseLessons->isNotEmpty())
                @php $hasLessons = true; @endphp
                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                    @foreach ($looseLessons as $lesson)
                        <li class="flex items-center justify-between gap-3 px-4 py-3">
                            <div class="flex min-w-0 items-center gap-2">
                                @if ($completedMap[(string) $lesson->getKey()] ?? false)
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs text-emerald-700">✓</span>
                                @else
                                    <span class="h-5 w-5 shrink-0 rounded-full border border-slate-300"></span>
                                @endif
                                <span class="truncate text-sm text-slate-800">{{ $lesson->displayTitle() }}</span>
                            </div>
                            <span class="shrink-0 text-xs text-slate-500">{{ __('lms_learning.student.learn.'.$lesson->type) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (! $hasLessons)
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.no_lessons') }}</p>
            @endif
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.courses.quizzes') }}</h2>
            @forelse ($quizzes as $quiz)
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-2.5 last:border-0 last:pb-0">
                    <span class="truncate text-sm text-slate-800">{{ $quiz->title }}</span>
                    <a href="{{ lms_route('student.quizzes.show', ['quiz' => $quiz->id]) }}" class="shrink-0 text-xs font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms_learning.student.courses.quizzes') }}</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms.common.empty') }}</p>
            @endforelse
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.courses.assignments') }}</h2>
            @forelse ($assignments as $assignment)
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-2.5 last:border-0 last:pb-0">
                    <span class="truncate text-sm text-slate-800">{{ $assignment->title }}</span>
                    <a href="{{ lms_route('student.assignments.show', ['assignment' => $assignment->id]) }}" class="shrink-0 text-xs font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms_learning.student.assignments.details') }}</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms.common.empty') }}</p>
            @endforelse
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.courses.live_sessions') }}</h2>
            @forelse ($liveSessions as $session)
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-2.5 last:border-0 last:pb-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm text-slate-800">{{ $session->title }}</p>
                        <p class="text-xs text-slate-500">{{ $session->starts_at?->format('Y-m-d H:i') }}</p>
                    </div>
                    <a href="{{ lms_route('student.live.show', ['session' => $session->id]) }}" class="shrink-0 text-xs font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms_learning.student.live.session_details') }}</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms.common.empty') }}</p>
            @endforelse
        </section>
    </div>
@endsection
