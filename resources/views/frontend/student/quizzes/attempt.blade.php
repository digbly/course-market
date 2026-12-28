@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', $title)

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20';
    @endphp

    <div
        class="mx-auto max-w-3xl"
        x-data="{
            secondsLeft: @js($remainingSeconds),
            timer: null,
            init() {
                if (this.secondsLeft === null) return;
                this.timer = setInterval(() => {
                    if (this.secondsLeft > 0) {
                        this.secondsLeft--;
                    } else {
                        clearInterval(this.timer);
                        if (this.$refs.quizForm) this.$refs.quizForm.submit();
                    }
                }, 1000);
            },
            formatTime(seconds) {
                const total = Math.max(0, Number(seconds) || 0);
                const m = Math.floor(total / 60);
                const s = total % 60;
                return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            }
        }"
    >
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">{{ $quiz->title }}</h1>
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.quizzes.attempt_number', ['number' => $attempt->attempt_number]) }}</p>
            </div>
            <div x-show="secondsLeft !== null" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800">
                {{ __('lms_learning.student.quizzes.timer') }}: <span x-text="formatTime(secondsLeft)"></span>
            </div>
        </div>

        @if (session('error'))
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif

        <form
            x-ref="quizForm"
            method="POST"
            action="{{ $submitUrl }}"
            enctype="multipart/form-data"
            onsubmit="return confirm(@js(__('lms_learning.student.quizzes.submit_confirm')))"
            class="space-y-4"
        >
            @csrf

            @forelse ($questions as $index => $question)
                @php
                    $questionId = (string) $question->id;
                    $savedAnswer = $saved->get($questionId)?->answer;
                    $savedAnswer = is_array($savedAnswer) ? $savedAnswer : [];
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <p class="text-sm font-semibold text-slate-900">{{ $index + 1 }}. {{ $question->content }}</p>
                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ __('lms_learning.student.quizzes.points', ['points' => $question->points]) }}</span>
                    </div>

                    @switch($question->type)
                        @case('single')
                        @case('true_false')
                            @if ($question->options->isNotEmpty())
                                <div class="space-y-2">
                                    @foreach ($question->options as $option)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 hover:bg-slate-50">
                                            <input type="radio" name="answers[{{ $questionId }}]" value="{{ $option->id }}" @checked((string) ($savedAnswer['option_id'] ?? $savedAnswer['value'] ?? '') === (string) $option->id) class="h-4 w-4 text-indigo-600">
                                            <span>{{ $option->content }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <div class="space-y-2">
                                    @foreach (['true' => __('lms_learning.student.quizzes.true'), 'false' => __('lms_learning.student.quizzes.false')] as $value => $label)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 hover:bg-slate-50">
                                            <input type="radio" name="answers[{{ $questionId }}]" value="{{ $value }}" @checked((string) ($savedAnswer['value'] ?? '') === $value) class="h-4 w-4 text-indigo-600">
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        @break

                        @case('multiple')
                            @php $selectedIds = array_map('strval', (array) ($savedAnswer['option_ids'] ?? [])); @endphp
                            <div class="space-y-2">
                                @foreach ($question->options as $option)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 hover:bg-slate-50">
                                        <input type="checkbox" name="answers[{{ $questionId }}][]" value="{{ $option->id }}" @checked(in_array((string) $option->id, $selectedIds, true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                        <span>{{ $option->content }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @break

                        @case('fill_blank')
                            <input type="text" name="answers[{{ $questionId }}]" value="{{ $savedAnswer['value'] ?? '' }}" placeholder="{{ __('lms_learning.student.quizzes.type_answer') }}" class="{{ $inputClass }}">
                        @break

                        @case('essay')
                            <textarea name="answers[{{ $questionId }}]" rows="5" placeholder="{{ __('lms_learning.student.quizzes.type_answer') }}" class="{{ $inputClass }}">{{ $savedAnswer['text'] ?? '' }}</textarea>
                        @break

                        @case('file_upload')
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.student.quizzes.file_prompt') }}</label>
                            <input type="file" name="answer_files[{{ $questionId }}]" class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                            @if (! empty($savedAnswer['name']) || ! empty($savedAnswer['path']))
                                <p class="mt-1.5 text-xs text-slate-500">{{ $savedAnswer['name'] ?? $savedAnswer['path'] }}</p>
                            @endif
                        @break
                    @endswitch
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center text-sm text-slate-500">
                    {{ __('lms_learning.student.quizzes.no_questions') }}
                </div>
            @endforelse

            <div class="flex items-center justify-end gap-3">
                <a href="{{ $resultUrl }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms.common.back') }}</a>
                <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.student.quizzes.submit') }}</button>
            </div>
        </form>
    </div>
@endsection
