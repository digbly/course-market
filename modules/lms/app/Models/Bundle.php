<?php

namespace Modules\Lms\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Bundle extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $table = 'lms_bundles';

    protected $translationForeignKey = 'bundle_id';

    protected $fillable = [
        'status', 'price', 'compare_at_price', 'thumbnail_media_id', 'position',
    ];

    public array $translatedAttributes = ['name', 'slug', 'description', 'meta_title', 'meta_description'];

    protected $casts = [
        'price' => 'integer',
        'compare_at_price' => 'integer',
        'position' => 'integer',
    ];

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'lms_bundle_courses', 'bundle_id', 'course_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function displayName(): string
    {
        return (string) ($this->currentTranslation()?->name ?? '');
    }

    public function displayDescription(): ?string
    {
        return $this->currentTranslation()?->description;
    }

    public function displaySlug(): string
    {
        return (string) ($this->currentTranslation()?->slug ?? '');
    }

    public function thumbnailUrl(?string $fallback = null): ?string
    {
        return lms_media_url($this->thumbnail_media_id, $fallback);
    }

    public function savingsPercent(): int
    {
        $compareAt = (int) ($this->compare_at_price ?? 0);
        $price = (int) $this->price;

        if ($compareAt <= 0 || $compareAt <= $price) {
            return 0;
        }

        return max(0, min(100, (int) round(($compareAt - $price) / $compareAt * 100)));
    }

    protected function currentTranslation(): ?BundleTranslation
    {
        return $this->translations->firstWhere('locale', app('translator')->getLocale())
            ?? $this->translations->first();
    }
}
