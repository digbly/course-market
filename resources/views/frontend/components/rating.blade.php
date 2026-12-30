@php
    $rating = (float) ($rating ?? 0);
    $count = $count ?? null;
    $showValue = $showValue ?? true;
    $sizeClass = $sizeClass ?? 'h-3.5 w-3.5';
@endphp

<span class="inline-flex items-center gap-1">
    <span class="sr-only">{{ __('frontend.rating_label', ['rating' => number_format($rating, 1)]) }}</span>
    <span class="inline-flex items-center gap-0.5 text-amber-400" aria-hidden="true">
        @for ($i = 1; $i <= 5; $i++)
            <svg class="{{ $sizeClass }}" viewBox="0 0 24 24" fill="{{ $i <= round($rating) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5-4.8-4.6 6.6-.9z" />
            </svg>
        @endfor
    </span>
    @if ($showValue)
        <span class="text-xs font-bold text-slate-800" aria-hidden="true">{{ number_format($rating, 1) }}</span>
    @endif
    @if ($count !== null)
        <span class="text-xs text-slate-500">({{ (int) $count }})</span>
    @endif
</span>
