<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlanTranslation extends Model
{
    protected $table = 'lms_subscription_plan_translations';

    protected $fillable = ['plan_id', 'locale', 'name', 'slug', 'description'];
}
