<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundItem extends Model
{
    use HasUuids;

    protected $table = 'lms_refund_items';

    protected $fillable = ['refund_id', 'order_item_id', 'amount', 'base_amount'];

    protected $casts = [
        'amount' => 'integer',
        'base_amount' => 'integer',
    ];

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class, 'refund_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }
}
