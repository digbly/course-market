<?php

namespace Modules\Lms\Models;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstructorProfileHistory extends Model
{
    use HasUuids;

    protected $table = 'lms_instructor_profile_histories';

    protected $fillable = [
        'instructor_profile_id', 'actor_id', 'changes', 'note',
    ];

    protected $casts = [
        'changes' => 'array',
    ];

    public function instructorProfile(): BelongsTo
    {
        return $this->belongsTo(InstructorProfile::class, 'instructor_profile_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
