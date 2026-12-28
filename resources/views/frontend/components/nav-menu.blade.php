@php
    $items = $items ?? [];
    $variant = $variant ?? 'desktop';
    $messages = $messages ?? trans('frontend');
    $linkClass = 'inline-flex items-center gap-1 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-brand-50 hover:text-brand-700';
    $dropdownLinkClass = 'block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-brand-50 hover:text-brand-700';

    if (count($items) === 0) {
        $items = [
            ['label' => $messages['courses'] ?? 'Courses', 'url' => \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses'), 'children' => []],
            ['label' => $messages['instructors'] ?? 'Instructors', 'url' => \App\Support\Lms\PublicRoute::url('instructors.index', [], 'instructors'), 'children' => []],
            ['label' => $messages['pricing'] ?? 'Pricing', 'url' => \App\Support\Lms\PublicRoute::url('pricing', [], 'pricing'), 'children' => []],
            ['label' => $messages['blog'] ?? 'Blog', 'url' => \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog'), 'children' => []],
        ];
    }
@endphp

@if ($variant === 'desktop')
    <nav class="hidden items-center gap-0.5 lg:flex" aria-label="{{ $messages['primary_nav_label'] ?? 'Primary navigation' }}">
        @foreach ($items as $item)
            @if (! empty($item['children']))
                <div
                    class="relative"
                    x-data="{ open: false }"
                    @mouseenter="open = true"
                    @mouseleave="open = false"
                    @focusin="open = true"
                    @focusout="if (! $el.contains($event.relatedTarget)) open = false"
                >
                    <div class="inline-flex items-center gap-0.5">
                        @include('frontend.components.nav-link', ['item' => $item, 'class' => $linkClass])
                        <button type="button" class="inline-flex h-8 w-6 items-center justify-center rounded-lg text-slate-500 hover:bg-brand-50 hover:text-brand-700" @click="open = !open" :aria-expanded="open" aria-haspopup="true" aria-label="{{ $messages['toggle_submenu'] ?? 'Toggle submenu' }}: {{ $item['label'] ?? '' }}">
                            @include('frontend.components.icon', ['name' => 'chevron-down', 'class' => 'h-3.5 w-3.5'])
                        </button>
                    </div>
                    <div x-show="open" x-cloak class="absolute left-0 top-full z-50 mt-1 min-w-52 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10">
                        @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => $dropdownLinkClass])
                    </div>
                </div>
            @else
                @include('frontend.components.nav-link', ['item' => $item, 'class' => $linkClass])
            @endif
        @endforeach
    </nav>
@else
    <nav class="flex flex-col gap-1" aria-label="{{ $messages['primary_nav_label'] ?? 'Primary navigation' }}">
        @foreach ($items as $item)
            @include('frontend.components.nav-link', ['item' => $item, 'class' => $linkClass])
            @if (! empty($item['children']))
                <div class="pl-3">
                    @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => $dropdownLinkClass])
                </div>
            @endif
        @endforeach
    </nav>
@endif
