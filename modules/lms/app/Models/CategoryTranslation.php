<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryTranslation extends Model
{
    protected $table = 'lms_category_translations';

    protected $fillable = [
        'category_id', 'locale', 'name', 'slug', 'description', 'meta_title', 'meta_description',
    ];
}
