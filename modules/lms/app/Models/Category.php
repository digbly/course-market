<?php

namespace Modules\Lms\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    protected $table = 'lms_categories';

    protected $translationForeignKey = 'category_id';

    protected $fillable = [
        'parent_id', 'position', 'is_active', 'image_media_id',
    ];

    public array $translatedAttributes = [
        'name', 'slug', 'description', 'meta_title', 'meta_description',
    ];

    protected $casts = [
        'position' => 'integer',
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'category_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position');
    }

    public function translated(?string $locale = null): ?Model
    {
        $locale ??= app('translator')->getLocale();

        return $this->getTranslation($locale, false)
            ?? $this->getTranslation((string) (config('translatable.fallback_locale') ?: config('app.fallback_locale', 'en')), false)
            ?? $this->translations->first();
    }

    public function displayName(): string
    {
        return (string) ($this->translated()?->name ?? '');
    }

    public function displayDescription(): ?string
    {
        return $this->translated()?->description;
    }
}
