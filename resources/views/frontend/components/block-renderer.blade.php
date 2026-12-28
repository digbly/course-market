@if (! empty($block['view']) && view()->exists($block['view']))
    @include($block['view'], ['block' => $block, 'data' => $block['data'] ?? []])
@else
    @php
        $type = $block['key'] ?? null;
        $fallbackMap = [
            'Blocks/Hero' => 'hero',
            'Blocks/Posts' => 'posts',
            'Blocks/FeaturedCategories' => 'featured-categories',
            'Blocks/CoursesFeatured' => 'courses-showcase',
            'Blocks/CoursesBestselling' => 'courses-showcase',
            'Blocks/CoursesNew' => 'courses-showcase',
            'Blocks/CoursesTopRated' => 'courses-showcase',
            'Blocks/CoursesOnSale' => 'courses-showcase',
            'Blocks/Bundles' => 'bundles',
            'Blocks/FeaturedInstructors' => 'featured-instructors',
            'Blocks/Benefits' => 'benefits',
            'Blocks/Testimonials' => 'testimonials',
            'Blocks/InstructorCta' => 'instructor-cta',
            'Blocks/Newsletter' => 'newsletter',
            'Blocks/Features' => 'features',
        ];
        $blockMap = [
            'hero' => 'hero',
            'posts' => 'posts',
            'featured_categories' => 'featured-categories',
            'courses_featured' => 'courses-showcase',
            'courses_bestselling' => 'courses-showcase',
            'courses_new' => 'courses-showcase',
            'courses_top_rated' => 'courses-showcase',
            'courses_on_sale' => 'courses-showcase',
            'bundles' => 'bundles',
            'featured_instructors' => 'featured-instructors',
            'benefits' => 'benefits',
            'testimonials' => 'testimonials',
            'instructor_cta' => 'instructor-cta',
            'newsletter' => 'newsletter',
            'features' => 'features',
        ];
        $view = $blockMap[$type] ?? ($fallbackMap[$block['component'] ?? null] ?? null);
    @endphp
    @if ($view && view()->exists('frontend.components.blocks.'.$view))
        @include('frontend.components.blocks.'.$view, ['block' => $block, 'data' => $block['data'] ?? []])
    @endif
@endif
