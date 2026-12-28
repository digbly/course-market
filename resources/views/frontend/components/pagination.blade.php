@php
    $paginator = $paginator ?? [];
    if ($paginator instanceof \Illuminate\Contracts\Pagination\Paginator) {
        $paginator = $paginator->toArray();
    }
    $links = $paginator['links'] ?? [];
    $lastPage = (int) ($paginator['last_page'] ?? 1);
@endphp

@if ($lastPage > 1)
    <nav aria-label="{{ __('frontend.pagination_label') }}" class="mt-10 flex flex-wrap items-center justify-center gap-1.5">
        @foreach ($links as $link)
            @if (! empty($link['url']))
                <a
                    href="{{ $link['url'] }}"
                    @if (! empty($link['active'])) aria-current="page" @endif
                    class="inline-flex min-w-9 items-center justify-center rounded-xl border px-3 py-2 text-sm font-semibold transition-colors {{ ! empty($link['active']) ? 'border-brand-600 bg-brand-600 text-white shadow-sm shadow-brand-600/20' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}"
                >{{ strip_tags(html_entity_decode($link['label'] ?? '', ENT_QUOTES | ENT_HTML5)) }}</a>
            @else
                <span class="inline-flex min-w-9 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-400">{{ strip_tags(html_entity_decode($link['label'] ?? '', ENT_QUOTES | ENT_HTML5)) }}</span>
            @endif
        @endforeach
    </nav>
@endif
