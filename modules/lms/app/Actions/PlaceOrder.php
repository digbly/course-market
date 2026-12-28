<?php

namespace Modules\Lms\Actions;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Cart;
use Modules\Lms\Models\CartItem;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\SubscriptionPlan;
use Modules\Lms\Payments\PaymentManager;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\CommissionService;
use Modules\Lms\Services\CouponService;
use Modules\Lms\Support\Currency;

class PlaceOrder
{
    public function __construct(
        protected CouponService $coupons,
        protected CommissionService $commissions,
        protected PaymentManager $payments
    ) {}

    /**
     * Snapshot the cart into an order in one transaction. Prices always come
     * from the database, never from the caller.
     *
     * @param  array{currency?: ?string, payment_method_id?: ?string, billing?: array<string, mixed>, coupon_code?: ?string, affiliate_code?: ?string, notes?: ?string}  $options
     */
    public function handle(User $user, Cart $cart, array $options = []): Order
    {
        $currency = strtoupper(trim((string) ($options['currency'] ?? Currency::base())));
        $couponCode = array_key_exists('coupon_code', $options) ? $options['coupon_code'] : $cart->coupon_code;
        $billing = array_filter((array) ($options['billing'] ?? []), fn ($value) => $value !== null && $value !== '');
        $couponCode = filled($couponCode) ? trim((string) $couponCode) : null;

        $cartItems = $cart->items()->orderBy('created_at')->orderBy('id')->get();

        if ($cartItems->isEmpty()) {
            throw CommerceException::make('cart_empty');
        }

        $prepared = [];
        $currency = Currency::assertActive($currency);

        foreach ($cartItems as $cartItem) {
            $prepared[] = $this->prepareLine($cartItem, $user);
        }

        return DB::transaction(function () use ($user, $cart, $prepared, $currency, $couponCode, $billing, $options): Order {
            $baseCurrency = Currency::base();

            if ($currency === $baseCurrency) {
                $rate = '1';
            } else {
                $locked = DB::table('lms_currencies')->where('code', $currency)->lockForUpdate()->first();

                if (! $locked || ! filter_var($locked->is_active, FILTER_VALIDATE_BOOLEAN) || $locked->rate === null) {
                    throw CommerceException::make('currency_unavailable');
                }

                $rate = trim((string) $locked->rate);

                if (! Currency::isValidRate($rate)) {
                    throw CommerceException::make('currency_unavailable');
                }
            }

            $couponLines = [];
            $lines = [];

            foreach ($prepared as $index => $line) {
                $basePrice = $line['base_price'];
                $price = Currency::convertFromBaseWithRate($basePrice, $currency, $rate);
                $course = $line['course'];

                $lines[$index] = [
                    'item_type' => $line['item_type'],
                    'item_id' => $line['item_id'],
                    'name' => $line['name'],
                    'course' => $course,
                    'base_price' => $basePrice,
                    'price' => $price,
                    'quantity' => 1,
                    'discount_base' => 0,
                    'discount' => 0,
                ];

                $couponLines[$index] = [
                    'item_type' => $line['item_type'],
                    'item_id' => $line['item_id'],
                    'course_id' => $course?->id,
                    'category_id' => $course?->category_id,
                    'instructor_id' => $course?->instructor_id,
                    'base_price' => $basePrice,
                    'quantity' => 1,
                ];
            }

            $subtotalBase = array_sum(array_column($lines, 'base_price'));
            $subtotal = array_sum(array_column($lines, 'price'));

            $coupon = null;
            $discountBase = 0;
            $discountTotal = 0;
            $discountBearer = Coupon::BEARER_PLATFORM;
            $eligibleIndexes = [];

            if ($couponCode !== null) {
                $quote = $this->coupons->validate($couponCode, $couponLines, (string) $user->getAuthIdentifier());

                if (! $quote['valid']) {
                    throw new CommerceException((string) $quote['message']);
                }

                $coupon = Coupon::query()->find($quote['coupon_id']);
                $discountBase = min((int) $quote['discount_base'], $subtotalBase);
                $discountBearer = $quote['discount_bearer'] ?: Coupon::BEARER_PLATFORM;
                $eligibleIndexes = $coupon ? $this->coupons->eligibleLineIndexesFor($coupon, $couponLines) : [];

                $weightsBase = [];
                $weightsPresentment = [];

                foreach ($eligibleIndexes as $index) {
                    $weightsBase[$index] = $lines[$index]['base_price'];
                    $weightsPresentment[$index] = $lines[$index]['price'];
                }

                $baseAlloc = $this->allocate($discountBase, $weightsBase);
                $eligiblePresentment = array_sum($weightsPresentment);
                $discountTotal = min($eligiblePresentment, $subtotal, Currency::convertFromBaseWithRate($discountBase, $currency, $rate));
                $presentmentAlloc = $this->allocate($discountTotal, $weightsPresentment);

                foreach ($eligibleIndexes as $index) {
                    $lines[$index]['discount_base'] = $baseAlloc[$index] ?? 0;
                    $lines[$index]['discount'] = $presentmentAlloc[$index] ?? 0;
                }
            }

            $total = max(0, $subtotal - $discountTotal);
            $baseTotal = max(0, $subtotalBase - $discountBase);

            $methodId = filled($options['payment_method_id'] ?? null) ? (string) $options['payment_method_id'] : null;

            if ($total > 0) {
                if ($methodId === null) {
                    throw CommerceException::make('payment_method_unavailable');
                }

                $method = $this->payments->findAvailable($methodId, $currency);
                $methodId = $method->id;
            } else {
                $methodId = null;
            }

            $affiliateId = null;
            $affiliateCode = null;
            $referral = trim((string) ($options['affiliate_code'] ?? ''));

            if ($referral !== '' && class_exists(Affiliate::class)) {
                $affiliate = Affiliate::query()
                    ->where('referral_code', $referral)
                    ->where('status', Affiliate::STATUS_APPROVED)
                    ->first();

                if ($affiliate && (string) $affiliate->user_id !== (string) $user->getAuthIdentifier()) {
                    $affiliateId = $affiliate->id;
                    $affiliateCode = $affiliate->referral_code;
                }
            }

            $email = $billing['email'] ?? $user->email ?? null;

            $order = Order::query()->create([
                'number' => $this->number(),
                'user_id' => (string) $user->getAuthIdentifier(),
                'email' => $email,
                'status' => Order::STATUS_PENDING,
                'currency' => $currency,
                'exchange_rate' => $rate,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'total' => $total,
                'base_subtotal' => $subtotalBase,
                'base_discount_total' => $discountBase,
                'base_total' => $baseTotal,
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'payment_method_id' => $methodId,
                'billing' => $billing ?: null,
                'notes' => $options['notes'] ?? null,
                'affiliate_id' => $affiliateId,
                'affiliate_code' => $affiliateCode,
            ]);

            foreach ($lines as $line) {
                $course = $line['course'];
                $commission = $this->commissions->compute($course, $line['base_price'], $discountBearer, $line['discount_base']);

                $order->items()->create([
                    'item_type' => $line['item_type'],
                    'item_id' => $line['item_id'],
                    'name' => $line['name'],
                    'price' => $line['price'],
                    'base_price' => $line['base_price'],
                    'discount_amount' => $line['discount'],
                    'total' => max(0, $line['price'] - $line['discount']),
                    'instructor_id' => $commission['instructor_id'],
                    'commission_rate' => $commission['commission_rate'],
                    'commission_fixed' => $commission['commission_fixed'],
                    'commission_amount' => $commission['commission_amount'],
                    'instructor_earnings' => $commission['instructor_earnings'],
                    'platform_earnings' => $commission['platform_earnings'],
                    'commission_policy' => $commission['commission_policy'],
                ]);
            }

            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);

            return $order->load('items');
        });
    }

    /**
     * @return array{item_type: string, item_id: string, name: string, course: ?Course, base_price: int}
     */
    protected function prepareLine(CartItem $item, User $user): array
    {
        $type = $item->item_type;
        $id = (string) $item->item_id;

        if ($type === CartItem::TYPE_COURSE) {
            $course = Course::query()->with('translations')->find($id);

            if (! $course || ! $course->isPublic()) {
                throw CommerceException::make('cart_item_unavailable');
            }

            if (app(EnrollmentAccess::class)->hasAccess((string) $user->getAuthIdentifier(), (string) $course->id)) {
                throw CommerceException::make('already_enrolled');
            }

            return [
                'item_type' => $type,
                'item_id' => $id,
                'name' => $course->displayName(),
                'course' => $course,
                'base_price' => (int) $course->effectivePrice(),
            ];
        }

        if ($type === CartItem::TYPE_BUNDLE && class_exists(Bundle::class)) {
            $bundle = Bundle::query()->with('translations')->find($id);

            if (! $bundle || ! $bundle->isPublished()) {
                throw CommerceException::make('cart_item_unavailable');
            }

            return [
                'item_type' => $type,
                'item_id' => $id,
                'name' => $bundle->displayName(),
                'course' => null,
                'base_price' => max(0, (int) $bundle->price),
            ];
        }

        if ($type === CartItem::TYPE_SUBSCRIPTION_PLAN && class_exists(SubscriptionPlan::class)) {
            $plan = SubscriptionPlan::query()->with('translations')->find($id);

            if (! $plan || ! $plan->is_active) {
                throw CommerceException::make('cart_item_unavailable');
            }

            return [
                'item_type' => $type,
                'item_id' => $id,
                'name' => $plan->displayName(),
                'course' => null,
                'base_price' => max(0, (int) $plan->price),
            ];
        }

        throw CommerceException::make('cart_item_unavailable');
    }

    /**
     * Allocate an integer total proportionally to weights, preserving the sum.
     *
     * @param  array<int|string, int>  $weights
     * @return array<int|string, int>
     */
    protected function allocate(int $total, array $weights): array
    {
        $total = max(0, $total);
        $sum = array_sum($weights);

        if ($total === 0 || $sum <= 0) {
            return array_map(fn () => 0, $weights);
        }

        $alloc = [];
        $allocated = 0;
        $keys = array_keys($weights);
        $lastKey = end($keys);

        foreach ($weights as $key => $weight) {
            $share = (int) floor($total * $weight / $sum);
            $share = min($share, $weight);
            $alloc[$key] = $share;
            $allocated += $share;
        }

        $remainder = $total - $allocated;

        while ($remainder > 0 && $lastKey !== false) {
            foreach (array_reverse($keys) as $key) {
                if ($remainder <= 0) {
                    break;
                }

                $room = ($weights[$key] - $alloc[$key]) > 0;
                if ($room) {
                    $take = min($remainder, $weights[$key] - $alloc[$key]);
                    $alloc[$key] += $take;
                    $remainder -= $take;
                }
            }

            if ($remainder > 0) {
                break;
            }
        }

        return $alloc;
    }

    protected function number(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $number = 'CM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

            if (! Order::query()->where('number', $number)->exists()) {
                return $number;
            }
        }

        return 'CM-'.now()->format('Ymd').'-'.strtoupper(Str::random(10));
    }
}
