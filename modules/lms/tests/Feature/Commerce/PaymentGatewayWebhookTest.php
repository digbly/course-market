<?php

namespace Modules\Lms\Tests\Feature\Commerce;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\CouponUsage;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentEvent;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Payments\PaymentManager;
use Modules\Lms\Services\CommerceException;

class PaymentGatewayWebhookTest extends TestCase
{
    public function test_stripe_checkout_session_is_created_with_order_currency_and_reused(): void
    {
        Http::fake([
            'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_1', 'url' => 'https://stripe.test/pay'], 200),
        ]);
        $user = $this->user();
        $method = $this->paymentMethod('stripe');
        $order = $this->orderFor($user, $method, 5000);
        $payments = app(PaymentManager::class);

        $first = $payments->pay($order, 'https://market.test/result', 'https://market.test/cancel');
        $second = $payments->pay($order, 'https://market.test/result', 'https://market.test/cancel');

        $this->assertSame('https://stripe.test/pay', $first->redirectUrl);
        $this->assertSame($first->redirectUrl, $second->redirectUrl);
        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($order) {
            $data = $request->data();

            return $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
                && ($data['mode'] ?? null) === 'payment'
                && (int) ($data['line_items'][0]['price_data']['unit_amount'] ?? 0) === 5000
                && ($data['line_items'][0]['price_data']['currency'] ?? null) === 'usd'
                && ($data['client_reference_id'] ?? null) === $order->id
                && ($data['success_url'] ?? null) === 'https://market.test/result'
                && ($data['cancel_url'] ?? null) === 'https://market.test/cancel';
        });

        $payment = Payment::query()->sole();
        $this->assertSame('stripe', $payment->gateway);
        $this->assertSame('cs_1', $payment->reference);
        $this->assertSame(5000, $payment->amount);
        $this->assertSame('USD', $payment->currency);
        $this->assertSame(5000, $payment->base_amount);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame($order->user_id, $payment->user_id);
        $this->assertSame($method->id, $payment->payment_method_id);
        $this->assertTrue($payment->expires_at->greaterThan(now()->addHours(23)));
    }

    public function test_stripe_close_and_currency_support(): void
    {
        Http::fake(['api.stripe.com/v1/checkout/sessions/*' => Http::response(['id' => 'cs_1', 'status' => 'expired'], 200)]);
        $method = $this->paymentMethod('stripe');
        $order = $this->orderFor($this->user(), $method, 5000);
        $payment = $order->payments()->create([
            'gateway' => 'stripe',
            'reference' => 'cs_1',
            'amount' => 5000,
            'currency' => 'USD',
            'status' => Payment::STATUS_PENDING,
            'payment_method_id' => $method->id,
        ]);

        app(PaymentManager::class)->closePending($order);
        $this->assertSame(Payment::STATUS_CANCELLED, $payment->fresh()->status);

        $stripe = app(PaymentManager::class)->get('stripe');
        $paypal = app(PaymentManager::class)->get('paypal');
        $this->assertTrue($stripe->supportsCurrency('VND'));
        $this->assertFalse($paypal->supportsCurrency('VND'));
        $this->assertTrue($paypal->supportsCurrency('USD'));
    }

    public function test_payment_manager_rejects_unavailable_method_or_currency(): void
    {
        $user = $this->user();
        $paypal = $this->paymentMethod('paypal');
        $order = $this->orderFor($user, $paypal, 5000, 'VND');

        $this->assertSame(0, app(PaymentManager::class)->available('VND')->count());

        try {
            app(PaymentManager::class)->pay($order, 'https://market.test/ok', 'https://market.test/no');
            $this->fail('PayPal was used for VND.');
        } catch (CommerceException $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }

        $order->update(['status' => Order::STATUS_CANCELLED]);
        $this->expectException(CommerceException::class);
        app(PaymentManager::class)->pay($order->fresh(), 'https://market.test/ok', 'https://market.test/no');
    }

    public function test_paypal_order_is_created_with_decimal_amount_and_approval_link(): void
    {
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'pp-token', 'expires_in' => 3600], 200),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'PP1',
                'status' => 'CREATED',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://paypal.test/approve/PP1'],
                ],
            ], 201),
        ]);

        $method = $this->paymentMethod('paypal');
        $order = $this->orderFor($this->user(), $method, 1234);
        $payments = app(PaymentManager::class);

        $intent = $payments->pay($order, 'https://market.test/result', 'https://market.test/cancel');
        $again = $payments->pay($order, 'https://market.test/result', 'https://market.test/cancel');

        $this->assertSame('https://paypal.test/approve/PP1', $intent->redirectUrl);
        $this->assertSame($intent->redirectUrl, $again->redirectUrl);

        Http::assertSent(fn ($request) => $request->url() === 'https://api-m.sandbox.paypal.com/v1/oauth2/token'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('client-id:paypal-secret')));
        Http::assertSent(fn ($request) => $request->url() === 'https://api-m.sandbox.paypal.com/v2/checkout/orders'
            && $request['intent'] === 'CAPTURE'
            && $request['purchase_units'][0]['amount']['currency_code'] === 'USD'
            && $request['purchase_units'][0]['amount']['value'] === '12.34'
            && $request['purchase_units'][0]['invoice_id'] === $order->number
            && $request['application_context']['return_url'] === 'https://market.test/result'
            && $request['application_context']['cancel_url'] === 'https://market.test/cancel');
        Http::assertSentCount(2);

        $payment = Payment::query()->sole();
        $this->assertSame('paypal', $payment->gateway);
        $this->assertSame('PP1', $payment->reference);
        $this->assertSame(1234, $payment->amount);
        $this->assertSame('https://paypal.test/approve/PP1', $payment->redirect_url);
        $this->assertTrue($payment->expires_at->greaterThan(now()->addHours(2)));
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
    }

    public function test_stripe_webhook_verifies_signature_amount_and_idempotency(): void
    {
        Event::fake([OrderPaid::class]);
        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(5000, $instructor);
        $method = $this->paymentMethod('stripe');
        $coupon = Coupon::query()->create([
            'code' => 'TEN',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'is_active' => true,
            'applies_to' => Coupon::APPLIES_TO_ALL,
            'discount_bearer' => Coupon::BEARER_PLATFORM,
        ]);
        $order = $this->orderFor($user, $method, 5000, 'USD', $course, ['coupon_id' => $coupon->id, 'coupon_code' => 'TEN']);
        $payment = $this->paymentFor($order, $method, 'stripe', 'cs_1', 5000, 'USD');

        // Bad signature is rejected and nothing is logged.
        $this->postStripe($method->id, $this->stripeEvent('checkout.session.completed', 5000, 'usd', 'cs_1', [], 'evt_bad_sig'), 'wrong')->assertStatus(400);
        $this->assertSame(0, PaymentEvent::query()->count());

        // Amount mismatch is acknowledged but does not settle.
        $this->postStripe($method->id, $this->stripeEvent('checkout.session.completed', 1, 'usd', 'cs_1', [], 'evt_mismatch'))->assertOk();
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);
        $this->assertSame(PaymentEvent::STATUS_PROCESSED, PaymentEvent::query()->where('external_id', 'evt_mismatch')->sole()->status);

        // Valid paid event settles the order.
        $this->postStripe($method->id, $this->stripeEvent('checkout.session.completed', 5000, 'usd', 'cs_1', [], 'evt_paid'))->assertOk();

        $order->refresh();
        $payment->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(Payment::STATUS_SUCCEEDED, $payment->status);
        $this->assertSame('pi_test', $payment->metadata['stripe_payment_intent']);

        $enrollment = Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->sole();
        $this->assertSame(Enrollment::STATUS_ACTIVE, $enrollment->status);
        $this->assertSame('order', $enrollment->source);

        // 20% commission on 5000 = 1000, instructor earns 4000 pending (hold period).
        $wallet = Wallet::query()->where('user_id', $instructor->id)->where('kind', 'instructor')->sole();
        $this->assertSame(4000, $wallet->pending_balance);
        $this->assertSame(0, $wallet->available_balance);
        $entry = $wallet->ledgerEntries()->where('reference_id', $order->items()->sole()->id)->sole();
        $this->assertNotNull($entry->available_at);
        $this->assertTrue($entry->available_at->isFuture());

        $this->assertSame(1, $coupon->fresh()->used_count);
        $usage = CouponUsage::query()->where('order_id', $order->id)->sole();
        $this->assertSame($coupon->id, $usage->coupon_id);

        Event::assertDispatched(OrderPaid::class, fn ($event) => $event->order->id === $order->id);
        $this->assertTrue(UserNotification::query()->where('user_id', $user->id)->where('event', 'order.paid')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'order.paid')->exists());

        $paidAt = $order->paid_at;
        $this->travel(1)->minutes();
        $this->postStripe($method->id, $this->stripeEvent('checkout.session.completed', 5000, 'usd', 'cs_1', [], 'evt_paid'))->assertOk();
        $this->assertEquals($paidAt, $order->fresh()->paid_at);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(4000, $wallet->fresh()->pending_balance);
        $this->assertSame(1, CouponUsage::query()->where('order_id', $order->id)->count());

        // Same event id with a different type is still ignored.
        $this->postStripe($method->id, $this->stripeEvent('checkout.session.expired', 5000, 'usd', 'cs_1', [], 'evt_paid'))->assertOk();
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_stripe_expired_and_failed_events_cancel_order(): void
    {
        $method = $this->paymentMethod('stripe');
        $user = $this->user();
        $order = $this->orderFor($user, $method, 5000);
        $payment = $this->paymentFor($order, $method, 'stripe', 'cs_1', 5000, 'USD');

        $this->postStripe($method->id, $this->stripeEvent('checkout.session.expired', 5000, 'usd', 'cs_1', [], 'evt_expired'))->assertOk();

        $this->assertSame(Payment::STATUS_CANCELLED, $payment->fresh()->status);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->cancelled_at);
        $this->assertTrue(UserNotification::query()->where('user_id', $user->id)->where('event', 'payment.failed')->exists());

        $secondOrder = $this->orderFor($this->user(), $method, 5000);
        $secondPayment = $this->paymentFor($secondOrder, $method, 'stripe', 'cs_2', 5000, 'USD');
        $this->postStripe($method->id, $this->stripeEvent('checkout.session.async_payment_failed', 5000, 'usd', 'cs_2', ['payment_status' => 'unpaid'], 'evt_failed'))->assertOk();
        $this->assertSame(Payment::STATUS_FAILED, $secondPayment->fresh()->status);
        $this->assertSame(Order::STATUS_CANCELLED, $secondOrder->fresh()->status);
    }

    public function test_paypal_approval_capture_and_capture_completed_settle_order_once(): void
    {
        Event::fake([OrderPaid::class]);
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'pp-token', 'expires_in' => 3600], 200),
            'api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
            'api-m.sandbox.paypal.com/v2/checkout/orders/PP1/capture' => Http::response(['id' => 'PP1', 'status' => 'COMPLETED'], 201),
        ]);

        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(5000, $instructor);
        $method = $this->paymentMethod('paypal');
        $order = $this->orderFor($user, $method, 5000, 'USD', $course);
        $payment = $this->paymentFor($order, $method, 'paypal', 'PP1', 5000, 'USD');

        $approved = [
            'id' => 'evt_approve',
            'event_type' => 'CHECKOUT.ORDER.APPROVED',
            'resource' => ['id' => 'PP1', 'status' => 'APPROVED'],
        ];
        $this->postJson('/lms/webhooks/paypal/'.$method->id, $approved)->assertOk();
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v2/checkout/orders/PP1/capture'));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/notifications/verify-webhook-signature')
            && $request['webhook_id'] === 'wh-id');

        $capture = [
            'id' => 'evt_capture',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAP-1',
                'amount' => ['value' => '50.00', 'currency_code' => 'USD'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'PP1']],
            ],
        ];
        $this->postJson('/lms/webhooks/paypal/'.$method->id, $capture)->assertOk();

        $payment->refresh();
        $order->refresh();
        $this->assertSame(Payment::STATUS_SUCCEEDED, $payment->status);
        $this->assertSame('CAP-1', $payment->metadata['paypal_capture_id']);
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame(Enrollment::STATUS_ACTIVE, Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->sole()->status);
        $wallet = Wallet::query()->where('user_id', $instructor->id)->sole();
        $this->assertSame(4000, $wallet->pending_balance);
        Event::assertDispatchedTimes(OrderPaid::class, 1);

        // Duplicate capture event is acknowledged without another credit.
        $this->postJson('/lms/webhooks/paypal/'.$method->id, $capture)->assertOk();
        $this->assertSame(4000, $wallet->fresh()->pending_balance);
        Event::assertDispatchedTimes(OrderPaid::class, 1);

        // Amount mismatch does not settle a fresh order.
        $otherOrder = $this->orderFor($this->user(), $method, 5000, 'USD');
        $otherPayment = $this->paymentFor($otherOrder, $method, 'paypal', 'PP2', 5000, 'USD');
        $this->postJson('/lms/webhooks/paypal/'.$method->id, [
            'id' => 'evt_bad_amount',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAP-2',
                'amount' => ['value' => '49.99', 'currency_code' => 'USD'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'PP2']],
            ],
        ])->assertOk();
        $this->assertSame(Order::STATUS_PENDING, $otherOrder->fresh()->status);
        $this->assertSame(Payment::STATUS_PENDING, $otherPayment->fresh()->status);
    }

    public function test_paypal_webhook_does_not_capture_cancelled_order_and_handles_declined(): void
    {
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'pp-token', 'expires_in' => 3600], 200),
            'api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
            'api-m.sandbox.paypal.com/v2/checkout/orders/*' => Http::response(['status' => 'COMPLETED'], 201),
        ]);

        $method = $this->paymentMethod('paypal');
        $cancelledOrder = $this->orderFor($this->user(), $method, 5000, 'USD', null, ['status' => Order::STATUS_CANCELLED]);
        $this->paymentFor($cancelledOrder, $method, 'paypal', 'PP_CANCELLED', 5000, 'USD');

        $this->postJson('/lms/webhooks/paypal/'.$method->id, [
            'id' => 'evt_approve_cancelled',
            'event_type' => 'CHECKOUT.ORDER.APPROVED',
            'resource' => ['id' => 'PP_CANCELLED'],
        ])->assertOk();
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/v2/checkout/orders/PP_CANCELLED/capture'));

        $order = $this->orderFor($this->user(), $method, 5000, 'USD');
        $payment = $this->paymentFor($order, $method, 'paypal', 'PP_DECLINED', 5000, 'USD');
        $this->postJson('/lms/webhooks/paypal/'.$method->id, [
            'id' => 'evt_declined',
            'event_type' => 'CHECKOUT.ORDER.DECLINED',
            'resource' => ['id' => 'PP_DECLINED', 'status' => 'DECLINED'],
        ])->assertOk();

        $this->assertSame(Payment::STATUS_FAILED, $payment->fresh()->status);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }

    public function test_paypal_webhook_rejects_failed_signature_and_hashes_event_without_id(): void
    {
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'pp-token', 'expires_in' => 3600], 200),
            'api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::sequence()
                ->push(['verification_status' => 'FAILURE'], 200)
                ->push(['verification_status' => 'SUCCESS'], 200)
                ->push(['verification_status' => 'SUCCESS'], 200),
            'api-m.sandbox.paypal.com/v2/checkout/orders/*' => Http::response(['status' => 'COMPLETED'], 201),
        ]);

        $method = $this->paymentMethod('paypal');
        $order = $this->orderFor($this->user(), $method, 5000, 'USD');
        $this->paymentFor($order, $method, 'paypal', 'PP_HASH', 5000, 'USD');

        $payload = [
            'event_type' => 'CHECKOUT.ORDER.APPROVED',
            'resource' => ['id' => 'PP_HASH'],
        ];
        $this->postJson('/lms/webhooks/paypal/'.$method->id, $payload)->assertStatus(400);

        $this->postJson('/lms/webhooks/paypal/'.$method->id, $payload)->assertOk();
        $this->postJson('/lms/webhooks/paypal/'.$method->id, $payload)->assertOk();

        $event = PaymentEvent::query()->sole();
        $this->assertSame('paypal', $event->gateway);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $event->external_id);
        $this->assertSame('CHECKOUT.ORDER.APPROVED', $event->event_type);
        $this->assertSame(PaymentEvent::STATUS_PROCESSED, $event->status);
    }

    public function test_admin_payment_method_crud_hides_and_preserves_secrets(): void
    {
        $admin = $this->user(true);

        $response = $this->actingAs($admin, 'web')->post(route('admin.lms.payment-methods.store'), [
            'driver' => 'stripe',
            'translations' => [
                ['locale' => 'en', 'name' => 'Credit card', 'instructions' => 'Pay securely'],
            ],
            'config' => ['secret' => 'sk_live_secret', 'webhook_secret' => 'whsec_live'],
            'position' => 2,
            'is_active' => '1',
        ]);

        $method = PaymentMethod::query()->sole();
        $response->assertRedirect(route('admin.lms.payment-methods.edit', $method));
        $response->assertSessionHas('success');
        $this->assertSame('stripe', $method->driver);
        $this->assertSame('sk_live_secret', $method->setting('secret'));
        $this->assertSame('whsec_live', $method->setting('webhook_secret'));
        $this->assertSame('Credit card', $method->displayName());
        $this->assertSame(2, $method->position);
        $this->assertTrue($method->is_active);

        $raw = DB::table('lms_payment_methods')->where('id', $method->id)->value('config');
        $this->assertStringNotContainsString('sk_live_secret', (string) $raw);

        $this->actingAs($admin, 'web')->get(route('admin.lms.payment-methods.index'))->assertOk()->assertDontSee('sk_live_secret');
        $this->actingAs($admin, 'web')->get(route('admin.lms.payment-methods.edit', $method))->assertOk()
            ->assertDontSee('sk_live_secret')
            ->assertSee(route('lms.webhooks.stripe', $method));

        // Blank secret keeps the saved value; a new webhook secret is stored.
        $this->actingAs($admin, 'web')->put(route('admin.lms.payment-methods.update', $method), [
            'translations' => [
                ['locale' => 'en', 'name' => 'Card', 'instructions' => 'Updated'],
            ],
            'config' => ['secret' => '', 'webhook_secret' => 'whsec_new'],
            'position' => 3,
            'is_active' => '1',
        ])->assertRedirect(route('admin.lms.payment-methods.edit', $method));

        $method->refresh();
        $this->assertSame('sk_live_secret', $method->setting('secret'));
        $this->assertSame('whsec_new', $method->setting('webhook_secret'));
        $this->assertSame('Card', $method->displayName());
        $this->assertSame(3, $method->position);
        $this->assertTrue(AuditLog::query()->where('action', 'payment_method.updated')->exists());
    }

    public function test_admin_payment_method_delete_is_blocked_when_in_use(): void
    {
        $admin = $this->user(true);
        $method = $this->paymentMethod('stripe');
        $order = $this->orderFor($this->user(), $method, 5000);

        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.payment-methods.index'))
            ->delete(route('admin.lms.payment-methods.destroy', $method))
            ->assertRedirect(route('admin.lms.payment-methods.index'))
            ->assertSessionHas('error');
        $this->assertNotNull(PaymentMethod::query()->find($method->id));

        $order->update(['status' => Order::STATUS_CANCELLED]);
        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.payment-methods.index'))
            ->delete(route('admin.lms.payment-methods.destroy', $method))
            ->assertRedirect(route('admin.lms.payment-methods.index'))
            ->assertSessionHas('success');
        $this->assertNull(PaymentMethod::query()->find($method->id));
    }

    protected function orderFor(User $user, PaymentMethod $method, int $total, string $currency = 'USD', ?Course $course = null, array $overrides = []): Order
    {
        $order = Order::query()->create(array_merge([
            'number' => 'CM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => $user->id,
            'email' => $user->email,
            'status' => Order::STATUS_PENDING,
            'currency' => $currency,
            'exchange_rate' => 1,
            'subtotal' => $total,
            'discount_total' => 0,
            'total' => $total,
            'base_subtotal' => $total,
            'base_discount_total' => 0,
            'base_total' => $total,
            'payment_method_id' => $method->id,
        ], $overrides));

        if ($course) {
            $earnings = $total - (int) round($total * 0.2);

            $order->items()->create([
                'item_type' => 'course',
                'item_id' => $course->id,
                'name' => $course->displayName(),
                'price' => $total,
                'base_price' => $total,
                'discount_amount' => 0,
                'total' => $total,
                'instructor_id' => $course->instructor_id,
                'commission_rate' => 20,
                'commission_fixed' => 0,
                'commission_amount' => $total - $earnings,
                'instructor_earnings' => $earnings,
                'platform_earnings' => $total - $earnings,
                'commission_policy' => ['source' => 'global', 'rate' => 20, 'fixed' => 0, 'discount_bearer' => 'platform', 'discount_base' => 0, 'commission_base' => $total],
            ]);
        }

        return $order->fresh(['items']);
    }

    protected function paymentFor(Order $order, PaymentMethod $method, string $gateway, string $reference, int $amount, string $currency): Payment
    {
        return $order->payments()->create([
            'user_id' => $order->user_id,
            'payment_method_id' => $method->id,
            'gateway' => $gateway,
            'reference' => $reference,
            'amount' => $amount,
            'currency' => $currency,
            'base_amount' => $amount,
            'exchange_rate' => 1,
            'status' => Payment::STATUS_PENDING,
            'redirect_url' => 'https://gateway.test/pay',
            'expires_at' => now()->addHour(),
        ]);
    }
}
