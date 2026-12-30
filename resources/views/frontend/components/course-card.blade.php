@php
    /** @var \Modules\Lms\Models\Course $course */
    $slug = $course->displaySlug();
    $name = $course->displayName();
    $url = \App\Support\Lms\PublicRoute::url('courses.show', ['slug' => $slug], 'courses/'.$slug);
    $thumbnail = $course->thumbnailUrl(\App\Support\ThemeMedia::coursePlaceholder($slug));
    $category = $course->relationLoaded('category') ? $course->category : null;
    $instructor = $course->relationLoaded('instructor') ? $course->instructor : null;
    $profile = $course->relationLoaded('instructorProfile') ? $course->instructorProfile : null;
    $isFree = $course->isFree();
    $effective = $course->effectivePrice();
    $list = $course->listPrice();
    $discount = $course->discountPercent();
    $levelLabel = __('frontend.level_'.$course->level);
    $instructorName = $profile?->displayName() ?: $instructor?->name;
    $instructorUrl = $profile && $profile->isApproved()
        ? \App\Support\Lms\PublicRoute::url('instructors.show', ['slug' => $profile->slug], 'instructors/'.$profile->slug)
        : null;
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
            @if ($discount > 0)
                <span class="chip bg-rose-500 text-white shadow-sm">{{ __('frontend.discount_off', ['percent' => $discount]) }}</span>
            @endif
            @if ($isFree)
                <span class="chip bg-emerald-500 text-white shadow-sm">{{ __('frontend.free') }}</span>
            @endif
        </span>
    </a>

    <div class="flex flex-1 flex-col p-5">
        <div class="mb-2 flex flex-wrap items-center gap-2 text-xs">
            @if ($category)
                <a href="{{ \App\Support\Lms\PublicRoute::url('categories.show', ['slug' => ($category->translated()?->slug ?? "")], 'categories/'.($category->translated()?->slug ?? "")) }}" class="chip bg-brand-50 text-brand-700 hover:bg-brand-100">
                    {{ $category->displayName() }}
                </a>
            @endif
            <span class="chip bg-slate-100 text-slate-600">{{ $levelLabel }}</span>
        </div>

        <h3 class="text-base font-bold leading-snug tracking-tight text-slate-900">
            <a href="{{ $url }}" class="inline-block py-1 transition-colors hover:text-brand-700">{{ $name }}</a>
        </h3>

        @if ($course->displayShortDescription())
            <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-500">{{ $course->displayShortDescription() }}</p>
        @endif

        @if ($instructorName)
            <div class="mt-3 flex items-center gap-2 text-xs text-slate-500">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-accent-500 text-[10px] font-bold text-white">
                    {{ mb_strtoupper(mb_substr($instructorName, 0, 1)) }}
                </span>
                @if ($instructorUrl)
                    <a href="{{ $instructorUrl }}" class="inline-block max-w-full truncate py-1 font-medium text-slate-600 hover:text-brand-700">{{ $instructorName }}</a>
                @else
                    <span class="truncate font-medium text-slate-600">{{ $instructorName }}</span>
                @endif
            </div>
        @endif

        <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
            <span class="inline-flex items-center gap-1">
                @include('frontend.components.icon', ['name' => 'clock', 'class' => 'h-3.5 w-3.5 text-slate-400'])
                {{ lms_duration((int) $course->duration_minutes) }}
            </span>
            <span class="inline-flex items-center gap-1">
                @include('frontend.components.icon', ['name' => 'users', 'class' => 'h-3.5 w-3.5 text-slate-400'])
                {{ number_format((int) $course->enrollment_count) }} {{ __('frontend.students') }}
            </span>
            @if ((float) $course->rating_avg > 0)
                <span class="inline-flex items-center gap-1">
                    @include('frontend.components.icon', ['name' => 'star', 'class' => 'h-3.5 w-3.5 text-amber-400'])
                    {{ number_format((float) $course->rating_avg, 1) }}
                    <span class="text-slate-400">({{ (int) $course->rating_count }})</span>
                </span>
            @endif
        </div>

        <div class="mt-4 flex items-end justify-between gap-3 border-t border-slate-100 pt-4">
            <div class="flex flex-wrap items-baseline gap-2">
                @if ($isFree)
                    <span class="text-base font-extrabold text-emerald-600">{{ __('frontend.free') }}</span>
                @else
                    <span class="text-base font-extrabold text-slate-900">{{ lms_money($effective) }}</span>
                    @if ($list > $effective)
                        <span class="text-xs font-medium text-slate-400 line-through"><span class="sr-only">{{ __('frontend.original_price') }}: </span>{{ lms_money($list) }}</span>
                    @endif
                @endif
            </div>
            <a href="{{ $url }}" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 transition-colors group-hover:bg-brand-600 group-hover:text-white" aria-label="{{ $name }}">
                @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
            </a>
        </div>
    </div>
</article>
