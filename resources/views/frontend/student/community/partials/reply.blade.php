@php
    $children = $replies->filter(fn ($item) => (string) $item->parent_id === (string) $reply->getKey());
@endphp
<div id="reply-{{ $reply->getKey() }}" class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/40 p-4">
    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
        <span class="font-medium text-slate-700">{{ $reply->user?->name ?? '—' }}</span>
        <span>{{ $reply->created_at?->format('Y-m-d H:i') }}</span>
    </div>
    <p class="whitespace-pre-line text-sm text-slate-700">{{ $reply->body }}</p>

    <div class="flex flex-wrap items-center gap-2">
        <form method="POST" action="{{ lms_route('student.community.reaction.toggle') }}">
            @csrf
            <input type="hidden" name="reactable_type" value="reply">
            <input type="hidden" name="reactable_id" value="{{ $reply->getKey() }}">
            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                {{ __('lms_engagement.common.like') }} ({{ $reply->reactions_count }})
            </button>
        </form>

        <a href="{{ lms_route('student.discussions.show', $discussion) }}?parent={{ $reply->getKey() }}#reply-form" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
            {{ __('lms_engagement.common.reply') }}
        </a>

        <details class="relative">
            <summary class="cursor-pointer list-none rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_engagement.common.report') }}</summary>
            <form method="POST" action="{{ lms_route('student.community.report') }}" class="mt-2 space-y-2 rounded-xl border border-slate-200 bg-white p-3">
                @csrf
                <input type="hidden" name="reportable_type" value="reply">
                <input type="hidden" name="reportable_id" value="{{ $reply->getKey() }}">
                <label class="block text-xs font-semibold text-slate-600" for="reply-report-{{ $reply->getKey() }}">{{ __('lms_engagement.discussions.report_reason') }}</label>
                <textarea id="reply-report-{{ $reply->getKey() }}" name="reason" rows="2" required minlength="3" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800"></textarea>
                <button type="submit" class="rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-slate-700">{{ __('lms_engagement.discussions.submit_report') }}</button>
            </form>
        </details>
    </div>

    @foreach ($children as $child)
        <div class="pl-4 sm:pl-6">
            @include('frontend.student.community.partials.reply', ['reply' => $child, 'replies' => $replies, 'discussion' => $discussion])
        </div>
    @endforeach
</div>
