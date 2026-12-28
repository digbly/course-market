<?php

namespace Modules\Lms\Services\Growth;

use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\Order;

class CouponService
{
    /**
     * A coupon is considered in use once any order or redemption references it.
     */
    public function inUse(Coupon $coupon): bool
    {
        if ((int) $coupon->used_count > 0) {
            return true;
        }

        if ($coupon->usages()->exists()) {
            return true;
        }

        return Order::query()->where('coupon_id', $coupon->getKey())->exists();
    }
}
