@extends('frontend.portal-layout', ['portalArea' => 'instructor', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.instructor_reviews.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.instructor_reviews.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.instructor_reviews.title') }}</p>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ lms_route('instructor.reviews.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="min-w-[12rem]">
                <label for="review-course" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_reviews.course') }}</label>
                <select id="review-course" name="course" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">{{ __('lms_engagement.common.all') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->getKey() }}" @selected($filters['course'] === (string) $course->getKey())>{{ $course->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[8rem]">
                <label for="review-rating" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_reviews.rating') }}</label>
                <select id="review-rating" name="rating" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">{{ __('lms_engagement.instructor_reviews.all_ratings') }}</option>
                    @foreach ([5, 4, 3, 2, 1] as $score)
                        <option value="{{ $score }}" @selected($filters['rating'] === $score)>{{ $score }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[10rem]">
                <label for="review-status" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_reviews.status') }}</label>
                <select id="review-status" name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">{{ __('lms_engagement.instructor_reviews.all_statuses') }}</option>
                    @foreach (['pending', 'approved', 'rejected', 'hidden'] as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('lms_engagement.reviews.statuses.'.$status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[12rem] flex-1">
                <label for="review-q" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_reviews.search_placeholder') }}</label>
                <input id="review-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="{{ __('lms_engagement.instructor_reviews.search_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                {{ __('lms_engagement.instructor_reviews.submit') }}
            </button>
        </form>

        <section class="space-y-4">
            @forelse ($reviews as $review)
                <article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ $review->course?->displayName() ?? '—' }}</span>
                                <span class="font-medium text-slate-700">{{ __('lms_engagement.instructor_reviews.rating') }}: {{ $review->rating }} / 5</span>
                                <span>{{ __('lms_engagement.instructor_reviews.student') }}: {{ $review->user?->name ?? '—' }}</span>
                                <span>{{ $review->created_at?->format('Y-m-d H:i') }}</span>
                            </div>
                            @if ($review->title)
                                <h2 class="mt-2 text-base font-semibold text-slate-900">{{ $review->title }}</h2>
                            @endif
                            @if ($review->comment)
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $review->comment }}</p>
                            @endif
                        </div>
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                            {{ __('lms_engagement.reviews.statuses.'.$review->status) }}
                        </span>
                    </div>

                    @if ($review->instructor_reply)
                        <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-3 text-sm">
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">{{ __('lms_engagement.instructor_reviews.existing_reply') }}</p>
                            <p class="mt-1 whitespace-pre-line text-slate-700">{{ $review->instructor_reply }}</p>
                            @if ($review->replied_at)
                                <p class="mt-1 text-xs text-slate-500">{{ __('lms_engagement.instructor_reviews.replied_at') }}: {{ $review->replied_at->format('Y-m-d H:i') }}</p>
                            @endif
                        </div>
                    @endif

                    <form method="POST" action="{{ lms_route('instructor.reviews.reply', $review) }}" class="space-y-2 border-t border-slate-100 pt-4">
                        @csrf
                        <label for="instructor-reply-{{ $review->getKey() }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_reviews.reply_label') }}</label>
                        <textarea id="instructor-reply-{{ $review->getKey() }}" name="instructor_reply" rows="2" required minlength="2" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ $review->instructor_reply }}</textarea>
                        <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-medium text-white hover:bg-indigo-500">
                            {{ __('lms_engagement.instructor_reviews.submit_reply') }}
                        </button>
                    </form>

                    <details class="relative">
                        <summary class="cursor-pointer text-xs font-medium text-slate-600 hover:text-slate-900">{{ __('lms_engagement.instructor_reviews.report') }}</summary>
                        <form method="POST" action="{{ lms_route('instructor.reviews.report', $review) }}" class="mt-2 space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3">
                            @csrf
                            <label for="review-report-{{ $review->getKey() }}" class="block text-xs font-semibold text-slate-600">{{ __('lms_engagement.instructor_reviews.report_reason') }}</label>
                            <textarea id="review-report-{{ $review->getKey() }}" name="reason" rows="2" required minlength="3" placeholder="{{ __('lms_engagement.instructor_reviews.reported_reason_placeholder') }}" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800"></textarea>
                            <button type="submit" class="rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-slate-700">
                                {{ __('lms_engagement.instructor_reviews.submit_report') }}
                            </button>
                        </form>
                    </details>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    {{ __('lms_engagement.instructor_reviews.empty') }}
                </div>
            @endforelse

            @include('frontend.components.pagination', ['paginator' => $reviews])
        </section>
    </div>
@endsection
