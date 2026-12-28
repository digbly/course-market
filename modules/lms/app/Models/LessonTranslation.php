<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Model;

class LessonTranslation extends Model
{
    protected $table = 'lms_lesson_translations';

    protected $fillable = [
        'lesson_id', 'locale', 'title', 'description', 'content',
    ];
}
