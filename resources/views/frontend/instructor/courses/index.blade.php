@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_catalog.instructor.courses.title'))

@section('content')
    <div class="space-y-6 pb-10">
        @include('frontend.instructor.partials.flash')

        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ __('lms_catalog.instructor.courses.title') }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __('lms_catalog.instructor.courses.subtitle') }}</p>
            </div>
            <a href="{{ lms_route('instructor.courses.create') }}" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                {{ __('lms_catalog.instructor.courses.actions.create') }}
            </a>
        </header>

        <form method="GET" action="{{ lms_route('instructor.courses.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[220px] flex-1">
                <label for="courses-search" class="sr-only">{{ __('lms.common.search') }}</label>
                <input id="courses-search" type="search" name="search" value="{{ $search }}" placeholder="{{ __('lms_catalog.instructor.courses.search_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
            </div>
            <button type="submit" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms.common.search') }}</button>
        </form>

        @if ($courses->isEmpty())
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm text-slate-500">{{ __('lms_catalog.instructor.courses.empty') }}</p>
                <a href="{{ lms_route('instructor.courses.create') }}" class="mt-4 inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('lms_catalog.instructor.courses.actions.create') }}</a>
            </div>
        @else
            <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">{{ __('lms_catalog.instructor.courses.table.course') }}</th>
                                <th class="px-5 py-3">{{ __('lms_catalog.instructor.courses.table.status') }}</th>
                                <th class="px-5 py-3">{{ __('lms_catalog.instructor.courses.table.price') }}</th>
                                <th class="px-5 py-3">{{ __('lms_catalog.instructor.courses.table.lessons') }}</th>
                                <th class="px-5 py-3">{{ __('lms_catalog.instructor.courses.table.students') }}</th>
                                <th class="px-5 py-3">{{ __('lms_catalog.instructor.courses.table.rating') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('lms_catalog.instructor.courses.table.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($courses as $course)
                                @php
                                    $submittable = in_array($course->status, ['draft', 'changes_requested', 'rejected'], true);
                                    $deletable = in_array($course->status, ['draft', 'changes_requested', 'rejected', 'archived'], true);
                                @endphp
                                <tr>
                                    <td class="px-5 py-4">
                                        <a href="{{ lms_route('instructor.courses.edit', $course) }}" class="font-semibold text-slate-900 hover:text-indigo-600">{{ $course->displayName() }}</a>
                                        <p class="text-xs text-slate-500">{{ $course->category?->displayName() ?? '—' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        @include('frontend.instructor.partials.status-badge', ['status' => $course->status, 'domain' => 'course'])
                                    </td>
                                    <td class="px-5 py-4 text-slate-700">{{ lms_money($course->effectivePrice()) }}</td>
                                    <td class="px-5 py-4 text-slate-700">{{ $course->lessons_count }} / {{ $course->chapters_count }}</td>
                                    <td class="px-5 py-4 text-slate-700">{{ $course->enrollment_count }}</td>
                                    <td class="px-5 py-4 text-slate-700">{{ number_format((float) $course->rating_avg, 1) }} ({{ $course->rating_count }})</td>
                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <a href="{{ lms_route('instructor.courses.edit', $course) }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.courses.actions.edit') }}</a>
                                            <a href="{{ lms_route('instructor.courses.curriculum', $course) }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.courses.actions.curriculum') }}</a>
                                            <a href="{{ lms_route('instructor.courses.preview', $course) }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.courses.actions.preview') }}</a>
                                            @if ($submittable)
                                                <form method="POST" action="{{ lms_route('instructor.courses.submit', $course) }}" onsubmit="return confirm(@js(__('lms_catalog.instructor.courses.submit.confirm')))">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700">{{ __('lms_catalog.instructor.courses.actions.submit') }}</button>
                                                </form>
                                            @endif
                                            @if ($deletable)
                                                <form method="POST" action="{{ lms_route('instructor.courses.destroy', $course) }}" onsubmit="return confirm(@js(__('lms.common.confirm')))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50">{{ __('lms_catalog.instructor.courses.actions.delete') }}</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @include('frontend.instructor.partials.pagination', ['paginator' => $courses])
        @endif
    </div>
@endsection
