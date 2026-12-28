<?php

namespace Modules\Lms\Models;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizAttempt extends Model
{
    use HasUuids;

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_GRADED = 'graded';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_IN_PROGRESS,
        self::STATUS_SUBMITTED,
        self::STATUS_PENDING_REVIEW,
        self::STATUS_GRADED,
    ];

    protected $table = 'lms_quiz_attempts';

    protected $fillable = [
        'quiz_id', 'user_id', 'course_id', 'attempt_number', 'status',
        'score', 'max_score', 'passed', 'started_at', 'submitted_at',
        'graded_at', 'time_spent_seconds',
    ];

    protected $casts = [
        'attempt_number' => 'integer',
        'score' => 'decimal:2',
        'max_score' => 'decimal:2',
        'passed' => 'boolean',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
        'time_spent_seconds' => 'integer',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class, 'attempt_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function percentage(): float
    {
        $max = (float) $this->max_score;

        if ($max <= 0) {
            return 0.0;
        }

        return round(((float) $this->score / $max) * 100, 2);
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }
}
