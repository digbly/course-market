<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateConversion extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_REVERSED = 'reversed';

    protected $table = 'lms_affiliate_conversions';

    protected $fillable = [
        'affiliate_id', 'order_id', 'order_item_id', 'buyer_user_id', 'commission_rate',
        'sale_amount', 'base_sale_amount', 'commission_amount', 'status',
    ];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'sale_amount' => 'integer',
        'base_sale_amount' => 'integer',
        'commission_amount' => 'integer',
    ];

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class, 'affiliate_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'buyer_user_id');
    }
}
