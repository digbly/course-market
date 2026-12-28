@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_learning.instructor.students.title'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.instructor.students.title') }}</h1>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[220px] flex-1">
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.common.search') }}</label>
            <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('lms_learning.instructor.students.search_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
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
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.students.student') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.students.course') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.students.progress') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.students.last_activity') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.students.enrolled') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($enrollments as $enrollment)
                        @php
                            $key = (string) $enrollment->user_id.'|'.(string) $enrollment->course_id;
                            $progress = $progressMap->get($key);
                            $percent = $progress ? (float) $progress->progress_percent : 0;
                            $last = $activity->get($key);
                        @endphp
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $enrollment->user?->name ?? '—' }}</p>
                                <p class="text-xs text-slate-500">{{ $enrollment->user?->email }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $enrollment->course?->displayName() ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-24 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, max(0, $percent)) }}%"></div>
                                    </div>
                                    <span class="text-xs text-slate-600">{{ number_format($percent, 0) }}%</span>
                                </div>
                                @if ($progress?->completed_at)
                                    <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">{{ __('lms_learning.instructor.students.completed') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $last?->last_activity ? \Illuminate\Support\Carbon::parse($last->last_activity)->format('Y-m-d H:i') : __('lms_learning.instructor.students.no_activity') }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $enrollment->granted_at?->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-14 text-center text-sm text-slate-500">{{ __('lms_learning.instructor.students.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3">{{ $enrollments->links() }}</div>
    </div>
@endsection
