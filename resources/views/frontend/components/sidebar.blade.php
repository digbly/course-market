@php
    $widgets = $widgets ?? [];
@endphp
@if (count($widgets) > 0)
    <aside class="space-y-5" aria-label="{{ __('frontend.sidebar_main') }}">
        @foreach ($widgets as $widget)
            @include('frontend.components.widget-renderer', ['widget' => $widget])
        @endforeach
    </aside>
@endif
