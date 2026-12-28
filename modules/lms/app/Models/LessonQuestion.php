<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class LessonQuestion extends Model
{
    use HasUuids;

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_REMOVED = 'removed';

    protected $table = 'lms_lesson_questions';

    protected $fillable = [
        'course_id', 'lesson_id', 'user_id', 'title', 'body', 'status', 'accepted_answer_id',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(LessonAnswer::class, 'question_id')->orderBy('created_at');
    }

    public function acceptedAnswer(): BelongsTo
    {
        return $this->belongsTo(LessonAnswer::class, 'accepted_answer_id');
    }

    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'reactable');
    }

    public function follows(): MorphMany
    {
        return $this->morphMany(Follow::class, 'followable');
    }

    public function isVisible(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
