<?php

namespace Modules\Lms\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Lesson extends Model implements TranslatableContract
{
    use HasUuids, Translatable;

    public const TYPE_VIDEO = 'video';

    public const TYPE_TEXT = 'text';

    public const TYPE_PDF = 'pdf';

    public const TYPE_AUDIO = 'audio';

    public const TYPE_LIVE = 'live';

    public const TYPE_QUIZ = 'quiz';

    public const TYPE_ASSIGNMENT = 'assignment';

    public const TYPE_EXTERNAL_LINK = 'external_link';

    public const UNLOCK_IMMEDIATE = 'immediate';

    public const UNLOCK_DAYS_AFTER = 'days_after';

    public const UNLOCK_DATE = 'date';

    public const UNLOCK_AFTER_PREVIOUS = 'after_previous';

    public const UNLOCK_COMBINED = 'combined';

    protected $table = 'lms_lessons';

    protected $translationForeignKey = 'lesson_id';

    protected $fillable = [
        'course_id', 'chapter_id', 'type', 'position', 'is_published', 'is_free_preview',
        'is_required', 'unlock_type', 'unlock_days', 'unlock_at', 'unlock_after_lesson_id',
        'duration_seconds', 'media_id', 'thumbnail_media_id', 'video_url', 'external_url',
        'attachment_media_ids', 'downloadable', 'quiz_id', 'assignment_id', 'live_session_id',
        'settings',
    ];

    public array $translatedAttributes = ['title', 'description', 'content'];

    protected $casts = [
        'position' => 'integer',
        'is_published' => 'boolean',
        'is_free_preview' => 'boolean',
        'is_required' => 'boolean',
        'unlock_days' => 'integer',
        'unlock_at' => 'datetime',
        'duration_seconds' => 'integer',
        'attachment_media_ids' => 'array',
        'downloadable' => 'boolean',
        'settings' => 'array',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class, 'chapter_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_id');
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function liveSession(): BelongsTo
    {
        return $this->belongsTo(LiveSession::class, 'live_session_id');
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

    public function displayContent(): ?string
    {
        return $this->translated()?->content;
    }

    public function isPreview(): bool
    {
        return (bool) $this->is_free_preview;
    }

    public function isAvailableFor(User $user): bool
    {
        return match ($this->unlock_type ?: self::UNLOCK_IMMEDIATE) {
            self::UNLOCK_IMMEDIATE => true,
            self::UNLOCK_DAYS_AFTER => $this->unlockedByDays($user),
            self::UNLOCK_DATE => $this->unlockedByDate(),
            self::UNLOCK_AFTER_PREVIOUS => $this->unlockedAfterPrevious($user),
            self::UNLOCK_COMBINED => $this->unlockedByDate()
                && $this->unlockedByDays($user)
                && $this->unlockedAfterPrevious($user),
            default => true,
        };
    }

    protected function unlockedByDate(): bool
    {
        return $this->unlock_at === null || ! $this->unlock_at->isFuture();
    }

    protected function unlockedByDays(User $user): bool
    {
        $days = (int) ($this->unlock_days ?? 0);

        if ($days <= 0) {
            return true;
        }

        $grantedAt = $this->enrollmentGrantedAt((string) $user->getKey());

        if ($grantedAt === null) {
            return true;
        }

        return $grantedAt->copy()->addDays($days)->lte(now());
    }

    protected function unlockedAfterPrevious(User $user): bool
    {
        $previousId = $this->resolvePreviousLessonId();

        if ($previousId === null) {
            return true;
        }

        if (! class_exists(LessonProgress::class) || ! Schema::hasTable('lms_lesson_progress')) {
            return true;
        }

        try {
            return LessonProgress::query()
                ->where('user_id', $user->getKey())
                ->where('lesson_id', $previousId)
                ->where('status', 'completed')
                ->exists();
        } catch (Throwable) {
            return true;
        }
    }

    protected function resolvePreviousLessonId(): ?string
    {
        if ($this->unlock_after_lesson_id) {
            return (string) $this->unlock_after_lesson_id;
        }

        $id = static::query()
            ->where('course_id', $this->course_id)
            ->whereKeyNot($this->getKey())
            ->when($this->chapter_id !== null, fn (Builder $query) => $query->where('chapter_id', $this->chapter_id))
            ->where('is_published', true)
            ->where('position', '<', $this->position)
            ->orderByDesc('position')
            ->orderByDesc('created_at')
            ->value('id');

        return $id !== null ? (string) $id : null;
    }

    protected function enrollmentGrantedAt(string $userId): ?Carbon
    {
        if (! class_exists(Enrollment::class) || ! Schema::hasTable('lms_enrollments')) {
            return null;
        }

        try {
            $grantedAt = Enrollment::query()
                ->where('user_id', $userId)
                ->where('course_id', $this->course_id)
                ->whereIn('status', ['active', 'completed'])
                ->orderByDesc('granted_at')
                ->value('granted_at');

            return $grantedAt !== null ? Carbon::parse($grantedAt) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
