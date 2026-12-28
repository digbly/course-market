<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Admin-managed currency metadata and exchange rate rows. Built-in currencies
 * from config/lms.php remain available as fallbacks when no row exists.
 */
class Currency extends Model
{
    protected $table = 'lms_currencies';

    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'decimals',
        'rate',
        'is_active',
    ];

    protected $casts = [
        'decimals' => 'integer',
        'is_active' => 'boolean',
    ];
}
