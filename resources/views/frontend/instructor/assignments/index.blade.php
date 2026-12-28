@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_learning.instructor.assignments.title'))

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.instructor.assignments.title') }}</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ lms_route('instructor.submissions.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                {{ __('lms_learning.instructor.assignments.submissions') }}
            </a>
            <a href="{{ lms_route('instructor.assignments.create') }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                {{ __('lms_learning.instructor.assignments.create') }}
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px] flex-1">
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.common.search') }}</label>
            <input type="search" name="search" value="{{ $filters['search'] }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
        </div>
        <div class="min-w-[200px]">
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.common.course') }}</label>
            <select name="course_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                <option value="">{{ __('lms.common.all') }}</option>
                @foreach ($courses as $course)
                    <option value="{{ $course->id }}" @selected($filters['course_id'] === (string) $course->id)>{{ $course->displayName() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-800 hover:bg-slate-200">{{ __('lms.common.search') }}</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">{{ __('lms_learning.fields.title') }}</th>
                        <th class="px-5 py-3">{{ __('lms.common.course') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.assignments.due_at') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.assignments.submissions') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('lms.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($assignments as $assignment)
                        <tr>
                            <td class="px-5 py-4 font-medium text-slate-900">{{ $assignment->title }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $assignment->course?->displayName() ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $assignment->due_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-5 py-4">{{ $assignment->submissions_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ lms_route('instructor.assignments.edit', ['assignment' => $assignment->id]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms.common.edit') }}</a>
                                    <form method="POST" action="{{ lms_route('instructor.assignments.destroy', ['assignment' => $assignment->id]) }}" onsubmit="return confirm(@js(__('lms_learning.instructor.assignments.delete_confirm')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-rose-600 hover:text-rose-500">{{ __('lms.common.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-14 text-center text-sm text-slate-500">{{ __('lms_learning.instructor.assignments.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
