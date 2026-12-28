<?php

namespace Modules\Lms\Models;

use Digbly\Core\Contracts\Sitemapable;
use Digbly\Core\Traits\HasSitemap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BundleTranslation extends Model implements Sitemapable
{
    use HasSitemap;

    protected $table = 'lms_bundle_translations';

    protected $fillable = [
        'bundle_id', 'locale', 'name', 'slug', 'description', 'meta_title', 'meta_description',
    ];

    public function bundle()
    {
        return $this->belongsTo(Bundle::class, 'bundle_id');
    }

    public function scopeForSitemap(Builder $builder): Builder
    {
        return $builder
            ->join('lms_bundles', 'lms_bundles.id', '=', 'lms_bundle_translations.bundle_id')
            ->select(['lms_bundle_translations.*'])
            ->where('lms_bundles.status', Bundle::STATUS_PUBLISHED)
            ->orderByDesc('lms_bundle_translations.updated_at');
    }

    public function getUrl(): string
    {
        return home_url("bundles/{$this->slug}", $this->locale);
    }
}
