@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', $title)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <a href="{{ lms_route('instructor.quizzes.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
            {{ __('lms.common.back') }}
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form
            method="POST"
            action="{{ $quiz->exists ? lms_route('instructor.quizzes.update', ['quiz' => $quiz->id]) : lms_route('instructor.quizzes.store') }}"
            class="space-y-5"
        >
            @csrf
            @if ($quiz->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="quiz-course" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.common.course') }}</label>
                    <select id="quiz-course" name="course_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="">{{ __('lms_learning.instructor.quizzes.has_course_required') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((string) old('course_id', $quiz->course_id) === (string) $course->id)>{{ $course->displayName() }}</option>
                        @endforeach
                    </select>
                    @if ($courses->isEmpty())
                        <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.instructor.quizzes.no_courses') }}</p>
                    @endif
                </div>
                <div>
                    <label for="quiz-lesson" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.quizzes.attach_lesson') }}</label>
                    <select id="quiz-lesson" name="lesson_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <option value="">{{ __('lms_learning.instructor.quizzes.no_lesson') }}</option>
                        @foreach ($lessonOptions as $lesson)
                            <option value="{{ $lesson->id }}" @selected((string) old('lesson_id', $quiz->lesson_id) === (string) $lesson->id)>
                                {{ $lesson->course?->displayName() }} — {{ $lesson->displayTitle() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="quiz-title" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.title') }}</label>
                    <input id="quiz-title" name="title" type="text" required maxlength="255" value="{{ old('title', $quiz->title) }}" placeholder="{{ __('lms_learning.instructor.quizzes.title_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
            </div>

            <div>
                <label for="quiz-description" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.fields.description') }}</label>
                <textarea id="quiz-description" name="description" rows="3" placeholder="{{ __('lms_learning.instructor.quizzes.description_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('description', $quiz->description) }}</textarea>
            </div>

            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label for="quiz-pass" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.quizzes.pass_percent') }}</label>
                    <input id="quiz-pass" name="pass_percent" type="number" min="0" max="100" required value="{{ old('pass_percent', $quiz->pass_percent ?? 70) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
                <div>
                    <label for="quiz-time" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.quizzes.time_limit') }}</label>
                    <input id="quiz-time" name="time_limit_minutes" type="number" min="1" max="1440" value="{{ old('time_limit_minutes', $quiz->time_limit_minutes) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
                <div>
                    <label for="quiz-attempts" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.quizzes.max_attempts') }}</label>
                    <input id="quiz-attempts" name="max_attempts" type="number" min="1" max="1000" value="{{ old('max_attempts', $quiz->max_attempts) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
            </div>

            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="shuffle_questions" value="1" @checked(old('shuffle_questions', $quiz->shuffle_questions)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>{{ __('lms_learning.instructor.quizzes.shuffle') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="show_answers" value="1" @checked(old('show_answers', $quiz->show_answers ?? true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>{{ __('lms_learning.instructor.quizzes.show_answers') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="show_explanation" value="1" @checked(old('show_explanation', $quiz->show_explanation ?? true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>{{ __('lms_learning.instructor.quizzes.show_explanation') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $quiz->is_published ?? true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>{{ __('lms_learning.instructor.quizzes.is_published') }}</span>
                </label>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms.common.save') }}</button>
            </div>
        </form>
    </div>

    @if ($quiz->exists)
        <section class="mt-8 space-y-5">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('lms_learning.instructor.quizzes.questions') }}</h2>
                <a href="{{ lms_route('instructor.quiz-attempts.index', ['quiz_id' => $quiz->id]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms_learning.instructor.quizzes.view_attempts') }}</a>
            </div>
            <p class="text-sm text-slate-500">{{ __('lms_learning.instructor.quizzes.questions_help') }}</p>

            @foreach ($quiz->questions as $index => $existing)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-900">
                            #{{ $index + 1 }} · {{ $existing->content }}
                            <span class="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ __('lms_learning.instructor.quizzes.type_'.$existing->type) }} · {{ $existing->points }} {{ __('lms_learning.fields.points') }}</span>
                        </h3>
                        <form method="POST" action="{{ lms_route('instructor.quiz-questions.destroy', ['question' => $existing->id]) }}" onsubmit="return confirm(@js(__('lms_learning.instructor.quizzes.confirm_delete_question')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-medium text-rose-600 hover:text-rose-500">{{ __('lms.common.delete') }}</button>
                        </form>
                    </div>

                    @include('frontend.instructor.quizzes._question-form', [
                        'question' => $existing,
                        'formAction' => lms_route('instructor.quiz-questions.update', ['question' => $existing->id]),
                        'formMethod' => 'PUT',
                        'submitLabel' => __('lms_learning.instructor.quizzes.save_question'),
                    ])
                </div>
            @endforeach

            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-5">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">{{ __('lms_learning.instructor.quizzes.question_add') }}</h3>
                @include('frontend.instructor.quizzes._question-form', [
                    'question' => new \Modules\Lms\Models\QuizQuestion(['type' => 'single', 'points' => 1]),
                    'formAction' => lms_route('instructor.quiz-questions.store', ['quiz' => $quiz->id]),
                    'formMethod' => 'POST',
                    'submitLabel' => __('lms_learning.instructor.quizzes.save_question'),
                ])
            </div>
        </section>
    @endif
@endsection
