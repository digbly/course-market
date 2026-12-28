@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', __('lms_learning.student.notes.title'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.student.notes.title') }}</h1>
    </div>

    <div class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
        <aside class="h-fit space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.notes.add') }}</h2>
                <form method="POST" action="{{ lms_route('student.notes.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.student.notes.lesson') }}</label>
                        <select name="lesson_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                            <option value=""></option>
                            @foreach ($lessons as $lesson)
                                <option value="{{ $lesson->id }}" @selected(old('lesson_id') === (string) $lesson->id)>
                                    {{ $lesson->course?->displayName() }} — {{ $lesson->displayTitle() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.fields.content') }}</label>
                        <textarea name="content" rows="3" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">{{ old('content') }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.student.notes.note_at', ['time' => '00:00']) }}</label>
                        <input type="number" name="timestamp_seconds" min="0" value="{{ old('timestamp_seconds') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.student.notes.add') }}</button>
                </form>
            </div>
        </aside>

        <div class="space-y-4">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[200px] flex-1">
                    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.common.course') }}</label>
                    <select name="course_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        <option value="">{{ __('lms_learning.student.notes.all_courses') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected($courseId === (string) $course->id)>{{ $course->displayName() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-800 hover:bg-slate-200">{{ __('lms.common.search') }}</button>
            </form>

            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif

            @forelse ($notes as $note)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            {{ $note->course?->displayName() ?? '' }} · {{ $note->lesson?->displayTitle() ?? '' }}
                            @if ($note->timestamp_seconds !== null)
                                · {{ gmdate('i:s', (int) $note->timestamp_seconds) }}
                            @endif
                        </p>
                        <form method="POST" action="{{ lms_route('student.notes.destroy', ['note' => $note->id]) }}" onsubmit="return confirm(@js(__('lms_learning.student.notes.delete_confirm')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500">{{ __('lms.common.delete') }}</button>
                        </form>
                    </div>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-800">{{ $note->content }}</p>
                    <details class="mt-3">
                        <summary class="cursor-pointer text-xs font-medium text-indigo-600">{{ __('lms_learning.student.notes.edit') }}</summary>
                        <form method="POST" action="{{ lms_route('student.notes.update', ['note' => $note->id]) }}" class="mt-2 flex flex-wrap items-end gap-2">
                            @csrf
                            @method('PUT')
                            <input type="text" name="content" value="{{ $note->content }}" required class="min-w-[200px] flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900">
                            <input type="number" name="timestamp_seconds" min="0" value="{{ $note->timestamp_seconds }}" class="w-28 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.student.notes.update') }}</button>
                        </form>
                    </details>
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">
                    {{ __('lms_learning.student.notes.empty') }}
                </div>
            @endforelse

            <div>{{ $notes->links() }}</div>
        </div>
    </div>
@endsection
