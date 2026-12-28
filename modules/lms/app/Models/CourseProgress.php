<?php

namespace Modules\Lms\Models;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseProgress extends Model
{
    use HasUuids;

    protected $table = 'lms_course_progress';

    protected $fillable = [
        'user_id', 'course_id', 'progress_percent', 'last_lesson_id', 'completed_at',
    ];

    protected $casts = [
        'progress_percent' => 'decimal:2',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lastLesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'last_lesson_id');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }
}
