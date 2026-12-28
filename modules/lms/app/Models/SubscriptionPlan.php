<?php

namespace Modules\Lms\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SubscriptionPlan extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    public const INTERVAL_MONTH = 'month';

    public const INTERVAL_YEAR = 'year';

    protected $table = 'lms_subscription_plans';

    protected $translationForeignKey = 'plan_id';

    protected $fillable = [
        'is_active', 'price', 'billing_interval', 'interval_count', 'is_all_courses',
        'community_access', 'features', 'position',
    ];

    public array $translatedAttributes = ['name', 'slug', 'description'];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'integer',
        'interval_count' => 'integer',
        'is_all_courses' => 'boolean',
        'community_access' => 'boolean',
        'features' => 'array',
        'position' => 'integer',
    ];

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'lms_subscription_plan_courses', 'plan_id', 'course_id');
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

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function intervalLabel(): string
    {
        $key = 'lms_growth.intervals.'.$this->billing_interval;
        $line = __($key);

        if (is_string($line) && $line !== $key) {
            return $line;
        }

        return ucfirst((string) $this->billing_interval);
    }

    protected function currentTranslation(): ?SubscriptionPlanTranslation
    {
        return $this->translations->firstWhere('locale', app('translator')->getLocale())
            ?? $this->translations->first();
    }
}
