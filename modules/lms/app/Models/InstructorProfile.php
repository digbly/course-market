<?php

namespace Modules\Lms\Models;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Contracts\Sitemapable;
use Digbly\Core\Traits\HasSitemap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstructorProfile extends Model implements Sitemapable
{
    use HasSitemap, HasUuids;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    protected $table = 'lms_instructor_profiles';

    protected $fillable = [
        'user_id', 'slug', 'display_name', 'headline', 'bio', 'expertise',
        'avatar_media_id', 'cover_media_id', 'social_links', 'payment_details',
        'status', 'is_organization', 'organization_name', 'review_notes',
        'submitted_at', 'reviewed_at', 'approved_at', 'commission_rate',
        'rating_avg', 'rating_count',
    ];

    protected $hidden = [
        'payment_details',
    ];

    protected $casts = [
        'social_links' => 'array',
        'payment_details' => 'encrypted:array',
        'is_organization' => 'boolean',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
        'commission_rate' => 'decimal:2',
        'rating_avg' => 'float',
        'rating_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(InstructorProfileHistory::class, 'instructor_profile_id')->latest();
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeForSitemap(Builder $builder): Builder
    {
        return $builder->where('status', self::STATUS_APPROVED)->orderByDesc('updated_at');
    }

    public function getUrl(): string
    {
        return home_url("instructors/{$this->slug}");
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function displayName(): string
    {
        return (string) ($this->display_name
            ?: ($this->organization_name
                ?: ($this->user?->name ?? '')));
    }

    public function avatarUrl(?string $fallback = null): ?string
    {
        return lms_media_url($this->avatar_media_id, $fallback);
    }

    public function coverUrl(?string $fallback = null): ?string
    {
        return lms_media_url($this->cover_media_id, $fallback);
    }
}
