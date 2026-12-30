@php
    $categories = $post['categories'] ?? [];
    $date = ! empty($post['created_at'])
        ? \Illuminate\Support\Carbon::parse($post['created_at'])->format('M j, Y')
        : '';
@endphp
<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/[0.03] transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lg hover:shadow-brand-900/[0.07]">
    <div class="flex flex-1 flex-col p-5">
        @if (count($categories) > 0)
            <div class="mb-3 flex flex-wrap gap-1.5">
                @foreach ($categories as $category)
                    <a href="{{ $category['url'] ?? '#' }}" class="chip bg-brand-50 text-brand-700 hover:bg-brand-100">{{ $category['name'] }}</a>
                @endforeach
            </div>
        @endif

        <h2 class="text-lg font-bold leading-snug tracking-tight text-slate-900">
            <a href="{{ $post['url'] ?? '#' }}" class="inline-block py-1 transition-colors hover:text-brand-700">{{ $post['title'] }}</a>
        </h2>

        @if (! empty($post['description']))
            <p class="mt-2 line-clamp-3 flex-1 text-sm leading-6 text-slate-500">{{ $post['description'] }}</p>
        @endif

        <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-4 text-xs text-slate-500">
            <span class="inline-flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-accent-500 text-[10px] font-bold text-white">
                    {{ mb_strtoupper(mb_substr((string) ($post['author_name'] ?? $siteName ?? 'A'), 0, 1)) }}
                </span>
                <span class="font-medium">{{ $post['author_name'] ?? '' }}</span>
            </span>
            <span class="inline-flex items-center gap-1">
                @include('frontend.components.icon', ['name' => 'calendar', 'class' => 'h-3.5 w-3.5 text-slate-400'])
                {{ $date }}
            </span>
        </div>
    </div>
</article>
