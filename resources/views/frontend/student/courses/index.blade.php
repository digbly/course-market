@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', __('lms_learning.student.courses.title'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.student.courses.title') }}</h1>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @php
            $tabs = [
                '' => ['label' => __('lms_learning.student.courses.all'), 'count' => $counts['all']],
                'active' => ['label' => __('lms_learning.student.courses.active'), 'count' => $counts['active']],
                'completed' => ['label' => __('lms_learning.student.courses.completed'), 'count' => $counts['completed']],
                'expired' => ['label' => __('lms_learning.student.courses.expired'), 'count' => $counts['expired']],
            ];
        @endphp
        @foreach ($tabs as $key => $tab)
            <a
                href="{{ lms_route('student.courses.index', array_filter(['status' => $key, 'search' => $search])) }}"
                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-medium {{ $status === $key ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}"
            >
                {{ $tab['label'] }}
                <span class="rounded-full px-1.5 text-xs {{ $status === $key ? 'bg-white/20' : 'bg-slate-100' }}">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-5 flex flex-wrap items-center gap-3">
        @if ($status !== '')
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <input
            type="search"
            name="search"
            value="{{ $search }}"
            placeholder="{{ __('lms_learning.student.courses.search_placeholder') }}"
            class="min-w-[220px] flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900"
        >
        <button type="submit" class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-800 hover:bg-slate-200">{{ __('lms.common.search') }}</button>
    </form>

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">
            {{ __('lms_learning.student.courses.empty') }}
        </div>
    @else
        <div class="space-y-4">
            @foreach ($items as $item)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-slate-900">{{ $item['course']?->displayName() ?? '—' }}</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ __('lms_learning.student.courses.enrolled_on', ['date' => $item['enrollment']->granted_at?->format('Y-m-d') ?? '—']) }} ·
                                @if ($item['enrollment']->expires_at)
                                    {{ __('lms_learning.student.courses.expires_on', ['date' => $item['enrollment']->expires_at->format('Y-m-d')]) }}
                                @else
                                    {{ __('lms_learning.student.courses.no_expiry') }}
                                @endif
                            </p>
                            <div class="mt-3 flex items-center gap-2">
                                <div class="h-2 w-40 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, max(0, $item['progress_percent'])) }}%"></div>
                                </div>
                                <span class="text-xs font-medium text-slate-600">{{ __('lms_learning.student.dashboard.progress', ['percent' => number_format($item['progress_percent'], 0)]) }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ __('lms_learning.student.courses.lessons') }}: {{ $item['lessons_completed'] }}@if ($item['lessons_required'] !== null)/{{ $item['lessons_required'] }}@endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($item['expired'])
                                <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">{{ __('lms_learning.student.courses.expired') }}</span>
                            @elseif ($item['completed'])
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">{{ __('lms_learning.student.courses.completed') }}</span>
                            @else
                                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">{{ __('lms_learning.student.courses.active') }}</span>
                            @endif

                            @if ($item['learn_url'] && ! $item['expired'])
                                <a href="{{ $item['learn_url'] }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.student.courses.resume') }}</a>
                            @endif
                            <a href="{{ lms_route('student.courses.show', ['course' => $item['enrollment']->course_id]) }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_learning.student.courses.overview') }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $enrollments->links() }}</div>
    @endif
@endsection
