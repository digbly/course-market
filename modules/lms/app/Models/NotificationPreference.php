<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    protected $table = 'lms_notification_preferences';

    protected $fillable = ['user_id', 'group', 'in_app', 'email'];

    protected $casts = [
        'in_app' => 'boolean',
        'email' => 'boolean',
    ];
}
