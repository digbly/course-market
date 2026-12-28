<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Model;

class ChapterTranslation extends Model
{
    protected $table = 'lms_chapter_translations';

    protected $fillable = [
        'chapter_id', 'locale', 'title', 'description',
    ];
}
