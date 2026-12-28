<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

class LessonAnswer extends Model
{
    use HasUuids;

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_REMOVED = 'removed';

    protected $table = 'lms_lesson_answers';

    protected $fillable = [
        'question_id', 'user_id', 'body', 'is_accepted', 'status',
    ];

    protected $casts = [
        'is_accepted' => 'boolean',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(LessonQuestion::class, 'question_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'reactable');
    }

    /**
     * Answers do not have a dedicated column in the shared schema; derive the
     * instructor flag from the question's course ownership/co-instructor pivot.
     */
    public function getIsInstructorAttribute(): bool
    {
        $question = $this->relationLoaded('question') ? $this->question : $this->question()->first();

        if ($question === null) {
            return false;
        }

        $course = Course::query()->find($question->course_id);

        if ($course === null) {
            return false;
        }

        if ((string) $course->instructor_id === (string) $this->user_id) {
            return true;
        }

        if (DB::table('lms_course_instructors')
            ->where('course_id', $course->getKey())
            ->where('user_id', $this->user_id)
            ->exists()) {
            return true;
        }

        $isSuperAdmin = DB::table('users')
            ->where('id', $this->user_id)
            ->value('is_super_admin');

        return filter_var($isSuperAdmin, FILTER_VALIDATE_BOOLEAN);
    }

    public function isVisible(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
