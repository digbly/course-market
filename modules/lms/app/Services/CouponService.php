<?php

namespace Modules\Lms\Services;

use Illuminate\Support\Facades\DB;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\CouponUsage;
use Modules\Lms\Models\Order;
use Modules\Lms\Support\Money;

class CouponService
{
    /**
     * Validate a coupon against base-currency cart lines.
     *
     * Each line: item_type, item_id, course_id?, category_id?, instructor_id?,
     * base_price (unit, base minor) and quantity (default 1).
     *
     * @param  list<array<string, mixed>>  $lines
     * @return array{
     *     valid: bool,
     *     coupon_id: ?string,
     *     code: ?string,
     *     discount_base: int,
     *     discount_bearer: ?string,
     *     eligible_subtotal: int,
     *     error: ?string,
     *     message: ?string
     * }
     */
    public function validate(?string $code, array $lines, ?string $userId = null): array
    {
        $normalized = mb_strtoupper(trim((string) $code));

        $fail = fn (string $key, array $replace = [], ?string $codeValue = null): array => [
            'valid' => false,
            'coupon_id' => null,
            'code' => $codeValue ?? ($normalized !== '' ? $normalized : null),
            'discount_base' => 0,
            'discount_bearer' => null,
            'eligible_subtotal' => 0,
            'error' => $key,
            'message' => CommerceException::make($key, $replace)->getMessage(),
        ];

        if ($normalized === '') {
            return $fail('coupon_invalid');
        }

        $coupon = Coupon::query()->where('code', $normalized)->first();

        if (! $coupon || ! $coupon->is_active) {
            return $fail('coupon_invalid');
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            return $fail('coupon_not_started', [], $coupon->code);
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
            return $fail('coupon_expired', [], $coupon->code);
        }

        if ($coupon->usage_limit !== null && (int) $coupon->used_count >= (int) $coupon->usage_limit) {
            return $fail('coupon_exhausted', [], $coupon->code);
        }

        if ($coupon->first_order_only && $userId !== null && ! $this->isFirstOrder($userId)) {
            return $fail('coupon_first_order_only', [], $coupon->code);
        }

        if ($coupon->per_user_limit !== null && $userId !== null) {
            $used = CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where('user_id', $userId)
                ->count();

            if ($used >= (int) $coupon->per_user_limit) {
                return $fail('coupon_user_limit', [], $coupon->code);
            }
        }

        $eligibleSubtotal = $this->eligibleSubtotal($coupon, $lines);

        if ($eligibleSubtotal === null) {
            return $fail('coupon_not_applicable', [], $coupon->code);
        }

        $minSubtotal = max(0, (int) $coupon->min_subtotal);

        if ($eligibleSubtotal < $minSubtotal) {
            return $fail('coupon_min_subtotal', ['amount' => Money::format($minSubtotal)], $coupon->code);
        }

        if ($eligibleSubtotal <= 0) {
            return $fail('coupon_not_applicable', [], $coupon->code);
        }

        $discount = $coupon->type === Coupon::TYPE_PERCENT
            ? (int) round($eligibleSubtotal * max(0, (int) $coupon->value) / 100)
            : min(max(0, (int) $coupon->value), $eligibleSubtotal);

        if ($coupon->max_discount !== null) {
            $discount = min($discount, max(0, (int) $coupon->max_discount));
        }

        $discount = max(0, min($discount, $eligibleSubtotal));

        if ($discount === 0) {
            return $fail('coupon_invalid', [], $coupon->code);
        }

        return [
            'valid' => true,
            'coupon_id' => $coupon->id,
            'code' => $coupon->code,
            'discount_base' => $discount,
            'discount_bearer' => $coupon->discount_bearer ?: Coupon::BEARER_PLATFORM,
            'eligible_subtotal' => $eligibleSubtotal,
            'error' => null,
            'message' => null,
        ];
    }

    /**
     * Alias kept for callers using the longer name.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return array<string, mixed>
     */
    public function validateCoupon(?string $code, array $lines, ?string $userId = null): array
    {
        return $this->validate($code, $lines, $userId);
    }

