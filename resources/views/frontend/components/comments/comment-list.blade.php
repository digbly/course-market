@php
    $comments = $comments ?? [];
    $postId = $postId ?? null;
@endphp
@if (count($comments) === 0)
    <p class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-8 text-center text-sm text-slate-500">{{ __('frontend.no_comments') }}</p>
@else
    <ul class="space-y-6">
        @foreach ($comments as $comment)
            @include('frontend.components.comments.comment-item', ['postId' => $postId, 'comment' => $comment])
        @endforeach
    </ul>
@endif
