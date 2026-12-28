@php
    $parentId = $parentId ?? null;
    $compact = $compact ?? false;
    $submitLabel = $submitLabel ?? __('frontend.submit_comment');
    $user = auth('web')->user();
    $oldContent = (string) old('parent_id', '') === (string) ($parentId ?? '') ? old('content', '') : '';
@endphp
<form action="{{ home_url('posts/'.$postId.'/comments', app()->getLocale()) }}" method="POST" class="space-y-4">
    @csrf

    @if ($parentId !== null && $parentId !== '')
        <input type="hidden" name="parent_id" value="{{ $parentId }}">
    @endif

    <div class="{{ $compact ? 'grid gap-3' : 'grid gap-4 sm:grid-cols-2' }}">
        <div>
            <label for="comment-name-{{ $parentId ?? 'root' }}" class="field-label">{{ __('frontend.name') }}</label>
            <input
                id="comment-name-{{ $parentId ?? 'root' }}"
                type="text"
                name="name"
                value="{{ old('name', $user?->name ?? '') }}"
                autocomplete="name"
                required
                class="input-field"
            >
            @if (isset($errors) && $errors->has('name'))
                <p class="mt-1 text-xs font-medium text-rose-600">{{ $errors->first('name') }}</p>
            @endif
        </div>

        <div>
            <label for="comment-email-{{ $parentId ?? 'root' }}" class="field-label">{{ __('frontend.email') }}</label>
            <input
                id="comment-email-{{ $parentId ?? 'root' }}"
                type="email"
                name="email"
                value="{{ old('email', $user?->email ?? '') }}"
                autocomplete="email"
                required
                class="input-field"
            >
            @if (isset($errors) && $errors->has('email'))
                <p class="mt-1 text-xs font-medium text-rose-600">{{ $errors->first('email') }}</p>
            @endif
        </div>
    </div>

    <div>
        <label for="comment-content-{{ $parentId ?? 'root' }}" class="field-label">{{ __('frontend.content') }}</label>
        <textarea
            id="comment-content-{{ $parentId ?? 'root' }}"
            name="content"
            rows="{{ $compact ? 3 : 4 }}"
            required
            class="input-field"
        >{{ $oldContent }}</textarea>
        @if (isset($errors) && $errors->has('content'))
            <p class="mt-1 text-xs font-medium text-rose-600">{{ $errors->first('content') }}</p>
        @endif
    </div>

    <button type="submit" class="btn-primary">
        {{ $submitLabel }}
    </button>
</form>
