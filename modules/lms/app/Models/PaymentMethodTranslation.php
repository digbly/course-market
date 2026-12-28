<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethodTranslation extends Model
{
    protected $table = 'lms_payment_method_translations';

    protected $fillable = ['payment_method_id', 'locale', 'name', 'instructions'];
}
