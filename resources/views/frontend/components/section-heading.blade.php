@php
    $eyebrow = $eyebrow ?? null;
    $title = $title ?? '';
    $description = $description ?? null;
    $align = $align ?? 'left';
    $actionUrl = $actionUrl ?? null;
    $actionLabel = $actionLabel ?? null;
@endphp

<div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between {{ $align === 'center' ? 'text-center sm:flex-col sm:items-center' : '' }}">
    <div class="{{ $align === 'center' ? 'mx-auto max-w-2xl' : 'max-w-2xl' }}">
        @if (! empty($eyebrow))
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ $eyebrow }}</p>
        @endif
        @if ($title !== '')
            <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $title }}</h2>
        @endif
        @if (! empty($description))
            <p class="mt-2 text-sm leading-6 text-slate-500 sm:text-base">{{ $description }}</p>
        @endif
    </div>

    @if ($actionUrl && $actionLabel)
        <a href="{{ $actionUrl }}" class="inline-flex shrink-0 items-center gap-1.5 text-sm font-semibold text-brand-600 transition-colors hover:text-brand-700">
            <span>{{ $actionLabel }}</span>
            @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
        </a>
    @endif
</div>
