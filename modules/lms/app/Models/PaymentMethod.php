<?php

namespace Modules\Lms\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    protected $table = 'lms_payment_methods';

    protected $translationForeignKey = 'payment_method_id';

    protected $fillable = ['driver', 'config', 'is_active', 'position'];

    public array $translatedAttributes = ['name', 'instructions'];

    protected $casts = [
        'config' => 'encrypted:array',
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    protected $hidden = ['config'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'payment_method_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'payment_method_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function setting(string $key): ?string
    {
        $value = $this->config[$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    public function displayName(): string
    {
        return (string) ($this->translated('name') ?: $this->driver);
    }

    public function displayInstructions(): ?string
    {
        $instructions = $this->translated('instructions');

        return filled($instructions) ? $instructions : null;
    }

    /**
     * The current language when it has a value, otherwise any language that does.
     */
    protected function translated(string $attribute): ?string
    {
        $current = $this->translations->firstWhere('locale', app()->getLocale());

        return $current?->{$attribute}
            ?: $this->translations->first(fn ($translation) => filled($translation->{$attribute}))?->{$attribute};
    }
}
