@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', $title)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <a href="{{ lms_route('instructor.assignments.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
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
        <form method="POST" action="{{ $assignment->exists ? lms_route('instructor.assignments.update', ['assignment' => $assignment->id]) : lms_route('instructor.assignments.store') }}" class="space-y-5">
            @csrf
            @if ($assignment->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="assignment-course" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.common.course') }}</label>
                    <select id="assignment-course" name="course_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        <option value="">{{ __('lms_learning.instructor.quizzes.has_course_required') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((string) old('course_id', $assignment->course_id) === (string) $course->id)>{{ $course->displayName() }}</option>
                        @endforeach
                    </select>
                    @if ($courses->isEmpty())
                        <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.instructor.assignments.no_course') }}</p>
                    @endif
                </div>
                <div>
                    <label for="assignment-lesson" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.assignments.attach_lesson') }}</label>
                    <select id="assignment-lesson" name="lesson_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        <option value="">{{ __('lms_learning.instructor.assignments.no_lesson') }}</option>
                        @foreach ($lessonOptions as $lesson)
                            <option value="{{ $lesson->id }}" @selected((string) old('lesson_id', $assignment->lesson_id) === (string) $lesson->id)>
                                {{ $lesson->course?->displayName() }} — {{ $lesson->displayTitle() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="assignment-title" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.title') }}</label>
                <input id="assignment-title" name="title" type="text" required maxlength="255" value="{{ old('title', $assignment->title) }}" placeholder="{{ __('lms_learning.instructor.assignments.title_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
            </div>

            <div>
                <label for="assignment-description" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.fields.description') }}</label>
                <textarea id="assignment-description" name="description" rows="5" placeholder="{{ __('lms_learning.instructor.assignments.description_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">{{ old('description', $assignment->description) }}</textarea>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="assignment-due" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.assignments.due_at') }}</label>
                    <input id="assignment-due" name="due_at" type="datetime-local" value="{{ old('due_at', $assignment->due_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
                <div>
                    <label for="assignment-max" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.assignments.max_score') }}</label>
                    <input id="assignment-max" name="max_score" type="number" min="1" max="10000" required value="{{ old('max_score', $assignment->max_score ?? 100) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
            </div>

            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="allow_text" value="1" @checked(old('allow_text', $assignment->allow_text ?? true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>{{ __('lms_learning.instructor.assignments.allow_text') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="allow_file" value="1" @checked(old('allow_file', $assignment->allow_file ?? true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>{{ __('lms_learning.instructor.assignments.allow_file') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="allow_resubmit" value="1" @checked(old('allow_resubmit', $assignment->allow_resubmit ?? false)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>{{ __('lms_learning.instructor.assignments.allow_resubmit') }}</span>
                </label>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ lms_route('instructor.assignments.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms.common.back') }}</a>
                <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms.common.save') }}</button>
            </div>
        </form>
    </div>
@endsection
