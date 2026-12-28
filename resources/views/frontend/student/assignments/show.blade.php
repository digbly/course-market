@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', $title)

@section('content')
    <div class="mb-4">
        <a href="{{ $backUrl ?? lms_route('student.assignments.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">← {{ __('lms_learning.student.assignments.title') }}</a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $assignment->title }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $assignment->course?->displayName() ?? '' }}</p>

                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.assignments.due_label') }}</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $assignment->due_at?->format('Y-m-d H:i') ?? __('lms_learning.student.assignments.no_due') }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.assignments.max_score') }}</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ __('lms_learning.student.assignments.max_score', ['score' => $assignment->max_score]) }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.assignments.allow_resubmit') }}</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $assignment->allow_resubmit ? __('lms.common.yes') : __('lms.common.no') }}</dd>
                    </div>
                </dl>

                @if ($assignment->description)
                    <div class="mt-4 whitespace-pre-line text-sm text-slate-700">{{ $assignment->description }}</div>
                @endif
            </div>

            @if ($latest)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900">{{ __('lms_learning.student.assignments.submission') }}</h2>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $latest->status === 'graded' ? 'bg-emerald-50 text-emerald-700' : ($latest->status === 'returned' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                            {{ __('lms_learning.status.assignment.'.$latest->status) }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.student.assignments.attempt_number', ['number' => $latest->attempt_number]) }} · {{ __('lms_learning.student.assignments.submitted_at', ['date' => $latest->submitted_at?->format('Y-m-d H:i') ?? '—']) }}</p>

                    @if ($latest->text_answer)
                        <p class="mt-3 whitespace-pre-line rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700">{{ $latest->text_answer }}</p>
                    @endif
                    @if ($latest->media)
                        <p class="mt-2 text-sm text-slate-600">{{ __('lms_learning.student.assignments.file_label') }}: {{ $latest->media->original_name ?? $latest->media->title }}</p>
                    @endif

                    @if ($latest->score !== null)
                        <p class="mt-3 text-sm font-semibold text-slate-900">{{ __('lms_learning.student.assignments.score') }}: {{ (float) $latest->score }} / {{ $assignment->max_score }}</p>
                    @endif
                    @if ($latest->feedback)
                        <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.assignments.feedback') }}</p>
                            <p class="whitespace-pre-line">{{ $latest->feedback }}</p>
                        </div>
                    @elseif ($latest->status === 'graded' || $latest->status === 'submitted' || $latest->status === 'under_review')
                        <p class="mt-2 text-xs text-slate-500">{{ __('lms_learning.student.assignments.grade_pending') }}</p>
                    @endif
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-base font-semibold text-slate-900">{{ $latest ? __('lms_learning.student.assignments.resubmit') : __('lms_learning.student.assignments.submit') }}</h2>

                @if ($canSubmit)
                    <form method="POST" action="{{ lms_route('student.assignments.submit', ['assignment' => $assignment->id]) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @if ($assignment->allow_text)
                            <div>
                                <label for="assignment-answer" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.student.assignments.answer_label') }}</label>
                                <textarea id="assignment-answer" name="text_answer" rows="6" placeholder="{{ __('lms_learning.student.assignments.answer_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">{{ old('text_answer') }}</textarea>
                            </div>
                        @endif
                        @if ($assignment->allow_file)
                            <div>
                                <label for="assignment-file" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.student.assignments.file_label') }}</label>
                                <input id="assignment-file" type="file" name="file" class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900">
                                <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.student.assignments.file_help') }}</p>
                            </div>
                        @endif
                        <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                            {{ $latest ? __('lms_learning.student.assignments.resubmit') : __('lms_learning.student.assignments.submit') }}
                        </button>
                    </form>
                @else
                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.assignments.cannot_submit') }}</p>
                @endif
            </div>
        </div>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.assignments.history') }}</h2>
            @forelse ($submissions as $submission)
                <div class="border-b border-slate-100 py-3 last:border-0 last:pb-0">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-medium text-slate-900">{{ __('lms_learning.student.assignments.attempt_number', ['number' => $submission->attempt_number]) }}</p>
                        <span class="text-xs font-medium {{ $submission->status === 'graded' ? 'text-emerald-600' : 'text-slate-500' }}">
                            {{ __('lms_learning.status.assignment.'.$submission->status) }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $submission->submitted_at?->format('Y-m-d H:i') }}</p>
                    @if ($submission->score !== null)
                        <p class="mt-0.5 text-xs text-slate-600">{{ __('lms_learning.student.assignments.score') }}: {{ (float) $submission->score }} / {{ $assignment->max_score }}</p>
                    @endif
                    @if ($submission->feedback)
                        <p class="mt-1 text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($submission->feedback, 120) }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.assignments.no_submissions') }}</p>
            @endforelse
        </aside>
    </div>
@endsection
