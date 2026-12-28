@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', __('lms_learning.student.dashboard.title'))

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.student.dashboard.title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('lms_learning.student.dashboard.welcome', ['name' => auth()->user()->name ?? '']) }}</p>
        </div>
        <a href="{{ lms_route('student.courses.index') }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
            {{ __('lms_learning.student.dashboard.browse_courses') }}
        </a>
    </div>

    <section class="mb-8">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('lms_learning.student.dashboard.my_courses') }}</h2>
            <a href="{{ lms_route('student.courses.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms_learning.student.dashboard.view_all') }}</a>
        </div>

        @if (count($courses) === 0)
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center text-sm text-slate-500">
                {{ __('lms_learning.student.dashboard.no_courses') }}
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach (array_slice($courses, 0, 6) as $item)
                    <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-base font-semibold text-slate-900">{{ $item['course']->displayName() }}</h3>
                            @if ($item['completed'])
                                <span class="inline-flex shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">{{ __('lms_learning.student.dashboard.completed_badge') }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.student.dashboard.lessons_completed', ['completed' => $item['lessons_completed'], 'total' => $item['lessons_required']]) }}</p>
                        <div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, max(0, $item['progress_percent'])) }}%"></div>
                        </div>
                        <p class="mt-1.5 text-xs font-medium text-slate-600">{{ __('lms_learning.student.dashboard.progress', ['percent' => number_format($item['progress_percent'], 0)]) }}</p>
                        <div class="mt-4 flex items-center gap-3">
                            @if ($item['continue_url'])
                                <a href="{{ $item['continue_url'] }}" class="inline-flex flex-1 items-center justify-center rounded-xl bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.student.dashboard.continue') }}</a>
                            @endif
                            <a href="{{ lms_route('student.courses.show', ['course' => $item['course']->id]) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_learning.student.dashboard.view_course') }}</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.dashboard.upcoming_live') }}</h2>
            @forelse ($upcomingLive as $session)
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-3 last:border-0 last:pb-0">
                    <div>
                        <p class="font-medium text-slate-900">{{ $session->title }}</p>
                        <p class="text-xs text-slate-500">{{ $session->course?->displayName() ?? '' }} · {{ $session->starts_at?->format('Y-m-d H:i') }}</p>
                    </div>
                    <a href="{{ lms_route('student.live.show', ['session' => $session->id]) }}" class="shrink-0 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_learning.student.dashboard.join_live') }}</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.dashboard.no_live') }}</p>
            @endforelse
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.dashboard.assignments_due') }}</h2>
            @forelse ($upcomingAssignments as $assignment)
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-3 last:border-0 last:pb-0">
                    <div>
                        <p class="font-medium text-slate-900">{{ $assignment->title }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $assignment->course?->displayName() ?? '' }} ·
                            @if ($assignment->due_at)
                                {{ __('lms_learning.student.dashboard.due', ['date' => $assignment->due_at->format('Y-m-d H:i')]) }}
                            @else
                                {{ __('lms_learning.student.dashboard.no_due') }}
                            @endif
                        </p>
                    </div>
                    <a href="{{ lms_route('student.assignments.show', ['assignment' => $assignment->id]) }}" class="shrink-0 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_learning.student.assignments.submit') }}</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.dashboard.no_assignments') }}</p>
            @endforelse
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.dashboard.quizzes_to_take') }}</h2>
            @forelse ($quizzes as $quiz)
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-3 last:border-0 last:pb-0">
                    <div>
                        <p class="font-medium text-slate-900">{{ $quiz->title }}</p>
                        <p class="text-xs text-slate-500">{{ $quiz->course?->displayName() ?? '' }}</p>
                    </div>
                    <a href="{{ lms_route('student.quizzes.show', ['quiz' => $quiz->id]) }}" class="shrink-0 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_learning.student.quizzes.start') }}</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.dashboard.no_quizzes') }}</p>
            @endforelse
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.dashboard.certificates') }}</h2>
            @forelse ($certificates as $certificate)
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-3 last:border-0 last:pb-0">
                    <div>
                        <p class="font-medium text-slate-900">{{ $certificate->course?->displayName() ?? '—' }}</p>
                        <p class="text-xs text-slate-500">{{ $certificate->certificate_number }} · {{ $certificate->issued_at?->format('Y-m-d') }}</p>
                    </div>
                    <a href="{{ lms_route('student.certificates.download', ['certificate' => $certificate->id]) }}" class="shrink-0 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_learning.student.certificates.download') }}</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.dashboard.no_certificates') }}</p>
            @endforelse
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.dashboard.notifications') }}</h2>
            @forelse ($notifications as $notification)
                <div class="border-b border-slate-100 py-3 last:border-0 last:pb-0">
                    <p class="text-sm font-medium text-slate-900">{{ $notification->title }}</p>
                    @if ($notification->body)
                        <p class="text-xs text-slate-500">{{ $notification->body }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.dashboard.no_notifications') }}</p>
            @endforelse
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.dashboard.recommended') }}</h2>
            @forelse ($recommended as $course)
                @php $publicUrl = \Modules\Lms\Services\Learning\LearningLinks::route('courses.show', ['slug' => $course->displaySlug()]); @endphp
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-3 last:border-0 last:pb-0">
                    <div>
                        <p class="font-medium text-slate-900">{{ $course->displayName() }}</p>
                        <p class="text-xs text-slate-500">{{ $course->category?->displayName() ?? '' }} · {{ lms_money($course->effectivePrice()) }}</p>
                    </div>
                    @if ($publicUrl)
                        <a href="{{ $publicUrl }}" class="shrink-0 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ __('lms.common.view') }}</a>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms_learning.student.dashboard.no_recommended') }}</p>
            @endforelse
        </section>
    </div>
@endsection
