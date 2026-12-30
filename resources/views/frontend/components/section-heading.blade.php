@php
    // Use section-prefixed variable names so a parent view's $description or
    // $title can never leak into this shared heading partial.
    $sectionEyebrow = $sectionEyebrow ?? null;
    $sectionTitle = $sectionTitle ?? '';
    $sectionDescription = $sectionDescription ?? null;
    $sectionAlign = $sectionAlign ?? 'left';
    $sectionActionUrl = $sectionActionUrl ?? null;
    $sectionActionLabel = $sectionActionLabel ?? null;
@endphp

<div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between {{ $sectionAlign === 'center' ? 'text-center sm:flex-col sm:items-center' : '' }}">
    <div class="{{ $sectionAlign === 'center' ? 'mx-auto max-w-2xl' : 'max-w-2xl' }}">
        @if (! empty($sectionEyebrow))
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ $sectionEyebrow }}</p>
        @endif
        @if ($sectionTitle !== '')
            <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $sectionTitle }}</h2>
        @endif
        @if (! empty($sectionDescription))
            <p class="mt-2 text-sm leading-6 text-slate-500 sm:text-base">{{ $sectionDescription }}</p>
        @endif
    </div>

    @if ($sectionActionUrl && $sectionActionLabel)
        <a href="{{ $sectionActionUrl }}" class="inline-flex min-h-6 shrink-0 items-center gap-1.5 text-sm font-semibold text-brand-600 transition-colors hover:text-brand-700">
            <span>{{ $sectionActionLabel }}</span>
            @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
        </a>
    @endif
</div>
