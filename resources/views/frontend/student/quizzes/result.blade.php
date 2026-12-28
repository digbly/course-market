@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', __('lms_learning.student.quizzes.result_title'))

@section('content')
    @php
        $formatAnswer = function ($answer, $question) {
            if (! is_array($answer)) {
                return '';
            }

            $type = $question?->type;

            if (in_array($type, ['single', 'true_false'], true)) {
                $selected = (string) ($answer['option_id'] ?? $answer['value'] ?? '');

                if ($selected === '') {
                    return '';
                }

                $option = $question?->options?->firstWhere('id', $selected);

                if ($option) {
                    return $option->content;
                }

                if ($type === 'true_false' && in_array(strtolower($selected), ['true', 'false'], true)) {
                    return strtolower($selected) === 'true' ? __('lms_learning.student.quizzes.true') : __('lms_learning.student.quizzes.false');
                }

                return $selected;
            }

            if ($type === 'multiple') {
                $ids = array_map('strval', (array) ($answer['option_ids'] ?? []));

                return $question?->options->whereIn('id', $ids)->pluck('content')->implode(', ') ?? '';
            }

            if ($type === 'fill_blank') {
                return (string) ($answer['value'] ?? '');
            }

            if ($type === 'essay') {
                return (string) ($answer['text'] ?? '');
            }

            if ($type === 'file_upload') {
                return (string) ($answer['name'] ?? $answer['path'] ?? '');
            }

            return '';
        };

        $formatCorrect = function ($question) {
            if ($question === null) {
                return '';
            }

            if (in_array($question->type, ['single', 'true_false', 'multiple'], true)) {
                if ($question->options->isNotEmpty()) {
                    return $question->options->where('is_correct', true)->pluck('content')->implode(', ');
                }

                if ($question->type === 'true_false') {
                    $values = array_map(fn ($value) => strtolower((string) $value), (array) ($question->correct_answers ?? []));
                    $labels = array_map(fn ($value) => $value === 'true' ? __('lms_learning.student.quizzes.true') : __('lms_learning.student.quizzes.false'), $values);

                    return implode(', ', $labels);
                }

                return implode(', ', (array) ($question->correct_answers ?? []));
            }

            if ($question->type === 'fill_blank') {
                return implode(', ', (array) ($question->correct_answers ?? []));
            }

            return '';
        };
    @endphp

    <div class="mx-auto max-w-3xl space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $quiz?->title ?? __('lms_learning.student.quizzes.result_title') }}</h1>
                    <p class="mt-1 text-sm text-slate-500">{{ __('lms_learning.student.quizzes.attempt_number', ['number' => $attempt->attempt_number]) }} · {{ $attempt->submitted_at?->format('Y-m-d H:i') }}</p>
                </div>
                @if ($pending)
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">{{ __('lms_learning.student.quizzes.pending_review') }}</span>
                @elseif ($attempt->passed)
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">{{ __('lms_learning.student.quizzes.pass') }}</span>
                @else
                    <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-medium text-rose-700">{{ __('lms_learning.student.quizzes.not_passed') }}</span>
                @endif
            </div>

            <p class="mt-4 text-lg font-semibold text-slate-900">
                {{ __('lms_learning.student.quizzes.result_summary', ['score' => (float) $attempt->score, 'max' => (float) $attempt->max_score, 'percent' => number_format($percentage, 1)]) }}
            </p>

            @if ($pending)
                <p class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('lms_learning.student.quizzes.pending_message') }}</p>
            @elseif ($attempt->passed)
                <p class="mt-2 text-sm text-emerald-700">{{ __('lms_learning.student.quizzes.passed_message') }}</p>
            @else
                <p class="mt-2 text-sm text-rose-700">{{ __('lms_learning.student.quizzes.failed_message') }}</p>
            @endif

            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ lms_route('student.quizzes.show', ['quiz' => $attempt->quiz_id]) }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.student.quizzes.back_to_quiz') }}</a>
                <a href="{{ lms_route('student.dashboard') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_learning.student.dashboard.title') }}</a>
            </div>
        </div>

        @if ($showAnswers && $quiz)
            @foreach ($quiz->questions as $index => $question)
                @php
                    $answer = $answers->get((string) $question->id);
                    $given = $formatAnswer($answer?->answer, $question);
                    $correctText = $formatCorrect($question);
                    $isManual = in_array($question->type, ['essay', 'file_upload'], true);
                    $isCorrect = $answer?->is_correct;
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-semibold text-slate-900">{{ $index + 1 }}. {{ $question->content }}</p>
                        <span class="shrink-0 text-xs font-medium">
                            @if ($isManual && $answer?->points_awarded === null)
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-amber-700">{{ __('lms_learning.student.quizzes.pending_review') }}</span>
                            @elseif ($isCorrect)
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700">{{ __('lms_learning.student.quizzes.correct') }}</span>
                            @else
                                <span class="rounded-full bg-rose-50 px-2 py-0.5 text-rose-700">{{ __('lms_learning.student.quizzes.incorrect') }}</span>
                            @endif
                        </span>
                    </div>

                    <div class="mt-3 space-y-2 text-sm">
                        <p><span class="font-medium text-slate-600">{{ __('lms_learning.student.quizzes.your_answer') }}:</span> <span class="text-slate-900">{{ $given !== '' ? $given : __('lms_learning.student.quizzes.unanswered') }}</span></p>
                        @if (! $isManual && $correctText !== '')
                            <p><span class="font-medium text-slate-600">{{ __('lms_learning.student.quizzes.correct') }}:</span> <span class="text-slate-900">{{ $correctText }}</span></p>
                        @endif
                        @if ($answer?->feedback)
                            <p><span class="font-medium text-slate-600">{{ __('lms_learning.fields.feedback') }}:</span> <span class="text-slate-900">{{ $answer->feedback }}</span></p>
                        @endif
                        @if ($showExplanation && $question->explanation)
                            <p class="rounded-xl bg-slate-50 px-3 py-2 text-slate-700"><span class="font-medium">{{ __('lms_learning.student.quizzes.explanation') }}:</span> {{ $question->explanation }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    </div>
@endsection
