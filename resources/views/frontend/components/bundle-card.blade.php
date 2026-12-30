@php
    /** @var \Modules\Lms\Models\Bundle $bundle */
    $slug = $bundle->displaySlug();
    $name = $bundle->displayName();
    $url = \App\Support\Lms\PublicRoute::url('bundles.show', ['slug' => $slug], 'bundles/'.$slug);
    $thumbnail = $bundle->thumbnailUrl(\App\Support\ThemeMedia::asset('bundle-placeholder.svg'));
    $price = max(0, (int) $bundle->price);
    $compareAt = (int) ($bundle->compare_at_price ?? 0);
    $savingsPercent = $bundle->savingsPercent();
    $savingsAmount = $compareAt > $price ? $compareAt - $price : 0;
    $courses = $bundle->relationLoaded('courses') ? $bundle->courses : collect();
    $coursesCount = $bundle->relationLoaded('courses')
        ? $courses->count()
        : (int) ($bundle->published_courses_count ?? 0);
    $includedNames = $courses->take(3)->map(fn ($course) => $course->displayName())->filter()->values();
    $description = $bundle->displayDescription();
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/[0.03] transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lg hover:shadow-brand-900/[0.07]">
    <a href="{{ $url }}" class="relative block aspect-[16/10] overflow-hidden bg-brand-50" tabindex="-1" aria-hidden="true">
        <img
            src="{{ $thumbnail }}"
            alt="{{ $name }}"
            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
            loading="lazy"
        >
        <span class="absolute left-3 top-3 flex flex-wrap gap-1.5">
            @if ($savingsPercent > 0)
                <span class="chip bg-rose-500 text-white shadow-sm">{{ __('frontend.bundles_savings_badge', ['percent' => $savingsPercent]) }}</span>
            @endif
            @if ($price === 0)
                <span class="chip bg-emerald-500 text-white shadow-sm">{{ __('frontend.free') }}</span>
            @endif
        </span>
    </a>

    <div class="flex flex-1 flex-col p-5">
        <div class="mb-2 flex flex-wrap items-center gap-2 text-xs">
            <span class="chip bg-brand-50 text-brand-700">
                @include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-3.5 w-3.5'])
                {{ trans_choice('frontend.bundles_course_count', $coursesCount) }}
            </span>
            @if ($savingsAmount > 0)
                <span class="chip bg-emerald-50 text-emerald-700">{{ __('frontend.bundles_savings', ['amount' => lms_money($savingsAmount)]) }}</span>
            @endif
        </div>

        <h3 class="text-base font-bold leading-snug tracking-tight text-slate-900">
            <a href="{{ $url }}" class="inline-block py-1 transition-colors hover:text-brand-700">{{ $name }}</a>
        </h3>

        @if ($description)
            <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-500">{{ $description }}</p>
        @endif

        @if ($includedNames->isNotEmpty())
            <p class="mt-3 line-clamp-1 text-xs text-slate-500">
                <span class="font-semibold text-slate-600">{{ __('frontend.bundles_included_short') }}</span>
                {{ $includedNames->implode(' · ') }}
            </p>
        @endif

        <div class="mt-4 flex items-end justify-between gap-3 border-t border-slate-100 pt-4">
            <div class="flex flex-wrap items-baseline gap-2">
                @if ($price === 0)
                    <span class="text-base font-extrabold text-emerald-600">{{ __('frontend.free') }}</span>
                @else
                    <span class="text-base font-extrabold text-slate-900">{{ lms_money($price) }}</span>
                    @if ($compareAt > $price)
                        <span class="text-xs font-medium text-slate-400 line-through"><span class="sr-only">{{ __('frontend.original_price') }}: </span>{{ lms_money($compareAt) }}</span>
                    @endif
                @endif
            </div>
            <a href="{{ $url }}" class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-xl bg-brand-50 px-3 text-xs font-semibold text-brand-700 transition-colors group-hover:bg-brand-600 group-hover:text-white" aria-label="{{ __('frontend.bundles_view') }}: {{ $name }}">
                <span>{{ __('frontend.bundles_view') }}</span>
                @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-3.5 w-3.5'])
            </a>
        </div>
    </div>
</article>
