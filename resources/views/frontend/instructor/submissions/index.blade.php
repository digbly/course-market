@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_learning.instructor.submissions.title'))

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.instructor.submissions.title') }}</h1>
        <a href="{{ lms_route('instructor.assignments.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
            {{ __('lms_learning.instructor.assignments.title') }}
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
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.status') }}</label>
            <select name="status" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                <option value="">{{ __('lms_learning.instructor.submissions.all_statuses') }}</option>
                @foreach (\Modules\Lms\Models\AssignmentSubmission::statuses() as $statusOption)
                    <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>{{ __('lms_learning.status.assignment.'.$statusOption) }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-[220px]">
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.submissions.assignment') }}</label>
            <select name="assignment_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                <option value="">{{ __('lms_learning.instructor.submissions.all_assignments') }}</option>
                @foreach ($assignments as $assignment)
                    <option value="{{ $assignment->id }}" @selected($filters['assignment_id'] === (string) $assignment->id)>{{ $assignment->title }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-800 hover:bg-slate-200">{{ __('lms.common.search') }}</button>
    </form>

    <div class="space-y-4">
        @forelse ($submissions as $submission)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ $submission->assignment?->title }} · {{ $submission->user?->name ?? '—' }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $submission->assignment?->course?->displayName() ?? '' }} · {{ __('lms_learning.student.assignments.attempt_number', ['number' => $submission->attempt_number]) }} · {{ $submission->submitted_at?->format('Y-m-d H:i') }}
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $submission->status === 'graded' ? 'bg-emerald-50 text-emerald-700' : ($submission->status === 'returned' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                            {{ __('lms_learning.status.assignment.'.$submission->status) }}
                        </span>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ __('lms_learning.fields.score') }}: {{ $submission->score !== null ? (float) $submission->score : '—' }} / {{ $submission->assignment?->max_score }}
                        </p>
                    </div>
                </div>

                @if ($submission->text_answer)
                    <div class="mt-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700">
                        <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.instructor.submissions.answer') }}</p>
                        <p class="whitespace-pre-line">{{ $submission->text_answer }}</p>
                    </div>
                @endif

                @if ($submission->media)
                    <p class="mt-2 text-sm text-slate-600">{{ __('lms_learning.instructor.submissions.attachment') }}: {{ $submission->media->original_name ?? $submission->media->title }}</p>
                @endif

                <details class="mt-4" @if (! $submission->isGraded()) open @endif>
                    <summary class="cursor-pointer text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms_learning.instructor.submissions.grade') }}</summary>
                    <form method="POST" action="{{ lms_route('instructor.submissions.update', ['submission' => $submission->id]) }}" class="mt-3 grid gap-3 sm:grid-cols-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.status') }}</label>
                            <select name="status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                                @foreach (['graded', 'returned', 'under_review'] as $statusOption)
                                    <option value="{{ $statusOption }}" @selected(old('status', $submission->status === 'submitted' ? 'graded' : $submission->status) === $statusOption)>{{ __('lms_learning.status.assignment.'.$statusOption) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.score') }} ({{ __('lms_learning.instructor.submissions.max', ['score' => $submission->assignment?->max_score]) }})</label>
                            <input type="number" name="score" min="0" max="{{ $submission->assignment?->max_score }}" step="0.5" value="{{ old('score', $submission->score !== null ? (float) $submission->score : '') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.feedback') }}</label>
                            <input type="text" name="feedback" value="{{ old('feedback', $submission->feedback) }}" placeholder="{{ __('lms_learning.instructor.submissions.feedback_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                        </div>
                        <div class="sm:col-span-4 flex justify-end">
                            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.instructor.submissions.save') }}</button>
                        </div>
                    </form>
                </details>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">
                {{ __('lms_learning.instructor.submissions.empty') }}
            </div>
        @endforelse
    </div>
@endsection
