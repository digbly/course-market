<?php

namespace Modules\Lms\Models;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseStatusHistory extends Model
{
    use HasUuids;

    protected $table = 'lms_course_status_histories';

    protected $fillable = [
        'course_id', 'from_status', 'to_status', 'actor_id', 'note',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
