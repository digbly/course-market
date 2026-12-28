<?php

namespace Modules\Lms\Tests\Feature\Commerce;

use Digbly\Core\Facades\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Lms\Actions\PlaceOrder;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Models\Cart;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\CouponUsage;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\CartService;
use Modules\Lms\Services\CheckoutService;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\CouponService;

class CartCouponCheckoutTest extends TestCase
{
    public function test_cart_add_duplicate_unavailable_remove_and_ownership(): void
    {
        $user = $this->user();
        $course = $this->course(5000);
        $draft = $this->course(3000, null, ['status' => 'draft', 'published_at' => null]);
        $bundle = $this->bundle(9000, [$course->id]);
        $plan = $this->plan(1500);
        $this->actingAs($user, 'web');

        $cart = app(CartService::class);
        $item = $cart->add('course', $course->id);
        $this->assertSame($course->id, $item->item_id);
        $this->assertSame(1, $cart->cart()->itemsCount());

        try {
            $cart->add('course', $course->id);
            $this->fail('Duplicate course item was allowed.');
        } catch (CommerceException $exception) {
            $this->assertStringContainsString('already', strtolower($exception->getMessage()));
        }

        try {
            $cart->add('course', $draft->id);
            $this->fail('Draft course was added.');
        } catch (CommerceException) {
        }

        try {
            $cart->add('unknown', $course->id);
            $this->fail('Unknown item type was added.');
        } catch (CommerceException) {
        }

        $cart->add('bundle', $bundle->id);
        $cart->add('subscription_plan', $plan->id);
        $this->assertSame(3, $cart->cart()->itemsCount());

        $summary = $cart->summary();
        $this->assertSame(5000 + 9000 + 1500, $summary['subtotal_base']);
        $this->assertSame(3, $summary['count']);

        $cart->remove($item);
        $this->assertFalse($cart->cart()->hasItem('course', $course->id));

        $other = $this->user();
        $this->actingAs($other, 'web');
        $otherCart = $cart->cart();
        $otherItem = $cart->add('course', $course->id);
        $userCart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertFalse($cart->itemBelongsToCart($otherItem, $userCart));
        $this->assertTrue($cart->itemBelongsToCart($otherItem, $otherCart));
    }

    public function test_cart_blocks_courses_already_owned(): void
    {
        $user = $this->user();
        $course = $this->course(5000);
        app(EnrollmentAccess::class)->grant($user->id, $course->id, 'order', 'seed');
        $this->actingAs($user, 'web');

        $this->expectException(CommerceException::class);
        app(CartService::class)->add('course', $course->id);
    }

    public function test_coupon_validation_rules(): void
    {
        $service = app(CouponService::class);
        $user = $this->user();
        $instructor = $this->instructorUser();
        $category = $this->category();
        $courseA = $this->course(10000, $instructor, ['category_id' => $category->id]);
        $courseB = $this->course(3000, $instructor);
        $lines = [[
            'item_type' => 'course',
            'item_id' => $courseA->id,
            'course_id' => $courseA->id,
            'category_id' => $category->id,
            'instructor_id' => $instructor->id,
            'base_price' => 10000,
            'quantity' => 1,
        ]];
        $mixedLines = [$lines[0], [
            'item_type' => 'course',
            'item_id' => $courseB->id,
            'course_id' => $courseB->id,
            'category_id' => null,
            'instructor_id' => $instructor->id,
            'base_price' => 3000,
            'quantity' => 1,
        ]];

        $percent = $this->coupon(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10]);
        $quote = $service->validate('save10', $lines, $user->id);
        $this->assertTrue($quote['valid']);
        $this->assertSame(1000, $quote['discount_base']);
        $this->assertSame('platform', $quote['discount_bearer']);

        $fixed = $this->coupon(['code' => 'FIXED', 'type' => 'fixed', 'value' => 1500, 'min_subtotal' => 10000, 'max_discount' => 1200]);
        $this->assertSame(1200, $service->validate('FIXED', $lines, $user->id)['discount_base']);

        $min = $this->coupon(['code' => 'MIN', 'type' => 'percent', 'value' => 10, 'min_subtotal' => 20000]);
        $this->assertSame('coupon_min_subtotal', $service->validate('MIN', $lines, $user->id)['error']);

        $capped = $this->coupon(['code' => 'CAP', 'type' => 'percent', 'value' => 50, 'max_discount' => 1000]);
        $this->assertSame(1000, $service->validate('CAP', $lines, $user->id)['discount_base']);

