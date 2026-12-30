@php
    $data = $data ?? [];
    $title = filled($data['title'] ?? null) ? $data['title'] : __('frontend.block_bundles_title');
    $description = filled($data['description'] ?? null) ? $data['description'] : __('frontend.block_bundles_description');
    $bundles = $data['bundles'] ?? collect();
    $url = $data['url'] ?? \App\Support\Lms\PublicRoute::url('bundles.index', [], 'bundles');
    $urlLabel = $data['url_label'] ?? __('frontend.block_view_all_bundles');
@endphp

<section class="space-y-6">
    @include('frontend.components.section-heading', [
        'sectionEyebrow' => __('frontend.bundles'),
        'sectionTitle' => $title,
        'sectionDescription' => $description,
        'sectionActionUrl' => $url,
        'sectionActionLabel' => $urlLabel,
    ])

    @if (count($bundles) === 0)
        <div class="card-surface flex flex-col items-center justify-center px-6 py-12 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-7 w-7'])
            </span>
            <h3 class="mt-4 text-base font-bold text-slate-900">{{ __('frontend.block_empty_bundles_title') }}</h3>
            <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.block_empty_bundles_description') }}</p>
            <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-primary mt-5">{{ __('frontend.bundles_browse_courses') }}</a>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($bundles as $bundle)
                @include('frontend.components.bundle-card', ['bundle' => $bundle])
            @endforeach
        </div>
    @endif
</section>
