<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasUuids;

    protected $table = 'lms_assignments';

    protected $fillable = [
        'course_id', 'lesson_id', 'title', 'description', 'due_at',
        'allow_text', 'allow_file', 'max_score', 'allow_resubmit',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'allow_text' => 'boolean',
        'allow_file' => 'boolean',
        'max_score' => 'integer',
        'allow_resubmit' => 'boolean',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class, 'assignment_id');
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && $this->due_at->isPast();
    }
}
