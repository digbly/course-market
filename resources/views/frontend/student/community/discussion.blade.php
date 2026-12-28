@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', $discussion->title)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            @if ($discussion->course)
                <a href="{{ lms_route('student.discussions.index', $discussion->course) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                    ← {{ __('lms_engagement.discussions.back_to_course') }}
                </a>
            @else
                <span class="text-sm text-slate-500">{{ __('lms_engagement.discussions.heading') }}</span>
            @endif
            @if ($discussion->course)
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $discussion->course->displayName() }}</span>
            @endif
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

        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                @if ($discussion->is_pinned)
                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">{{ __('lms_engagement.discussions.pinned') }}</span>
                @endif
                @if ($discussion->is_locked)
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ __('lms_engagement.discussions.locked') }}</span>
                @endif
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $discussion->title }}</h1>
            <p class="mt-1 text-xs text-slate-500">
                {{ __('lms_engagement.discussions.started_by') }}: {{ $discussion->user?->name ?? '—' }} · {{ $discussion->created_at?->format('Y-m-d H:i') }}
            </p>
            <p class="mt-4 whitespace-pre-line text-sm text-slate-700">{{ $discussion->body }}</p>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ lms_route('student.community.reaction.toggle') }}">
                    @csrf
                    <input type="hidden" name="reactable_type" value="discussion">
                    <input type="hidden" name="reactable_id" value="{{ $discussion->getKey() }}">
                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('lms_engagement.common.like') }} ({{ $discussion->reactions_count }})
                    </button>
                </form>

                <form method="POST" action="{{ lms_route('student.community.follow.toggle') }}">
                    @csrf
                    <input type="hidden" name="followable_type" value="discussion">
                    <input type="hidden" name="followable_id" value="{{ $discussion->getKey() }}">
                    <button type="submit" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        {{ $isFollowing ? __('lms_engagement.discussions.unfollow') : __('lms_engagement.discussions.follow') }}
                    </button>
                </form>

                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_engagement.discussions.report_title') }}</summary>
                    <form method="POST" action="{{ lms_route('student.community.report') }}" class="mt-2 space-y-2 rounded-xl border border-slate-200 bg-white p-3">
                        @csrf
                        <input type="hidden" name="reportable_type" value="discussion">
                        <input type="hidden" name="reportable_id" value="{{ $discussion->getKey() }}">
                        <label class="block text-xs font-semibold text-slate-600" for="discussion-report-reason">{{ __('lms_engagement.discussions.report_reason') }}</label>
                        <textarea id="discussion-report-reason" name="reason" rows="2" required minlength="3" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800"></textarea>
                        <button type="submit" class="rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-slate-700">{{ __('lms_engagement.discussions.submit_report') }}</button>
                    </form>
                </details>
            </div>
        </article>

        <section class="space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.discussions.replies') }} ({{ $replies->count() }})</h2>

            @php $roots = $replies->filter(fn ($reply) => $reply->parent_id === null); @endphp

            @forelse ($roots as $reply)
                @include('frontend.student.community.partials.reply', ['reply' => $reply, 'replies' => $replies, 'discussion' => $discussion])
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                    {{ __('lms_engagement.discussions.no_replies') }}
                </div>
            @endforelse
        </section>

        <section id="reply-form" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @if ($canReply)
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.discussions.reply') }}</h2>
                <form method="POST" action="{{ lms_route('student.discussions.reply', $discussion) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="reply-parent" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.discussions.parent_reply') }}</label>
                        <select id="reply-parent" name="parent_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <option value="">{{ __('lms_engagement.discussions.no_parent') }}</option>
                            @foreach ($replies as $reply)
                                <option value="{{ $reply->getKey() }}" @selected((string) old('parent_id', $parentId) === (string) $reply->getKey())>
                                    {{ $reply->user?->name ?? '—' }} — {{ \Illuminate\Support\Str::limit($reply->body, 60) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="reply-body" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.discussions.reply_body') }}</label>
                        <textarea id="reply-body" name="body" rows="3" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('body') }}</textarea>
                    </div>
                    <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                        {{ __('lms_engagement.discussions.submit_reply') }}
                    </button>
                </form>
            @else
                <p class="text-sm font-medium text-slate-600">{{ __('lms_engagement.discussions.locked_notice') }}</p>
            @endif
        </section>
    </div>
@endsection
