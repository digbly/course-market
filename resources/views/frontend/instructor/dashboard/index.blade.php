@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_catalog.instructor.dashboard.title'))

@section('content')
    <div class="space-y-6 pb-10">
        @include('frontend.instructor.partials.flash')

        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    {{ __('lms_catalog.instructor.dashboard.welcome', ['name' => auth()->user()?->name ?? '']) }}
                </h1>
                <p class="mt-1 text-sm text-slate-600">{{ __('lms_catalog.instructor.dashboard.subtitle') }}</p>
            </div>
            @if ($profile)
                @include('frontend.instructor.partials.status-badge', ['status' => $profile->status, 'domain' => 'instructor'])
            @endif
        </header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.dashboard.stats.courses') }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $totalCourses }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.dashboard.stats.students') }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $studentsCount }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.dashboard.stats.revenue') }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ lms_money($revenue) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.dashboard.stats.pending') }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $pendingCount }}</p>
            </div>
        </section>

        <section class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.dashboard.recent_courses.title') }}</h2>
                        <a href="{{ lms_route('instructor.courses.index') }}" class="text-xs font-medium text-indigo-600 hover:underline">{{ __('lms_catalog.instructor.dashboard.recent_courses.view_all') }}</a>
                    </div>

                    @if ($recentCourses->isEmpty())
                        <p class="text-sm text-slate-500">{{ __('lms_catalog.instructor.dashboard.recent_courses.empty') }}</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($recentCourses as $course)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <a href="{{ lms_route('instructor.courses.edit', $course) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-indigo-600">{{ $course->displayName() }}</a>
                                        <p class="text-xs text-slate-500">{{ lms_money($course->effectivePrice()) }}</p>
                                    </div>
                                    @include('frontend.instructor.partials.status-badge', ['status' => $course->status, 'domain' => 'course'])
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.dashboard.pending_moderation.title') }}</h2>
                    @if ($pendingCourses->isEmpty())
                        <p class="text-sm text-slate-500">{{ __('lms_catalog.instructor.dashboard.pending_moderation.empty') }}</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($pendingCourses as $course)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <a href="{{ lms_route('instructor.courses.edit', $course) }}" class="min-w-0 truncate text-sm font-semibold text-slate-900 hover:text-indigo-600">{{ $course->displayName() }}</a>
                                    <div class="flex items-center gap-2">
                                        @if ($course->status === 'changes_requested')
                                            <span class="text-xs text-amber-700">{{ __('lms_catalog.instructor.dashboard.pending_moderation.changes') }}</span>
                                        @endif
                                        @include('frontend.instructor.partials.status-badge', ['status' => $course->status, 'domain' => 'course'])
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="space-y-6">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.dashboard.quick_actions.title') }}</h2>
                    <div class="flex flex-col gap-2">
                        <a href="{{ lms_route('instructor.courses.create') }}" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-indigo-700">{{ __('lms_catalog.instructor.dashboard.quick_actions.create_course') }}</a>
                        <a href="{{ lms_route('instructor.courses.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.dashboard.quick_actions.courses') }}</a>
                        <a href="{{ lms_route('instructor.media.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.dashboard.quick_actions.media') }}</a>
                        <a href="{{ lms_route('instructor.profile.edit') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.dashboard.quick_actions.profile') }}</a>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.dashboard.breakdown.title') }}</h2>
                    @if ($statusCounts === [])
                        <p class="text-sm text-slate-500">{{ __('lms_catalog.instructor.dashboard.breakdown.empty') }}</p>
                    @else
                        <ul class="space-y-2 text-sm">
                            @foreach ($statusCounts as $statusKey => $count)
                                <li class="flex items-center justify-between gap-3">
                                    @include('frontend.instructor.partials.status-badge', ['status' => $statusKey, 'domain' => 'course'])
                                    <span class="font-semibold text-slate-900">{{ $count }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.dashboard.upcoming_live.title') }}</h2>
                    @if ($upcomingLive->isEmpty())
                        <p class="text-sm text-slate-500">{{ __('lms_catalog.instructor.dashboard.upcoming_live.empty') }}</p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($upcomingLive as $session)
                                <li class="rounded-xl border border-slate-200 p-3">
                                    <p class="text-sm font-semibold text-slate-900">{{ $session->title }}</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ __('lms_catalog.instructor.dashboard.upcoming_live.starts_at') }}: {{ $session->starts_at?->format('Y-m-d H:i') }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection
