@php
    /** @var \Modules\Lms\Models\Category $category */
    $name = $category->displayName();
    $slug = ($category->translated()?->slug ?? "");
    $url = \App\Support\Lms\PublicRoute::url('categories.show', ['slug' => $slug], 'categories/'.$slug);
    $icon = \App\Support\ThemeMedia::asset(\App\Support\ThemeMedia::categoryIcon($slug));
    $mediaImage = lms_media_url($category->image_media_id, null);
    $count = $category->published_courses_count ?? $category->courses_count ?? null;
    $description = $category->displayDescription();
@endphp

<a href="{{ $url }}" class="group flex h-full flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-900/[0.03] transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lg hover:shadow-brand-900/[0.07]">
    <div class="flex items-center gap-3">
        @if ($mediaImage)
            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-brand-50">
                <img src="{{ $mediaImage }}" alt="{{ $name }}" class="h-full w-full object-cover" loading="lazy">
            </span>
        @else
            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-brand-50 to-accent-50 ring-1 ring-brand-100">
                <img src="{{ $icon }}" alt="" class="h-9 w-9" loading="lazy">
            </span>
        @endif
        <div class="min-w-0">
            <h3 class="truncate text-base font-bold tracking-tight text-slate-900 group-hover:text-brand-700">{{ $name }}</h3>
            @if ($count !== null)
                <p class="text-xs font-medium text-slate-500">{{ __('frontend.category_courses_count', ['count' => (int) $count]) }}</p>
            @endif
        </div>
        <span class="ml-auto inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-400 transition-colors group-hover:bg-brand-600 group-hover:text-white">
            @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
        </span>
    </div>

    @if ($description)
        <p class="mt-3 line-clamp-2 text-sm leading-6 text-slate-500">{{ $description }}</p>
    @endif
</a>
