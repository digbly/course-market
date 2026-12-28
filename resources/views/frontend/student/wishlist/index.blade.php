@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.wishlist.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.wishlist.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.wishlist.title') }}</p>
            </div>
            @if (\Illuminate\Support\Facades\Route::has('frontend.courses.index') || \Illuminate\Support\Facades\Route::has('frontend.locale.courses.index'))
                <a href="{{ lms_route('courses.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    {{ __('lms_engagement.wishlist.browse_courses') }}
                </a>
            @endif
        </div>

        @if ($wishlists->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                {{ __('lms_engagement.wishlist.empty') }}
            </div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($wishlists as $wishlist)
                    @php
                        $course = $wishlist->course;
                        $hasCourseRoute = \Illuminate\Support\Facades\Route::has('frontend.courses.show') || \Illuminate\Support\Facades\Route::has('frontend.locale.courses.show');
                        $courseUrl = $course && $hasCourseRoute ? lms_route('courses.show', ['slug' => $course->displaySlug()]) : null;
                    @endphp
                    <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @if ($course?->thumbnailUrl())
                            <img src="{{ $course->thumbnailUrl() }}" alt="{{ $course->displayName() }}" class="h-40 w-full object-cover">
                        @else
                            <div class="flex h-40 w-full items-center justify-center bg-gradient-to-br from-indigo-500 to-violet-500 text-sm font-semibold text-white">
                                {{ $course?->displayName() ?? '—' }}
                            </div>
                        @endif
                        <div class="flex flex-1 flex-col gap-3 p-5">
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">
                                    @if ($courseUrl)
                                        <a href="{{ $courseUrl }}" class="hover:text-indigo-600">{{ $course->displayName() }}</a>
                                    @else
                                        {{ $course?->displayName() ?? '—' }}
                                    @endif
                                </h2>
                                @if ($course?->displayShortDescription())
                                    <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $course->displayShortDescription() }}</p>
                                @endif
                            </div>
                            <div class="mt-auto flex items-center justify-between gap-3 pt-2">
                                <span class="text-sm font-semibold text-slate-900">
                                    @if ($course?->isFree())
                                        {{ __('lms.common.free') }}
                                    @else
                                        {{ lms_money($course?->effectivePrice() ?? 0) }}
                                    @endif
                                </span>
                                @if ($course)
                                    <form method="POST" action="{{ lms_route('student.wishlist.toggle', $course) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100">
                                            {{ __('lms_engagement.wishlist.remove') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @include('frontend.components.pagination', ['paginator' => $wishlists])
        @endif
    </div>
@endsection