        $exhausted = $this->coupon(['code' => 'USED', 'type' => 'percent', 'value' => 10, 'usage_limit' => 2, 'used_count' => 2]);
        $this->assertSame('coupon_exhausted', $service->validate('USED', $lines, $user->id)['error']);

        $perUser = $this->coupon(['code' => 'PERUSER', 'type' => 'percent', 'value' => 10, 'per_user_limit' => 1]);
        CouponUsage::query()->create(['coupon_id' => $perUser->id, 'user_id' => $user->id, 'discount_amount' => 500]);
        $this->assertSame('coupon_user_limit', $service->validate('PERUSER', $lines, $user->id)['error']);
        $this->assertTrue($service->validate('PERUSER', $lines, $this->user()->id)['valid']);

        $firstOnly = $this->coupon(['code' => 'FIRST', 'type' => 'percent', 'value' => 10, 'first_order_only' => true]);
        $this->assertTrue($service->validate('FIRST', $lines, $user->id)['valid']);
        $this->paidOrder($user, 5000);
        $this->assertSame('coupon_first_order_only', $service->validate('FIRST', $lines, $user->id)['error']);

        $expired = $this->coupon(['code' => 'OLD', 'type' => 'percent', 'value' => 10, 'expires_at' => now()->subDay()]);
        $this->assertSame('coupon_expired', $service->validate('OLD', $lines, $user->id)['error']);
        $future = $this->coupon(['code' => 'SOON', 'type' => 'percent', 'value' => 10, 'starts_at' => now()->addDay()]);
        $this->assertSame('coupon_not_started', $service->validate('SOON', $lines, $user->id)['error']);
        $inactive = $this->coupon(['code' => 'OFF', 'type' => 'percent', 'value' => 10, 'is_active' => false]);
        $this->assertSame('coupon_invalid', $service->validate('OFF', $lines, $user->id)['error']);
        $this->assertFalse($service->validate('', $lines, $user->id)['valid']);
    }

    public function test_coupon_scoping_and_instructor_bearer(): void
    {
        $service = app(CouponService::class);
        $user = $this->user();
        $instructor = $this->instructorUser();
        $category = $this->category();
        $courseA = $this->course(10000, $instructor, ['category_id' => $category->id]);
        $courseB = $this->course(3000, $this->instructorUser());
        $courseC = $this->course(4000, $this->instructorUser());
        $lines = [[
            'item_type' => 'course',
            'item_id' => $courseA->id,
            'course_id' => $courseA->id,
            'category_id' => $category->id,
            'instructor_id' => $instructor->id,
            'base_price' => 10000,
            'quantity' => 1,
        ], [
            'item_type' => 'course',
            'item_id' => $courseB->id,
            'course_id' => $courseB->id,
            'category_id' => null,
            'instructor_id' => $courseB->instructor_id,
            'base_price' => 3000,
            'quantity' => 1,
        ]];

        $courseCoupon = $this->coupon(['code' => 'COURSE', 'type' => 'percent', 'value' => 10, 'applies_to' => 'courses']);
        DB::table('lms_coupon_courses')->insert(['coupon_id' => $courseCoupon->id, 'course_id' => $courseA->id]);
        $quote = $service->validate('COURSE', $lines, $user->id);
        $this->assertTrue($quote['valid']);
        $this->assertSame(1000, $quote['discount_base']);
        $this->assertSame(10000, $quote['eligible_subtotal']);

        $otherCourse = $this->coupon(['code' => 'OTHER', 'type' => 'percent', 'value' => 10, 'applies_to' => 'courses']);
        DB::table('lms_coupon_courses')->insert(['coupon_id' => $otherCourse->id, 'course_id' => $courseC->id]);
        $this->assertSame('coupon_not_applicable', $service->validate('OTHER', $lines, $user->id)['error']);

        $categoryCoupon = $this->coupon(['code' => 'CAT', 'type' => 'fixed', 'value' => 500, 'applies_to' => 'categories']);
        DB::table('lms_coupon_categories')->insert(['coupon_id' => $categoryCoupon->id, 'category_id' => $category->id]);
        $quote = $service->validate('CAT', $lines, $user->id);
        $this->assertTrue($quote['valid']);
        $this->assertSame(500, $quote['discount_base']);
        $this->assertSame(10000, $quote['eligible_subtotal']);

        $instructorCoupon = $this->coupon([
            'code' => 'INST',
            'type' => 'percent',
            'value' => 10,
            'applies_to' => 'instructor',
            'instructor_id' => $instructor->id,
            'discount_bearer' => 'instructor',
        ]);
        $quote = $service->validate('INST', $lines, $user->id);
        $this->assertTrue($quote['valid']);
        $this->assertSame('instructor', $quote['discount_bearer']);
        $this->assertSame(1000, $quote['discount_base']);
    }

    public function test_checkout_converts_currency_snapshots_prices_and_initiates_stripe(): void
    {
        Setting::set('lms_base_currency', 'USD');
        $this->activateCurrency('EUR', '0.5');
        Http::fake([
            'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_eur', 'url' => 'https://checkout.stripe.test/cs_eur'], 200),
        ]);

        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(10000, $instructor);
        $method = $this->paymentMethod('stripe');
        $this->coupon(['code' => 'TEN', 'type' => 'percent', 'value' => 10]);
        $this->actingAs($user, 'web');

        $cart = app(CartService::class);
        $cart->add('course', $course->id);
        $cart->applyCoupon('TEN');
        $cart->setCurrency('EUR');

        $summary = $cart->summary();
        $this->assertSame('EUR', $summary['currency']);
        $this->assertSame(10000, $summary['subtotal_base']);
        $this->assertSame(1000, $summary['discount_base']);
        $this->assertSame(5000, $summary['subtotal']);
        $this->assertSame(500, $summary['discount']);
        $this->assertSame(4500, $summary['total']);

        $result = app(CheckoutService::class)->checkout($user, [
            'payment_method_id' => $method->id,
            'name' => 'Jane Student',
            'email' => 'jane@example.test',
        ]);

        $order = $result['order'];
        $this->assertSame('https://checkout.stripe.test/cs_eur', $result['redirect_url']);
        $this->assertFalse($result['free']);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame('EUR', $order->currency);
        $this->assertEquals(0.5, (float) $order->exchange_rate);
        $this->assertSame(5000, $order->subtotal);
        $this->assertSame(500, $order->discount_total);
        $this->assertSame(4500, $order->total);
        $this->assertSame(10000, $order->base_subtotal);
        $this->assertSame(1000, $order->base_discount_total);
        $this->assertSame(9000, $order->base_total);
        $this->assertSame('TEN', $order->coupon_code);
        $this->assertNotNull($order->coupon_id);
        $this->assertSame($method->id, $order->payment_method_id);
        $this->assertSame('jane@example.test', $order->email);
        $this->assertMatchesRegularExpression('/^CM-\d{8}-[A-Z0-9]{6}$/', $order->number);

        $item = $order->items()->sole();
        $this->assertSame($course->id, $item->item_id);
        $this->assertSame('course', $item->item_type);
        $this->assertSame($instructor->id, $item->instructor_id);
        $this->assertSame(5000, $item->price);
        $this->assertSame(10000, $item->base_price);
        $this->assertSame(500, $item->discount_amount);
        $this->assertSame(4500, $item->total);
        $this->assertSame(2000, $item->commission_amount);
        $this->assertSame(8000, $item->instructor_earnings);
        $this->assertSame(2000, $item->platform_earnings);
        $this->assertSame('platform', $item->commission_policy['discount_bearer']);

        $payment = Payment::query()->sole();
        $this->assertSame('stripe', $payment->gateway);
        $this->assertSame('cs_eur', $payment->reference);
        $this->assertSame(4500, $payment->amount);
        $this->assertSame('EUR', $payment->currency);
        $this->assertSame(9000, $payment->base_amount);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame('https://checkout.stripe.test/cs_eur', $payment->redirect_url);
        $this->assertTrue($payment->expires_at->isFuture());

        $this->assertSame(0, $cart->cart()->items()->count());
        $this->assertNull($cart->cart()->coupon_code);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
            && str_contains($request->body(), '4500')
            && str_contains($request->body(), 'eur'));
    }

    public function test_instructor_bearer_coupon_reduces_instructor_earnings(): void
    {
        Setting::set('lms_base_currency', 'USD');
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_inst', 'url' => 'https://stripe.test/inst'], 200)]);

        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(10000, $instructor);
        $method = $this->paymentMethod('stripe');
        $this->coupon(['code' => 'INST10', 'type' => 'percent', 'value' => 10, 'discount_bearer' => 'instructor']);
        $this->actingAs($user, 'web');

        $cart = app(CartService::class);
        $cart->add('course', $course->id);
        $cart->applyCoupon('INST10');
        $order = app(PlaceOrder::class)->handle($user, $cart->cart(), ['payment_method_id' => $method->id]);

        $item = $order->items()->sole();
        // Commission base is 10000 - 1000 = 9000; 20% platform = 1800.
        $this->assertSame(1800, $item->commission_amount);
        $this->assertSame(7200, $item->instructor_earnings);
        $this->assertSame(1800, $item->platform_earnings);
        $this->assertSame('instructor', $item->commission_policy['discount_bearer']);
        $this->assertSame(1000, $item->commission_policy['discount_base']);
        $this->assertSame(9000, $item->commission_policy['commission_base']);
    }

    public function test_checkout_revalidates_coupon_server_side(): void
    {
        $user = $this->user();
        $course = $this->course(5000);
        $method = $this->paymentMethod('stripe');
        $this->coupon(['code' => 'EXPIRED', 'type' => 'percent', 'value' => 10, 'expires_at' => now()->subDay()]);
        $this->actingAs($user, 'web');

        $cart = app(CartService::class);
        $cart->add('course', $course->id);
        $cart->cart()->update(['coupon_code' => 'EXPIRED']);

        try {
            app(CheckoutService::class)->checkout($user, ['payment_method_id' => $method->id]);
            $this->fail('Expired coupon passed checkout.');
        } catch (CommerceException $exception) {
            $this->assertStringContainsString('expired', strtolower($exception->getMessage()));
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, $cart->cart()->items()->count());
    }

    public function test_zero_total_order_completes_free_and_grants_enrollment(): void
    {
        Event::fake([OrderPaid::class]);
        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(0, $instructor);
        $this->actingAs($user, 'web');

        $cart = app(CartService::class);
        $cart->add('course', $course->id);

        $result = app(CheckoutService::class)->checkout($user, []);

        $order = $result['order'];
        $this->assertTrue($result['free']);
        $this->assertNull($result['redirect_url']);
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(0, $order->total);
        $this->assertSame(0, Payment::query()->count());
        $this->assertNull($order->payment_method_id);

        $item = $order->items()->sole();
        $this->assertSame(0, $item->instructor_earnings);

        $enrollment = Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->sole();
        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
        $this->assertSame('order', $enrollment->source);
        $this->assertSame($item->id, $enrollment->source_id);

        Event::assertDispatched(OrderPaid::class, fn ($event) => $event->order->id === $order->id);
        $this->assertTrue(UserNotification::query()->where('user_id', $user->id)->where('event', 'order.paid')->exists());
        $this->assertSame(0, $cart->cart()->items()->count());
    }

    public function test_cart_and_checkout_http_routes(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_http', 'url' => 'https://stripe.test/http'], 200)]);
        $user = $this->user();
        $course = $this->course(5000);
        $method = $this->paymentMethod('stripe');

        $this->actingAs($user, 'web')
            ->post(route('frontend.cart.items.store'), ['item_type' => 'course', 'item_id' => $course->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($user, 'web')->post(route('frontend.cart.coupon.store'), ['code' => 'nope'])->assertSessionHas('error');

        $response = $this->actingAs($user, 'web')->post(route('frontend.checkout.store'), [
            'payment_method_id' => $method->id,
            'name' => 'Buyer',
            'email' => 'buyer@example.test',
        ]);

        $response->assertRedirect('https://stripe.test/http');
        $order = Order::query()->sole();
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertTrue(Route::has('frontend.checkout.result'));
        $this->assertSame(
            url('/checkout/result/'.$order->number),
            route('frontend.checkout.result', ['order' => $order->number])
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function coupon(array $attributes): Coupon
    {
        return Coupon::query()->create(array_merge([
            'code' => 'C'.strtoupper(Str::random(6)),
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'is_active' => true,
            'applies_to' => Coupon::APPLIES_TO_ALL,
            'discount_bearer' => Coupon::BEARER_PLATFORM,
        ], $attributes));
    }

    protected function paidOrder($user, int $baseTotal = 5000): Order
    {
        return Order::query()->create([
            'number' => 'ORD-'.strtoupper(Str::random(8)),
            'user_id' => $user->id,
            'email' => $user->email,
            'status' => Order::STATUS_PAID,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'subtotal' => $baseTotal,
            'discount_total' => 0,
            'total' => $baseTotal,
            'base_subtotal' => $baseTotal,
            'base_discount_total' => 0,
            'base_total' => $baseTotal,
            'paid_at' => now(),
        ]);
    }
}
