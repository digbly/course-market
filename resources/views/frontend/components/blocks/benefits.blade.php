@php
    $data = $data ?? [];
    $title = $data['title'] ?? __('frontend.block_benefits_title');
    $description = $data['description'] ?? __('frontend.block_benefits_description');
    $items = $data['items'] ?? [];
@endphp

<section class="space-y-6">
    @include('frontend.components.section-heading', [
        'sectionEyebrow' => __('frontend.page_block_benefits'),
        'sectionTitle' => $title,
        'sectionDescription' => $description,
        'sectionAlign' => 'center',
    ])

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($items as $item)
            <div class="card-surface flex h-full flex-col p-6 transition-shadow hover:shadow-md hover:shadow-brand-900/[0.06]">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    @include('frontend.components.icon', ['name' => $item['icon'] ?? 'check', 'class' => 'h-5 w-5'])
                </span>
                <h3 class="mt-4 text-base font-bold tracking-tight text-slate-900">{{ $item['title'] ?? '' }}</h3>
                <p class="mt-1.5 text-sm leading-6 text-slate-500">{{ $item['description'] ?? '' }}</p>
            </div>
        @endforeach
    </div>
</section>
