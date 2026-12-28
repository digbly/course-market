<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    protected $table = 'lms_user_preferences';

    protected $fillable = ['user_id', 'phone', 'locale', 'timezone', 'marketing_opt_out'];

    protected $casts = [
        'marketing_opt_out' => 'boolean',
    ];
}
