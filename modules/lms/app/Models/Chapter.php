<?php

namespace Modules\Lms\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chapter extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    protected $table = 'lms_chapters';

    protected $translationForeignKey = 'chapter_id';

    protected $fillable = ['course_id', 'position', 'is_published'];

    public array $translatedAttributes = ['title', 'description'];

    protected $casts = [
        'position' => 'integer',
        'is_published' => 'boolean',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'chapter_id')->orderBy('position');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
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

    public function displayTitle(): string
    {
        return (string) ($this->translated()?->title ?? '');
    }

    public function displayDescription(): ?string
    {
        return $this->translated()?->description;
    }
}
