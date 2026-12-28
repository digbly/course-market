@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.discussions.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ __('lms_engagement.discussions.title') }}</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $course->displayName() }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.discussions.heading') }}</p>
            </div>
            <a href="{{ lms_route('student.qa.index', $course) }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                {{ __('lms_engagement.qa.title') }}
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

        <form method="GET" action="{{ lms_route('student.discussions.index', $course) }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="min-w-[14rem] flex-1">
                <label for="discussion-search" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.discussions.search') }}</label>
                <input id="discussion-search" name="q" type="search" value="{{ $search }}" placeholder="{{ __('lms_engagement.discussions.search_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                {{ __('lms_engagement.discussions.search') }}
            </button>
            @if ($search !== '')
                <a href="{{ lms_route('student.discussions.index', $course) }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    {{ __('lms_engagement.common.reset') }}
                </a>
            @endif
        </form>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.discussions.new_discussion') }}</h2>
            <form method="POST" action="{{ lms_route('student.discussions.store', $course) }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="discussion-title" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.discussions.discussion_title') }}</label>
                    <input id="discussion-title" name="title" type="text" value="{{ old('title') }}" required maxlength="255" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
                <div>
                    <label for="discussion-body" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.discussions.body') }}</label>
                    <textarea id="discussion-body" name="body" rows="3" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('body') }}</textarea>
                </div>
                <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                    {{ __('lms_engagement.discussions.submit_discussion') }}
                </button>
            </form>
        </section>

        <section class="space-y-4">
            @forelse ($discussions as $discussion)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($discussion->is_pinned)
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">{{ __('lms_engagement.discussions.pinned') }}</span>
                                @endif
                                @if ($discussion->is_locked)
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ __('lms_engagement.discussions.locked') }}</span>
                                @endif
                            </div>
                            <h2 class="mt-2 text-lg font-semibold text-slate-900">
                                <a href="{{ lms_route('student.discussions.show', $discussion) }}" class="hover:text-indigo-600">{{ $discussion->title }}</a>
                            </h2>
                            <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($discussion->body, 180) }}</p>
                            <p class="mt-2 text-xs text-slate-500">
                                {{ __('lms_engagement.discussions.started_by') }}: {{ $discussion->user?->name ?? '—' }} · {{ $discussion->created_at?->format('Y-m-d H:i') }}
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <div class="flex flex-wrap items-center justify-end gap-2 text-xs text-slate-500">
                                <span>{{ __('lms_engagement.discussions.replies_count', ['count' => $discussion->replies_count]) }}</span>
                                <span>{{ __('lms_engagement.discussions.reactions_count', ['count' => $discussion->reactions_count]) }}</span>
                            </div>
                            <a href="{{ lms_route('student.discussions.show', $discussion) }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-500">
                                {{ __('lms_engagement.discussions.open_discussion') }}
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    {{ __('lms_engagement.discussions.no_discussions') }}
                </div>
            @endforelse

            @include('frontend.components.pagination', ['paginator' => $discussions])
        </section>
    </div>
@endsection
