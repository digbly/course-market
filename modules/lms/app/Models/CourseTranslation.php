<?php

namespace Modules\Lms\Models;

use Digbly\Core\Contracts\Sitemapable;
use Digbly\Core\Traits\HasSitemap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CourseTranslation extends Model implements Sitemapable
{
    use HasSitemap;

    protected $table = 'lms_course_translations';

    protected $fillable = [
        'course_id', 'locale', 'name', 'slug', 'short_description', 'description', 'meta_title', 'meta_description',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function scopeForSitemap(Builder $builder): Builder
    {
        return $builder
            ->join('lms_courses', 'lms_courses.id', '=', 'lms_course_translations.course_id')
            ->select(['lms_course_translations.*'])
            ->where('lms_courses.status', Course::STATUS_PUBLISHED)
            ->whereNotNull('lms_courses.published_at')
            ->where('lms_courses.published_at', '<=', now())
            ->orderByDesc('lms_course_translations.updated_at');
    }

    public function getUrl(): string
    {
        return home_url("courses/{$this->slug}", $this->locale);
    }
}
