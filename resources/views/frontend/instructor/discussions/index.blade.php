@extends('frontend.portal-layout', ['portalArea' => 'instructor', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.instructor_discussions.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.instructor_discussions.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.instructor_discussions.title') }}</p>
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

        <form method="GET" action="{{ lms_route('instructor.discussions.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="min-w-[12rem]">
                <label for="discussion-course" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_discussions.course') }}</label>
                <select id="discussion-course" name="course" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">{{ __('lms_engagement.instructor_discussions.all') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->getKey() }}" @selected($filters['course'] === (string) $course->getKey())>{{ $course->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[14rem] flex-1">
                <label for="discussion-q" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_discussions.search_placeholder') }}</label>
                <input id="discussion-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="{{ __('lms_engagement.instructor_discussions.search_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                {{ __('lms_engagement.instructor_discussions.submit') }}
            </button>
        </form>

        <section class="space-y-4">
            @forelse ($discussions as $discussion)
                <article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ $discussion->course?->displayName() ?? '—' }}</span>
                                @if ($discussion->is_pinned)
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 font-medium text-amber-700">{{ __('lms_engagement.instructor_discussions.pinned') }}</span>
                                @endif
                                @if ($discussion->is_locked)
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ __('lms_engagement.instructor_discussions.locked') }}</span>
                                @endif
                                <span>{{ __('lms_engagement.instructor_discussions.started') }}: {{ $discussion->user?->name ?? '—' }} · {{ $discussion->created_at?->format('Y-m-d H:i') }}</span>
                            </div>
                            <h2 class="mt-2 text-lg font-semibold text-slate-900">{{ $discussion->title }}</h2>
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $discussion->body }}</p>
                        </div>
                        <span class="text-xs text-slate-500">{{ __('lms_engagement.instructor_discussions.replies') }}: {{ $discussion->replies_count }}</span>
                    </div>

                    <div class="space-y-3 border-t border-slate-100 pt-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.instructor_discussions.latest_replies') }}</h3>
                        @forelse ($discussion->replies as $reply)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-3">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    <span class="font-medium text-slate-700">{{ $reply->user?->name ?? '—' }}</span>
                                    <span>{{ $reply->created_at?->format('Y-m-d H:i') }}</span>
                                </div>
                                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $reply->body }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('lms_engagement.instructor_discussions.no_replies') }}</p>
                        @endforelse

                        @if (! $discussion->is_locked)
                            <form method="POST" action="{{ lms_route('instructor.discussions.reply', $discussion) }}" class="space-y-2 pt-2">
                                @csrf
                                <label for="instructor-reply-{{ $discussion->getKey() }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_discussions.reply_body') }}</label>
                                <textarea id="instructor-reply-{{ $discussion->getKey() }}" name="body" rows="2" required minlength="2" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"></textarea>
                                <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-medium text-white hover:bg-indigo-500">
                                    {{ __('lms_engagement.instructor_discussions.submit_reply') }}
                                </button>
                            </form>
                        @else
                            <p class="text-sm text-slate-500">{{ __('lms_engagement.discussions.locked_notice') }}</p>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    {{ __('lms_engagement.instructor_discussions.empty') }}
                </div>
            @endforelse

            @include('frontend.components.pagination', ['paginator' => $discussions])
        </section>
    </div>
@endsection
