@if (! empty($widget['view']) && view()->exists($widget['view']))
    @include($widget['view'], ['widget' => $widget, 'data' => $widget['data'] ?? []])
@else
    @php
        $type = $widget['key'] ?? null;
        $map = [
            'Widgets/Categories' => 'categories',
            'Widgets/FeaturedCourses' => 'featured-courses',
            'Widgets/RecentPosts' => 'recent-posts',
            'Widgets/PopularPosts' => 'popular-posts',
        ];
        $type = $type ?: ($map[$widget['component'] ?? null] ?? null);
    @endphp
    @if ($type && view()->exists('frontend.components.widgets.'.$type))
        @include('frontend.components.widgets.'.$type, ['widget' => $widget, 'data' => $widget['data'] ?? []])
    @endif
@endif
