<?php

namespace App\Support\Lms\MenuSources;

use App\Support\Lms\PublicRoute;
use Modules\Lms\Models\InstructorProfile;

/**
 * Menu builder source for approved instructors.
 */
class InstructorMenuSource extends InstructorProfile
{
    public function getUrl(): ?string
    {
        if (! $this->slug) {
            return null;
        }

        return PublicRoute::url('instructors.show', ['slug' => $this->slug], 'instructors/'.$this->slug);
    }
}
