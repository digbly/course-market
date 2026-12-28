@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_learning.instructor.reports.title'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.instructor.reports.title') }}</h1>
    </div>

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <div>
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.reports.from') }}</label>
            <input type="date" name="from" value="{{ $from }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.reports.to') }}</label>
            <input type="date" name="to" value="{{ $to }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
        </div>
        <button type="submit" class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-800 hover:bg-slate-200">{{ __('lms_learning.instructor.reports.apply') }}</button>
    </form>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.instructor.reports.courses') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $summary['courses'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.instructor.reports.enrollments') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $summary['enrollments'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.instructor.reports.completed') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $summary['completed'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.instructor.reports.completion_rate') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($summary['completion_rate'], 1) }}%</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.instructor.reports.average_rating') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($summary['average_rating'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.instructor.reports.revenue') }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ lms_money($summary['revenue']) }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.reports.course') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.reports.enrollments') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.reports.completed') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.reports.completion_rate') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.reports.average_rating') }}</th>
                        <th class="px-5 py-3">{{ __('lms_learning.instructor.reports.revenue') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr>
                            <td class="px-5 py-4 font-medium text-slate-900">{{ $row['course']->displayName() }}</td>
                            <td class="px-5 py-4">{{ $row['enrollments'] }}</td>
                            <td class="px-5 py-4">{{ $row['completed'] }}</td>
                            <td class="px-5 py-4">{{ number_format($row['completion_rate'], 1) }}%</td>
                            <td class="px-5 py-4">{{ number_format($row['rating'], 2) }}</td>
                            <td class="px-5 py-4">{{ lms_money($row['revenue']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-14 text-center text-sm text-slate-500">{{ __('lms_learning.instructor.reports.no_data') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
