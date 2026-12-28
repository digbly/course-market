@php
    $data = $data ?? [];
    $title = $data['title'] ?? __('frontend.block_features_title');
    $description = $data['description'] ?? __('frontend.block_features_description');
    $items = $data['items'] ?? [];
@endphp

<section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white px-6 py-10 shadow-sm shadow-slate-900/[0.03] sm:px-10">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ __('frontend.page_block_features') }}</p>
        <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $title }}</h2>
        @if ($description)
            <p class="mt-2 text-sm leading-6 text-slate-500 sm:text-base">{{ $description }}</p>
        @endif
    </div>

    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($items as $item)
            <div class="rounded-2xl border border-slate-100 bg-surface/70 p-5">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-accent-500 text-white shadow-sm shadow-brand-500/25">
                    @include('frontend.components.icon', ['name' => $item['icon'] ?? 'sparkles', 'class' => 'h-5 w-5'])
                </span>
                <h3 class="mt-3.5 text-sm font-bold text-slate-900">{{ $item['title'] ?? '' }}</h3>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ $item['description'] ?? '' }}</p>
            </div>
        @endforeach
    </div>
</section>
