<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>

    @if (! empty($createUrl))
        <x-ui.button :href="$createUrl" icon="plus">{{ $createLabel ?? __('lms.common.create') }}</x-ui.button>
    @endif
</div>
