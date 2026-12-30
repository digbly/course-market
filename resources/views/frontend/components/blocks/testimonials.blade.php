@php
    $data = $data ?? [];
    $title = $data['title'] ?? __('frontend.block_testimonials_title');
    $description = $data['description'] ?? __('frontend.block_testimonials_description');
    $items = $data['items'] ?? [];
@endphp

<section class="space-y-6">
    @include('frontend.components.section-heading', [
        'sectionEyebrow' => __('frontend.page_block_testimonials'),
        'sectionTitle' => $title,
        'sectionDescription' => $description,
        'sectionAlign' => 'center',
    ])

    <div class="grid gap-5 md:grid-cols-3">
        @foreach ($items as $item)
            <figure class="card-surface flex h-full flex-col p-6">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-amber-400" role="img" aria-label="{{ __('frontend.rating_label', ['rating' => $item['rating'] ?? 5]) }}">
                        <span class="inline-flex gap-0.5" aria-hidden="true">
                            @for ($i = 1; $i <= 5; $i++)
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="{{ $i <= (int) ($item['rating'] ?? 5) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5-4.8-4.6 6.6-.9z" />
                                </svg>
                            @endfor
                        </span>
                    </span>
                    @include('frontend.components.icon', ['name' => 'quote', 'class' => 'h-6 w-6 text-brand-200'])
                </div>
                <blockquote class="mt-4 flex-1 text-sm leading-7 text-slate-600">
                    &ldquo;{{ $item['quote'] ?? '' }}&rdquo;
                </blockquote>
                <figcaption class="mt-5 flex items-center gap-3 border-t border-slate-100 pt-4">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-accent-500 text-sm font-bold text-white">
                        {{ mb_strtoupper(mb_substr((string) ($item['name'] ?? 'L'), 0, 1)) }}
                    </span>
                    <span class="leading-tight">
                        <span class="block text-sm font-bold text-slate-900">{{ $item['name'] ?? '' }}</span>
                        <span class="block text-xs text-slate-500">{{ $item['role'] ?? '' }}</span>
                    </span>
                </figcaption>
            </figure>
        @endforeach
    </div>
</section>
