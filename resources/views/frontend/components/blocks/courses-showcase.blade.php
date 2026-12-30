@php
    $data = $data ?? [];
    $title = $data['title'] ?? __('frontend.block_courses_featured_title');
    $description = $data['description'] ?? null;
    $courses = $data['courses'] ?? collect();
    $url = $data['url'] ?? \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses');
    $urlLabel = $data['url_label'] ?? __('frontend.block_view_all_courses');
@endphp

<section class="space-y-6">
    @include('frontend.components.section-heading', [
        'sectionEyebrow' => __('frontend.courses'),
        'sectionTitle' => $title,
        'sectionDescription' => $description,
        'sectionActionUrl' => $url,
        'sectionActionLabel' => $urlLabel,
    ])

    @if (count($courses) === 0)
        <div class="card-surface flex flex-col items-center justify-center px-6 py-12 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-7 w-7'])
            </span>
            <h3 class="mt-4 text-base font-bold text-slate-900">{{ __('frontend.block_empty_courses_title') }}</h3>
            <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.block_empty_courses_description') }}</p>
            <a href="{{ $url }}" class="btn-primary mt-5">{{ __('frontend.browse_categories') }}</a>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($courses as $course)
                @include('frontend.components.course-card', ['course' => $course])
            @endforeach
        </div>
    @endif
</section>
