@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', $quiz->title)

@section('content')
    <div class="mb-4">
        <a href="{{ lms_route('student.courses.show', ['course' => $quiz->course_id]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">← {{ $quiz->course?->displayName() ?? __('lms_learning.student.quizzes.title') }}</a>
    </div>

    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $quiz->title }}</h1>
        @if ($quiz->description)
            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $quiz->description }}</p>
        @endif

        <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.quizzes.questions') }}</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ __('lms_learning.student.quizzes.questions', ['count' => $questionsCount]) }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.quizzes.total_points') }}</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ __('lms_learning.student.quizzes.total_points', ['points' => $totalPoints]) }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.quizzes.pass_percent') }}</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ __('lms_learning.student.quizzes.pass_percent', ['percent' => $quiz->pass_percent]) }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.quizzes.time_limit') }}</dt>
                <dd class="mt-1 font-semibold text-slate-900">
                    {{ $quiz->time_limit_minutes ? __('lms_learning.student.quizzes.time_limit', ['minutes' => $quiz->time_limit_minutes]) : __('lms_learning.student.quizzes.no_time_limit') }}
                </dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.quizzes.max_attempts') }}</dt>
                <dd class="mt-1 font-semibold text-slate-900">
                    {{ $quiz->max_attempts ? __('lms_learning.student.quizzes.max_attempts', ['count' => $quiz->max_attempts]) : __('lms_learning.student.quizzes.unlimited_attempts') }}
                </dd>
                <dd class="mt-0.5 text-xs text-slate-500">{{ __('lms_learning.student.quizzes.attempts_used', ['used' => $usedAttempts, 'max' => $quiz->max_attempts ?? '∞']) }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.quizzes.best_score') }}</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ $bestScore !== null ? (float) $bestScore : '—' }}</dd>
            </div>
        </dl>

        <div class="mt-5 rounded-xl border border-indigo-100 bg-indigo-50/60 p-4">
            <h2 class="text-sm font-semibold text-indigo-900">{{ __('lms_learning.student.quizzes.rules_title') }}</h2>
            <p class="mt-1 text-sm text-indigo-800">{{ __('lms_learning.student.quizzes.rules') }}</p>
            @if ($quiz->time_limit_minutes)
                <p class="mt-1 text-sm text-indigo-800">{{ __('lms_learning.student.quizzes.auto_submit') }}</p>
            @endif
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            @if ($inProgress)
                <a href="{{ lms_route('student.quiz-attempts.show', ['attempt' => $inProgress->id]) }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                    {{ __('lms_learning.student.quizzes.resume') }}
                </a>
            @elseif ($questionsCount > 0 && ($remainingAttempts === null || $remainingAttempts > 0))
                <form method="POST" action="{{ lms_route('student.quiz-attempts.store', ['quiz' => $quiz->id]) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                        {{ __('lms_learning.student.quizzes.start') }}
                    </button>
                </form>
            @elseif ($questionsCount === 0)
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.quizzes.no_questions') }}</p>
            @else
                <p class="text-sm text-rose-600">{{ __('lms_learning.student.quizzes.no_attempts_left') }}</p>
            @endif
        </div>
    </div>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.quizzes.history') }}</h2>
        @forelse ($attempts as $item)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0 last:pb-0">
                <div>
                    <p class="text-sm font-medium text-slate-900">{{ __('lms_learning.student.quizzes.attempt_number', ['number' => $item->attempt_number]) }}</p>
                    <p class="text-xs text-slate-500">{{ $item->submitted_at?->format('Y-m-d H:i') ?? $item->started_at?->format('Y-m-d H:i') }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item->status === 'graded' ? 'bg-emerald-50 text-emerald-700' : ($item->status === 'pending_review' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                        {{ __('lms_learning.student.quizzes.status_'.$item->status) }}
                    </span>
                    @if ($item->submitted_at)
                        <span class="text-sm text-slate-600">{{ (float) $item->score }} / {{ (float) $item->max_score }}</span>
                        @if ($item->passed !== null)
                            <span class="text-xs font-medium {{ $item->passed ? 'text-emerald-600' : 'text-rose-600' }}">{{ $item->passed ? __('lms_learning.student.quizzes.pass') : __('lms_learning.student.quizzes.not_passed') }}</span>
                        @endif
                    @endif
                    <a href="{{ lms_route('student.quiz-attempts.show', ['attempt' => $item->id]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                        {{ $item->status === 'in_progress' ? __('lms_learning.student.quizzes.resume') : __('lms_learning.student.quizzes.view_result') }}
                    </a>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">{{ __('lms_learning.student.quizzes.no_attempts') }}</p>
        @endforelse
    </section>
@endsection
