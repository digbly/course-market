<?php

namespace Modules\Lms\Services;

use App\Support\ThemeMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Cart;
use Modules\Lms\Models\CartItem;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\SubscriptionPlan;
use Modules\Lms\Support\Currency;

/**
 * Cart of a signed-in customer or a guest (identified by a session token).
 */
class CartService
{
    public function __construct(
        protected CouponService $coupons
    ) {}

    public function cart(): Cart
    {
        $userId = Auth::id();

        if ($userId !== null && $userId !== '') {
            return Cart::query()->firstOrCreate(['user_id' => (string) $userId]);
        }

        return Cart::query()->firstOrCreate(['session_key' => $this->guestKey()]);
    }

    public function guestKey(): string
    {
        $key = session('lms_cart_key');

        if (! is_string($key) || $key === '') {
            $key = (string) Str::uuid();
            session(['lms_cart_key' => $key]);
        }

        return $key;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lines(Cart $cart): array
    {
        $lines = [];

        foreach ($cart->items()->with([])->orderBy('created_at')->get() as $item) {
            $resolved = $this->resolveItem($item->item_type, $item->item_id);

            if ($resolved === null) {
                continue;
            }

            [$model, $basePrice, $name, $course, $thumbnail] = $resolved;

            $lines[] = [
                'item_type' => $item->item_type,
                'item_id' => $item->item_id,
                'cart_item_id' => $item->id,
                'course_id' => $course?->id,
                'category_id' => $course?->category_id,
                'instructor_id' => $course?->instructor_id,
                'base_price' => $basePrice,
                'price_base' => $basePrice,
                'quantity' => 1,
                'name' => $name,
                'thumbnail_url' => $thumbnail,
                'model' => $model,
            ];
        }

        return $lines;
    }

    public function add(string $itemType, string $itemId): CartItem
    {
        $itemType = strtolower(trim($itemType));

        if (! in_array($itemType, CartItem::TYPES, true)) {
            throw CommerceException::make('cart_item_invalid');
        }

        $cart = $this->cart();

        if ($cart->hasItem($itemType, $itemId)) {
            throw CommerceException::make('cart_item_duplicate');
        }

        $resolved = $this->resolveItem($itemType, $itemId, true);

        if ($resolved === null) {
            throw CommerceException::make('cart_item_unavailable');
        }

        $userId = Auth::id();

        if ($userId !== null && $itemType === CartItem::TYPE_COURSE) {
            $hasAccess = app(EnrollmentAccess::class)->hasAccess((string) $userId, (string) $itemId);

            if ($hasAccess) {
                throw CommerceException::make('already_enrolled');
            }
        }

        return $cart->items()->create([
            'item_type' => $itemType,
            'item_id' => $itemId,
        ]);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(?Cart $cart = null): void
    {
        $cart ??= $this->cart();
        $cart->items()->delete();
        $cart->update(['coupon_code' => null]);
    }

    public function removeCoupon(?Cart $cart = null): void
    {
        $cart ??= $this->cart();
        $cart->update(['coupon_code' => null]);
    }

    /**
     * Validate and store a coupon code on the cart.
     *
     * @return array<string, mixed>
     */
    public function applyCoupon(string $code, ?Cart $cart = null): array
    {
        $cart ??= $this->cart();
        $quote = $this->coupons->validate($code, $this->couponLines($cart), $this->userId());

        if (! $quote['valid']) {
            throw new CommerceException((string) $quote['message']);
        }

        $cart->update(['coupon_code' => $quote['code']]);

        return $quote;
    }

    public function currency(): string
    {
        $selected = session('lms_currency');

        if (is_string($selected) && Currency::isActive($selected)) {
            return strtoupper($selected);
        }

        return Currency::base();
    }

    public function setCurrency(string $code): string
    {
        $code = Currency::assertActive($code);
        session(['lms_currency' => $code]);

        return $code;
    }

    public function exchangeRate(string $currency): string
    {
        $currency = strtoupper(trim($currency));

        if ($currency === Currency::base()) {
            return '1';
        }

        $rate = Currency::rate($currency);

        if ($rate === null) {
            throw CommerceException::make('currency_unavailable');
        }

        return $rate;
    }

    /**
     * Cart totals in base and presentment currency.
     *
     * @return array<string, mixed>
     */
    public function summary(?Cart $cart = null, ?string $currency = null): array
    {
        $cart ??= $this->cart();
        $currency = $currency !== null && $currency !== '' ? strtoupper($currency) : $this->currency();

        if (! Currency::isActive($currency)) {
            $currency = Currency::base();
        }

        $rate = $this->exchangeRate($currency);
        $userId = $this->userId();

        $items = [];
        $subtotalBase = 0;
        $couponLines = [];

        foreach ($cart->items()->orderBy('created_at')->get() as $item) {
            $resolved = $this->resolveItem($item->item_type, $item->item_id);

            if ($resolved === null) {
                $items[] = [
                    'id' => $item->id,
                    'item_type' => $item->item_type,
                    'item_id' => $item->item_id,
                    'type_label' => __('lms_commerce.types.'.$item->item_type),
                    'name' => __('lms_commerce.cart.unavailable_item'),
                    'price_base' => 0,
                    'price' => 0,
                    'thumbnail_url' => null,
                    'url' => '#',
                    'available' => false,
                    'quantity' => 1,
                ];

                continue;
            }

            [$model, $basePrice, $name, $course, $thumbnail] = $resolved;
            $price = Currency::convertFromBaseWithRate($basePrice, $currency, $rate);
            $subtotalBase += $basePrice;

            $items[] = [
                'id' => $item->id,
                'item_type' => $item->item_type,
                'item_id' => $item->item_id,
                'type_label' => __('lms_commerce.types.'.$item->item_type),
                'name' => $name,
                'price_base' => $basePrice,
                'price' => $price,
                'thumbnail_url' => $thumbnail,
                'url' => $this->itemUrl($item->item_type, $model),
                'available' => true,
                'quantity' => 1,
                'course' => $course,
            ];

            $couponLines[] = [
                'item_type' => $item->item_type,
                'item_id' => $item->item_id,
                'course_id' => $course?->id,
                'category_id' => $course?->category_id,
                'instructor_id' => $course?->instructor_id,
                'base_price' => $basePrice,
                'quantity' => 1,
            ];
        }

        $discountBase = 0;
        $couponError = null;
        $couponValid = false;

        if (filled($cart->coupon_code) && $couponLines !== []) {
            $quote = $this->coupons->validate($cart->coupon_code, $couponLines, $userId);
            $couponValid = $quote['valid'];
            $discountBase = $quote['valid'] ? (int) $quote['discount_base'] : 0;
            $couponError = $quote['valid'] ? null : (string) $quote['message'];
        } elseif (filled($cart->coupon_code)) {
            $couponError = CommerceException::make('coupon_invalid')->getMessage();
        }

        $subtotal = 0;

        foreach ($items as $entry) {
            if ($entry['available']) {
                $subtotal += (int) $entry['price'];
            }
        }

        $discount = $discountBase > 0
            ? min($subtotal, Currency::convertFromBaseWithRate($discountBase, $currency, $rate))
            : 0;

        return [
            'cart' => $cart,
            'items' => $items,
            'currency' => $currency,
            'base_currency' => Currency::base(),
            'exchange_rate' => $rate,
            'subtotal_base' => $subtotalBase,
            'discount_base' => $discountBase,
            'total_base' => max(0, $subtotalBase - $discountBase),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => max(0, $subtotal - $discount),
            'coupon_code' => $cart->coupon_code,
            'coupon_valid' => $couponValid,
            'coupon_error' => $couponError,
            'count' => count(array_filter($items, fn ($entry) => $entry['available'])),
        ];
    }

    /**
     * Coupon context lines for the cart.
     *
     * @return list<array<string, mixed>>
     */
    public function couponLines(Cart $cart): array
    {
        $lines = [];

        foreach ($this->lines($cart) as $line) {
            $lines[] = [
                'item_type' => $line['item_type'],
                'item_id' => $line['item_id'],
                'course_id' => $line['course_id'],
                'category_id' => $line['category_id'],
                'instructor_id' => $line['instructor_id'],
                'base_price' => $line['base_price'],
                'quantity' => 1,
            ];
        }

        return $lines;
    }

    public function userId(): ?string
    {
        $id = Auth::id();

        return $id !== null && $id !== '' ? (string) $id : null;
    }

    public function itemBelongsToCart(CartItem $item, Cart $cart): bool
    {
        return (string) $item->cart_id === (string) $cart->id;
    }

    /**
     * Resolve a purchasable model to [model, base price, name, course|null, thumbnail].
     *
     * @return array{0: Model, 1: int, 2: string, 3: ?Course, 4: ?string}|null
     */
    public function resolveItem(string $itemType, string $itemId, bool $strict = false): ?array
    {
        $itemType = strtolower(trim($itemType));

        if ($itemType === CartItem::TYPE_COURSE) {
            $course = Course::query()->with('translations')->find($itemId);

            if (! $course || ! $course->isPublic()) {
                return null;
            }

            $fallback = ThemeMedia::coursePlaceholder($course->displaySlug());

            return [$course, (int) $course->effectivePrice(), $course->displayName(), $course, $course->thumbnailUrl($fallback) ?? $fallback];
        }

        if ($itemType === CartItem::TYPE_BUNDLE && class_exists(Bundle::class)) {
            $bundle = Bundle::query()->with('translations')->find($itemId);

            if (! $bundle || ! $bundle->isPublished()) {
                return null;
            }

            $fallback = ThemeMedia::asset('bundle-placeholder.svg');

            return [$bundle, max(0, (int) $bundle->price), $bundle->displayName(), null, $bundle->thumbnailUrl($fallback) ?? $fallback];
        }

        if ($itemType === CartItem::TYPE_SUBSCRIPTION_PLAN && class_exists(SubscriptionPlan::class)) {
            $plan = SubscriptionPlan::query()->with('translations')->find($itemId);

            if (! $plan || ! $plan->is_active) {
                return null;
            }

            return [$plan, max(0, (int) $plan->price), $plan->displayName(), null, null];
        }

        return null;
    }

    protected function itemUrl(string $itemType, Model $model): string
    {
        if ($itemType === CartItem::TYPE_COURSE && method_exists($model, 'displaySlug')) {
            return CommerceUrl::routeOr('courses.show', $model->displaySlug());
        }

        if ($itemType === CartItem::TYPE_BUNDLE && method_exists($model, 'displaySlug')) {
            return CommerceUrl::routeOr('bundles.show', $model->displaySlug());
        }

        if ($itemType === CartItem::TYPE_SUBSCRIPTION_PLAN) {
            return CommerceUrl::routeOr('pricing', []);
        }

        return '#';
    }
}
