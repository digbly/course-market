<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public front end
    |--------------------------------------------------------------------------
    |
    | `per_page` controls how many posts are shown per page across the public
    | blog listings (home, category and search). Course and instructor
    | catalogues use their own page sizes below.
    |
    */

    'per_page' => 9,

    'courses_per_page' => 12,

    'bundles_per_page' => 9,

    'instructors_per_page' => 12,

    'reviews_per_page' => 5,

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    |
    | Number of items shown in the sidebar widgets before they are configured.
    |
    */

    'sidebar' => [
        'recent' => 5,
        'popular' => 5,
        'featured_courses' => 4,
        'categories' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme media
    |--------------------------------------------------------------------------
    */

    'media_path' => 'images/course-market',

];
