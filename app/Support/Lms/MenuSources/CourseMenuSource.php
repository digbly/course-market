<?php

namespace App\Support\Lms\MenuSources;

use App\Support\Lms\PublicRoute;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseTranslation;

/**
 * Menu builder source for published courses.
 */
class CourseMenuSource extends Course
{
    protected $translationModel = CourseTranslation::class;

    public function getUrl(): ?string
    {
        $translation = $this->translate(app()->getLocale(), false)
            ?: $this->translations()->first();

        if (! $translation?->slug) {
            return null;
        }

        return PublicRoute::url('courses.show', ['slug' => $translation->slug], 'courses/'.$translation->slug);
    }
}
