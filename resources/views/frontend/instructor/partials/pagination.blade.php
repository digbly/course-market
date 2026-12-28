@if ($paginator->hasPages())
    @php
        $summaryText = str_replace(
            ['{{from}}', '{{to}}', '{{total}}'],
            [(string) $paginator->firstItem(), (string) $paginator->lastItem(), (string) $paginator->total()],
            __('common.pagination.summary')
        );
    @endphp
    <nav class="mt-6 flex items-center justify-between gap-3 text-sm" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="rounded-xl border border-slate-200 px-3 py-2 text-slate-400">←</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-slate-700 transition hover:border-indigo-300 hover:text-indigo-600">←</a>
        @endif

        <span class="text-xs text-slate-500">{{ $summaryText }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-slate-700 transition hover:border-indigo-300 hover:text-indigo-600">→</a>
        @else
            <span class="rounded-xl border border-slate-200 px-3 py-2 text-slate-400">→</span>
        @endif
    </nav>
@endif