    public function isFirstOrder(string $userId): bool
    {
        return ! Order::query()
            ->where('user_id', $userId)
            ->whereIn('status', [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED, Order::STATUS_REFUNDED])
            ->exists();
    }

    /**
     * Record coupon usage exactly once per order and bump used_count.
     */
    public function recordUsage(Coupon $coupon, ?string $userId, ?string $orderId, int $discount): bool
    {
        return DB::transaction(function () use ($coupon, $userId, $orderId, $discount): bool {
            $locked = Coupon::query()->lockForUpdate()->find($coupon->getKey());

            if (! $locked) {
                return false;
            }

            if ($orderId !== null && CouponUsage::query()
                ->where('coupon_id', $locked->id)
                ->where('order_id', $orderId)
                ->exists()) {
                return false;
            }

            CouponUsage::query()->create([
                'coupon_id' => $locked->id,
                'user_id' => $userId,
                'order_id' => $orderId,
                'discount_amount' => max(0, $discount),
            ]);

            $locked->increment('used_count');

            return true;
        });
    }

    /**
     * The eligible line ids for a coupon, or null when scoping matches nothing.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return array<int, int>|null index => base subtotal for the line
     */
    protected function eligibleLineIndexes(Coupon $coupon, array $lines): ?array
    {
        $applies = $coupon->applies_to ?: Coupon::APPLIES_TO_ALL;

        if ($applies === Coupon::APPLIES_TO_ALL) {
            return array_keys($lines);
        }

        $matching = [];

        if ($applies === Coupon::APPLIES_TO_COURSES) {
            $courseIds = DB::table('lms_coupon_courses')
                ->where('coupon_id', $coupon->id)
                ->pluck('course_id')
                ->map(fn ($id) => (string) $id)
                ->all();

            if ($courseIds === []) {
                return null;
            }

            foreach ($lines as $index => $line) {
                $lineCourse = (string) ($line['course_id'] ?? '');

                if ($lineCourse !== '' && in_array($lineCourse, $courseIds, true)) {
                    $matching[] = $index;
                }
            }
        } elseif ($applies === Coupon::APPLIES_TO_CATEGORIES) {
            $categoryIds = DB::table('lms_coupon_categories')
                ->where('coupon_id', $coupon->id)
                ->pluck('category_id')
                ->map(fn ($id) => (string) $id)
                ->all();

            if ($categoryIds === []) {
                return null;
            }

            foreach ($lines as $index => $line) {
                $lineCategory = (string) ($line['category_id'] ?? '');

                if ($lineCategory !== '' && in_array($lineCategory, $categoryIds, true)) {
                    $matching[] = $index;
                }
            }
        } elseif ($applies === Coupon::APPLIES_TO_INSTRUCTOR) {
            $instructorId = (string) ($coupon->instructor_id ?? '');

            if ($instructorId === '') {
                return null;
            }

            foreach ($lines as $index => $line) {
                if ((string) ($line['instructor_id'] ?? '') === $instructorId) {
                    $matching[] = $index;
                }
            }
        } else {
            return null;
        }

        return $matching === [] ? null : $matching;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    public function eligibleSubtotal(Coupon $coupon, array $lines): ?int
    {
        $indexes = $this->eligibleLineIndexes($coupon, $lines);

        if ($indexes === null) {
            return null;
        }

        $subtotal = 0;

        foreach ($indexes as $index) {
            $subtotal += $this->lineSubtotal($lines[$index] ?? []);
        }

        return $subtotal;
    }

    /**
     * @param  array<string, mixed>  $line
     */
    public function lineSubtotal(array $line): int
    {
        $quantity = max(1, (int) ($line['quantity'] ?? 1));

        return max(0, (int) ($line['base_price'] ?? 0)) * $quantity;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return list<int>
     */
    public function eligibleLineIndexesFor(Coupon $coupon, array $lines): array
    {
        return $this->eligibleLineIndexes($coupon, $lines) ?? [];
    }
}
