<?php

namespace App\Support\Lms\MenuSources;

use App\Support\Lms\PublicRoute;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\CategoryTranslation;

/**
 * Menu builder source for course categories.
 */
class CategoryMenuSource extends Category
{
    protected $translationModel = CategoryTranslation::class;

    public function getUrl(): ?string
    {
        $translation = $this->translate(app()->getLocale(), false)
            ?: $this->translations()->first();

        if (! $translation?->slug) {
            return null;
        }

        return PublicRoute::url('categories.show', ['slug' => $translation->slug], 'categories/'.$translation->slug);
    }
}
