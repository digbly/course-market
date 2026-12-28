@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_learning.instructor.attempts.title'))

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.instructor.attempts.title') }}</h1>
        <a href="{{ lms_route('instructor.quizzes.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
            {{ __('lms_learning.instructor.quizzes.title') }}
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[180px]">
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.attempts.quiz') }}</label>
            <select name="quiz_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                <option value="">{{ __('lms.common.all') }}</option>
                @foreach ($quizzes as $quiz)
                    <option value="{{ $quiz->id }}" @selected($filters['quiz_id'] === (string) $quiz->id)>{{ $quiz->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-[180px]">
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.status') }}</label>
            <select name="status" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                <option value="">{{ __('lms_learning.instructor.attempts.all') }}</option>
                @foreach (['submitted', 'pending_review', 'graded', 'in_progress'] as $statusOption)
                    <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>{{ __('lms_learning.student.quizzes.status_'.$statusOption) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-800 hover:bg-slate-200">{{ __('lms.common.search') }}</button>
    </form>

    <div class="space-y-4">
        @forelse ($attempts as $attempt)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ $attempt->quiz?->title }} · {{ $attempt->user?->name ?? '—' }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $attempt->course?->displayName() ?? '' }} · {{ __('lms_learning.student.quizzes.attempt_number', ['number' => $attempt->attempt_number]) }} · {{ $attempt->submitted_at?->format('Y-m-d H:i') ?? '—' }}
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $attempt->status === \Modules\Lms\Models\QuizAttempt::STATUS_PENDING_REVIEW ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ __('lms_learning.student.quizzes.status_'.$attempt->status) }}
                        </span>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ (float) $attempt->score }} / {{ (float) $attempt->max_score }}</p>
                    </div>
                </div>

                @php
                    $manualAnswers = $attempt->answers->filter(fn ($answer) => $answer->question !== null && in_array($answer->question->type, ['essay', 'file_upload'], true));
                @endphp

                @if ($manualAnswers->isNotEmpty())
                    <details class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4" @if ($attempt->status === \Modules\Lms\Models\QuizAttempt::STATUS_PENDING_REVIEW) open @endif>
                        <summary class="cursor-pointer text-sm font-medium text-slate-800">{{ __('lms_learning.instructor.attempts.review') }}</summary>
                        <form method="POST" action="{{ lms_route('instructor.quiz-attempts.update', ['attempt' => $attempt->id]) }}" class="mt-4 space-y-4">
                            @csrf
                            @method('PUT')

                            @foreach ($manualAnswers as $answer)
                                @php
                                    $text = is_array($answer->answer) ? ($answer->answer['text'] ?? $answer->answer['name'] ?? $answer->answer['path'] ?? '') : (string) $answer->answer;
                                    $maxPoints = (float) $answer->question->points;
                                @endphp
                                <div class="rounded-xl border border-slate-200 bg-white p-4">
                                    <p class="text-sm font-medium text-slate-900">{{ $answer->question->content }}</p>
                                    <p class="mt-2 whitespace-pre-line rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">{{ $text !== '' ? $text : __('lms_learning.student.quizzes.unanswered') }}</p>
                                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.points_awarded') }} ({{ __('lms_learning.instructor.attempts.max_points', ['points' => $maxPoints]) }})</label>
                                            <input type="number" name="grades[{{ $answer->question_id }}][points_awarded]" min="0" max="{{ $maxPoints }}" step="0.5" value="{{ $answer->points_awarded !== null ? (float) $answer->points_awarded : '' }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.feedback') }}</label>
                                            <input type="text" name="grades[{{ $answer->question_id }}][feedback]" value="{{ $answer->feedback }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <p class="text-xs text-slate-500">{{ __('lms_learning.instructor.attempts.grade_hint') }}</p>
                            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.instructor.attempts.grade') }}</button>
                        </form>
                    </details>
                @endif
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">
                {{ __('lms_learning.instructor.attempts.empty') }}
            </div>
        @endforelse
    </div>
@endsection
