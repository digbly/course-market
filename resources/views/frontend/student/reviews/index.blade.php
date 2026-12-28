@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.reviews.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.reviews.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.reviews.title') }}</p>
            </div>
            <a href="{{ lms_route('student.wishlist.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                {{ __('lms_engagement.wishlist.title') }}
            </a>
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

        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.reviews.reviewable_title') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.reviews.reviewable_empty') }}</p>
            </div>

            @forelse ($reviewableCourses as $course)
                <form method="POST" action="{{ lms_route('student.reviews.store') }}" class="space-y-4 rounded-xl border border-slate-200 p-4">
                    @csrf
                    <input type="hidden" name="course_id" value="{{ $course->getKey() }}">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $course->displayName() }}</p>
                        @if ($course->displayShortDescription())
                            <p class="mt-1 text-sm text-slate-500">{{ $course->displayShortDescription() }}</p>
                        @endif
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="rating-{{ $course->getKey() }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.reviews.rating_label') }}</label>
                            <select id="rating-{{ $course->getKey() }}" name="rating" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                @foreach ([5, 4, 3, 2, 1] as $score)
                                    <option value="{{ $score }}" @selected((int) old('rating', 5) === $score)>{{ __('lms_engagement.reviews.rating_'.$score) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="title-{{ $course->getKey() }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.reviews.title_label') }} <span class="normal-case text-slate-400">({{ __('lms_engagement.common.optional') }})</span></label>
                            <input id="title-{{ $course->getKey() }}" name="title" type="text" value="{{ old('title') }}" maxlength="255" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        </div>
                    </div>

                    <div>
                        <label for="comment-{{ $course->getKey() }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.reviews.comment') }} <span class="normal-case text-slate-400">({{ __('lms_engagement.common.optional') }})</span></label>
                        <textarea id="comment-{{ $course->getKey() }}" name="comment" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('comment') }}</textarea>
                    </div>

                    <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        {{ __('lms_engagement.reviews.submit') }}
                    </button>
                </form>
            @empty
                <p class="text-sm text-slate-500">{{ __('lms_engagement.reviews.no_courses') }}</p>
            @endforelse
        </section>

        <section class="space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.reviews.title') }}</h2>

            @forelse ($reviews as $review)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $review->course?->displayName() ?? '—' }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span>{{ __('lms_engagement.reviews.rating_out', ['rating' => $review->rating]) }}</span>
                                @php
                                    $statusKey = 'lms_engagement.reviews.statuses.'.$review->status;
                                @endphp
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">
                                    {{ \Illuminate\Support\Facades\Lang::has($statusKey) ? __($statusKey) : $review->status }}
                                </span>
                                @if ($review->is_verified)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 font-medium text-emerald-700">{{ __('lms_engagement.reviews.verified') }}</span>
                                @endif
                                <span>{{ $review->created_at?->format('Y-m-d') }}</span>
                            </div>
                        </div>
                        <form method="POST" action="{{ lms_route('student.reviews.destroy', $review) }}" onsubmit="return confirm(@js(__('lms_engagement.common.delete_confirm')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100">
                                {{ __('lms_engagement.reviews.delete_review') }}
                            </button>
                        </form>
                    </div>

                    @if ($review->title)
                        <h3 class="mt-3 text-base font-semibold text-slate-900">{{ $review->title }}</h3>
                    @endif
                    @if ($review->comment)
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $review->comment }}</p>
                    @endif

                    @if ($review->instructor_reply)
                        <div class="mt-4 rounded-xl border border-indigo-100 bg-indigo-50/60 p-3 text-sm">
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">{{ __('lms_engagement.reviews.instructor_reply') }}</p>
                            <p class="mt-1 whitespace-pre-line text-slate-700">{{ $review->instructor_reply }}</p>
                            @if ($review->replied_at)
                                <p class="mt-1 text-xs text-slate-500">{{ __('lms_engagement.reviews.replied_at') }}: {{ $review->replied_at->format('Y-m-d H:i') }}</p>
                            @endif
                        </div>
                    @endif

                    <details class="mt-4">
                        <summary class="cursor-pointer text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms_engagement.reviews.edit_review') }}</summary>
                        <form method="POST" action="{{ lms_route('student.reviews.update', $review) }}" class="mt-4 space-y-4 border-t border-slate-100 pt-4">
                            @csrf
                            @method('PUT')
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="edit-rating-{{ $review->getKey() }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.reviews.rating_label') }}</label>
                                    <select id="edit-rating-{{ $review->getKey() }}" name="rating" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                        @foreach ([5, 4, 3, 2, 1] as $score)
                                            <option value="{{ $score }}" @selected($review->rating === $score)>{{ __('lms_engagement.reviews.rating_'.$score) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="edit-title-{{ $review->getKey() }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.reviews.title_label') }}</label>
                                    <input id="edit-title-{{ $review->getKey() }}" name="title" type="text" value="{{ $review->title }}" maxlength="255" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                </div>
                            </div>
                            <div>
                                <label for="edit-comment-{{ $review->getKey() }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.reviews.comment') }}</label>
                                <textarea id="edit-comment-{{ $review->getKey() }}" name="comment" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ $review->comment }}</textarea>
                            </div>
                            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-500">
                                {{ __('lms_engagement.reviews.update') }}
                            </button>
                        </form>
                    </details>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    {{ __('lms_engagement.reviews.empty') }}
                </div>
            @endforelse

            @include('frontend.components.pagination', ['paginator' => $reviews])
        </section>
    </div>
@endsection
