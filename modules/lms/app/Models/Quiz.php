<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    use HasUuids;

    protected $table = 'lms_quizzes';

    protected $fillable = [
        'course_id', 'lesson_id', 'title', 'description', 'pass_percent',
        'time_limit_minutes', 'max_attempts', 'shuffle_questions', 'show_answers',
        'show_explanation', 'is_published',
    ];

    protected $casts = [
        'pass_percent' => 'integer',
        'time_limit_minutes' => 'integer',
        'max_attempts' => 'integer',
        'shuffle_questions' => 'boolean',
        'show_answers' => 'boolean',
        'show_explanation' => 'boolean',
        'is_published' => 'boolean',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class, 'quiz_id')->orderBy('position')->orderBy('id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'quiz_id');
    }

    public function totalPoints(): int
    {
        return (int) $this->questions()->sum('points');
    }

    public function attemptsCountFor(string $userId): int
    {
        return $this->attempts()->where('user_id', $userId)->count();
    }
}
