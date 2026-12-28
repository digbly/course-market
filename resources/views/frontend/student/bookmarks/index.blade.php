@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', __('lms_learning.student.bookmarks.title'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_learning.student.bookmarks.title') }}</h1>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    @forelse ($bookmarks as $bookmark)
        <div class="mb-3 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $bookmark->course?->displayName() ?? '' }}</p>
                <h2 class="mt-1 text-base font-semibold text-slate-900">{{ $bookmark->lesson?->displayTitle() ?? '—' }}</h2>
                <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.student.learn.'.$bookmark->lesson?->type) }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($bookmark->course && $bookmark->lesson)
                    <a href="{{ lms_route('student.learn', ['course' => $bookmark->course_id, 'lesson' => $bookmark->lesson_id]) }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                        {{ __('lms_learning.student.bookmarks.open') }}
                    </a>
                    <form method="POST" action="{{ lms_route('student.bookmarks.toggle', ['lesson' => $bookmark->lesson_id]) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            {{ __('lms_learning.student.bookmarks.remove') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">
            {{ __('lms_learning.student.bookmarks.empty') }}
        </div>
    @endforelse

    <div class="mt-4">{{ $bookmarks->links() }}</div>
@endsection
