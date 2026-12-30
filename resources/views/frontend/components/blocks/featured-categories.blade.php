@php
    $data = $data ?? [];
    $title = $data['title'] ?? __('frontend.block_categories_title');
    $description = $data['description'] ?? __('frontend.block_categories_description');
    $categories = $data['categories'] ?? collect();
@endphp

<section class="space-y-6">
    @include('frontend.components.section-heading', [
        'sectionEyebrow' => __('frontend.categories'),
        'sectionTitle' => $title,
        'sectionDescription' => $description,
        'sectionActionUrl' => \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses'),
        'sectionActionLabel' => __('frontend.block_view_all_courses'),
    ])

    @if (count($categories) === 0)
        <div class="card-surface flex flex-col items-center justify-center px-6 py-10 text-center">
            @include('frontend.components.icon', ['name' => 'folder', 'class' => 'h-8 w-8 text-brand-300'])
            <p class="mt-3 text-sm font-medium text-slate-600">{{ __('frontend.widget_no_categories') }}</p>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($categories as $category)
                @include('frontend.components.category-card', ['category' => $category])
            @endforeach
        </div>
    @endif
</section>
