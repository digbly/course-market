@php
    $data = $data ?? [];
    $title = $data['title'] ?? __('frontend.block_instructors_title');
    $description = $data['description'] ?? __('frontend.block_instructors_description');
    $instructors = $data['instructors'] ?? collect();
    $stats = $data['stats'] ?? [];
@endphp

<section class="space-y-6">
    @include('frontend.components.section-heading', [
        'sectionEyebrow' => __('frontend.instructors'),
        'sectionTitle' => $title,
        'sectionDescription' => $description,
        'sectionActionUrl' => \App\Support\Lms\PublicRoute::url('instructors.index', [], 'instructors'),
        'sectionActionLabel' => __('frontend.block_view_all_instructors'),
    ])

    @if (count($instructors) === 0)
        <div class="card-surface flex flex-col items-center justify-center px-6 py-12 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                @include('frontend.components.icon', ['name' => 'users', 'class' => 'h-7 w-7'])
            </span>
            <h3 class="mt-4 text-base font-bold text-slate-900">{{ __('frontend.block_empty_instructors_title') }}</h3>
            <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.block_empty_instructors_description') }}</p>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($instructors as $instructor)
                @include('frontend.components.instructor-card', [
                    'instructor' => $instructor,
                    'stats' => $stats[(string) $instructor->user_id] ?? [],
                ])
            @endforeach
        </div>
    @endif
</section>
