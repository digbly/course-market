@php
    $editUrl = $editUrl ?? null;
    $deleteUrl = $deleteUrl ?? null;
@endphp
<div class="flex items-center justify-end gap-1">
    @if ($editUrl)
        <a
            href="{{ $editUrl }}"
            aria-label="{{ __('lms.common.edit') }}"
            title="{{ __('lms.common.edit') }}"
            class="rounded-lg p-2 text-indigo-500 transition-colors hover:bg-indigo-500/10 hover:text-indigo-600 dark:text-indigo-400"
        >
            <i data-lucide="pencil" class="h-4 w-4"></i>
        </a>
    @endif

    @if ($deleteUrl)
        <form method="POST" action="{{ $deleteUrl }}" onsubmit="return confirm(@js(__('lms.common.confirm')))">
            @csrf
            @method('DELETE')
            <button
                type="submit"
                aria-label="{{ __('lms.common.delete') }}"
                title="{{ __('lms.common.delete') }}"
                class="rounded-lg p-2 text-rose-500 transition-colors hover:bg-rose-500/10 hover:text-rose-600 dark:text-rose-400"
            >
                <i data-lucide="trash-2" class="h-4 w-4"></i>
            </button>
        </form>
    @endif
</div>
