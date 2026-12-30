@php
    $prefix = $prefix ?? 'filters';
    $action = $action ?? home_url('courses');
    $showCategory = $showCategory ?? true;
    $categories = $categories ?? collect();
    $levels = $levels ?? [];
    $languages = $languages ?? [];
    $clearUrl = $clearUrl ?? $action;
    $current = fn (string $key, string $default = '') => (string) request()->query($key, $default);
    $durationOptions = ['short', 'medium', 'long', 'extended'];
@endphp

<form action="{{ $action }}" method="get" class="space-y-5" role="search" aria-label="{{ __('frontend.filters') }}">
    <div>
        <label for="{{ $prefix }}-q" class="field-label">{{ __('frontend.filter_search') }}</label>
        <div class="relative">
            <input
                id="{{ $prefix }}-q"
                type="search"
                name="q"
                value="{{ $current('q') }}"
                placeholder="{{ __('frontend.filter_search_placeholder') }}"
                class="input-field pr-10"
            >
            <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400">
                @include('frontend.components.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
            </span>
        </div>
    </div>

    @if ($showCategory)
        <div>
            <label for="{{ $prefix }}-category" class="field-label">{{ __('frontend.filter_category') }}</label>
            <select id="{{ $prefix }}-category" name="category" class="input-field">
                <option value="">{{ __('frontend.all_categories') }}</option>
                @foreach ($categories as $cat)
                    @php
                        $value = ($cat->translated()?->slug ?? "") ?: (string) $cat->getKey();
                    @endphp
                    <option value="{{ $value }}" @selected($current('category') === $value)>{{ $cat->displayName() }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
        <div>
            <label for="{{ $prefix }}-level" class="field-label">{{ __('frontend.filter_level') }}</label>
            <select id="{{ $prefix }}-level" name="level" class="input-field">
                <option value="">{{ __('frontend.all_levels') }}</option>
                @foreach ($levels as $level)
                    <option value="{{ $level }}" @selected($current('level') === $level)>{{ __('frontend.level_'.$level) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="{{ $prefix }}-language" class="field-label">{{ __('frontend.filter_language') }}</label>
            <select id="{{ $prefix }}-language" name="language" class="input-field">
                <option value="">{{ __('frontend.all_languages') }}</option>
                @foreach ($languages as $language)
                    <option value="{{ $language }}" @selected($current('language') === $language)>{{ strtoupper($language) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div>
        <span class="field-label">{{ __('frontend.filter_price') }}</span>
        <div class="grid grid-cols-3 gap-1.5" role="group" aria-label="{{ __('frontend.filter_price') }}">
            @foreach (['' => __('frontend.filter_price_all'), 'free' => __('frontend.filter_price_free'), 'paid' => __('frontend.filter_price_paid')] as $value => $label)
                <label class="flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-2.5 py-2 text-xs font-semibold transition-colors {{ $current('price') === $value ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-200' }}">
                    <input type="radio" name="price" value="{{ $value }}" class="sr-only" @checked($current('price') === $value)>
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="{{ $prefix }}-min" class="field-label">{{ __('frontend.min_price') }}</label>
            <input id="{{ $prefix }}-min" type="number" name="min_price" min="0" step="0.01" value="{{ $current('min_price') }}" class="input-field" placeholder="0">
        </div>
        <div>
            <label for="{{ $prefix }}-max" class="field-label">{{ __('frontend.max_price') }}</label>
            <input id="{{ $prefix }}-max" type="number" name="max_price" min="0" step="0.01" value="{{ $current('max_price') }}" class="input-field" placeholder="100">
        </div>
    </div>

    <div>
        <label for="{{ $prefix }}-duration" class="field-label">{{ __('frontend.filter_duration') }}</label>
        <select id="{{ $prefix }}-duration" name="duration" class="input-field">
            <option value="">{{ __('frontend.filter_duration_all') }}</option>
            @foreach ($durationOptions as $duration)
                <option value="{{ $duration }}" @selected($current('duration') === $duration)>{{ __('frontend.filter_duration_'.$duration) }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <span class="field-label">{{ __('frontend.filter_rating') }}</span>
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('frontend.filter_rating') }}">
            @foreach (['' => __('frontend.filter_rating_any'), '4' => __('frontend.filter_rating_4'), '3' => __('frontend.filter_rating_3')] as $value => $label)
                <label class="flex cursor-pointer items-center gap-1.5 rounded-xl border px-2.5 py-2 text-xs font-semibold transition-colors {{ $current('rating') === $value ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-200' }}">
                    <input type="radio" name="rating" value="{{ $value }}" class="sr-only" @checked($current('rating') === $value)>
                    @if ($value !== '')
                        @include('frontend.components.icon', ['name' => 'star', 'class' => 'h-3.5 w-3.5 text-amber-400'])
                    @endif
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </div>

    <div>
        <label for="{{ $prefix }}-sort" class="field-label">{{ __('frontend.filter_sort') }}</label>
        <select id="{{ $prefix }}-sort" name="sort" class="input-field">
            @foreach (['relevance', 'newest', 'popular', 'rating', 'price_asc', 'price_desc'] as $sort)
                <option value="{{ $sort }}" @selected($current('sort', 'relevance') === $sort)>{{ __('frontend.sort_'.$sort) }}</option>
            @endforeach
        </select>
    </div>

    <div class="flex flex-col gap-2 pt-1">
        <button type="submit" class="btn-primary w-full whitespace-nowrap">
            @include('frontend.components.icon', ['name' => 'filter', 'class' => 'h-4 w-4'])
            {{ __('frontend.apply_filters') }}
        </button>
        <a href="{{ $clearUrl }}" class="btn-secondary w-full whitespace-nowrap" title="{{ __('frontend.clear_filters') }}">
            @include('frontend.components.icon', ['name' => 'refresh', 'class' => 'h-4 w-4'])
            <span>{{ __('frontend.clear_filters') }}</span>
        </a>
    </div>
</form>
