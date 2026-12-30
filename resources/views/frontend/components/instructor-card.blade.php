@php
    /** @var \Modules\Lms\Models\InstructorProfile $instructor */
    $stats = $stats ?? [];
    $name = $instructor->displayName();
    $avatar = $instructor->avatarUrl(\App\Support\ThemeMedia::asset('instructor-placeholder.svg'));
    $url = $instructor->isApproved()
        ? \App\Support\Lms\PublicRoute::url('instructors.show', ['slug' => $instructor->slug], 'instructors/'.$instructor->slug)
        : null;
    $coursesCount = (int) ($stats['courses'] ?? 0);
    $studentsCount = (int) ($stats['students'] ?? 0);
    $rating = (float) ($stats['rating'] ?? $instructor->rating_avg);
    $ratingCount = (int) ($stats['rating_count'] ?? $instructor->rating_count);
    $expertise = is_string($instructor->expertise) ? $instructor->expertise : '';
@endphp

<article class="group flex h-full flex-col items-center rounded-2xl border border-slate-200/80 bg-white p-6 text-center shadow-sm shadow-slate-900/[0.03] transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lg hover:shadow-brand-900/[0.07]">
    <div class="relative">
        <img
            src="{{ $avatar }}"
            alt="{{ __('frontend.instructor_avatar_alt') }}: {{ $name }}"
            class="h-20 w-20 rounded-2xl border-2 border-white object-cover shadow-md shadow-brand-900/10"
            loading="lazy"
        >
        @if ($instructor->isApproved())
            <span class="absolute -bottom-1.5 -right-1.5 inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-white ring-2 ring-white" title="{{ __('frontend.instructor_verified') }}">
                @include('frontend.components.icon', ['name' => 'check', 'class' => 'h-3.5 w-3.5'])
                <span class="sr-only">{{ __('frontend.instructor_verified') }}</span>
            </span>
        @endif
    </div>

    <h3 class="mt-4 text-base font-bold tracking-tight text-slate-900">
        @if ($url)
            <a href="{{ $url }}" class="inline-block py-1 hover:text-brand-700">{{ $name }}</a>
        @else
            {{ $name }}
        @endif
    </h3>

    @if ($instructor->headline)
        <p class="mt-1 line-clamp-2 text-sm leading-6 text-slate-500">{{ $instructor->headline }}</p>
    @endif

    @if ($expertise !== '')
        <p class="mt-2 line-clamp-2 text-xs font-medium text-brand-700">{{ $expertise }}</p>
    @endif

    <div class="mt-4 flex w-full items-center justify-center gap-4 border-t border-slate-100 pt-4 text-xs text-slate-500">
        <span class="flex flex-col items-center">
            <span class="text-sm font-bold text-slate-900">{{ $coursesCount }}</span>
            <span>{{ __('frontend.instructor_stats_courses') }}</span>
        </span>
        <span class="h-8 w-px bg-slate-100" aria-hidden="true"></span>
        <span class="flex flex-col items-center">
            <span class="text-sm font-bold text-slate-900">{{ number_format($studentsCount) }}</span>
            <span>{{ __('frontend.instructor_stats_students') }}</span>
        </span>
        <span class="h-8 w-px bg-slate-100" aria-hidden="true"></span>
        <span class="flex flex-col items-center">
            <span class="inline-flex items-center gap-1 text-sm font-bold text-slate-900">
                @include('frontend.components.icon', ['name' => 'star', 'class' => 'h-3.5 w-3.5 text-amber-400'])
                {{ number_format($rating, 1) }}
            </span>
            <span>{{ __('frontend.instructor_stats_rating') }} ({{ $ratingCount }})</span>
        </span>
    </div>

    @if ($url)
        <a href="{{ $url }}" class="mt-5 inline-flex min-h-6 items-center gap-1.5 text-sm font-semibold text-brand-600 hover:text-brand-700">
            {{ __('frontend.view_profile') }}
            @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
        </a>
    @endif
</article>
