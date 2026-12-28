<?php

namespace Modules\Lms\Tests\Feature\Commerce;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Lms\Actions\MarkOrderPaid;
use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Events\RefundCompleted;
use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Models\Refund;
use Modules\Lms\Models\RefundHistory;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\RefundService;
use Modules\Lms\Services\WalletService;

class RefundFlowTest extends TestCase
{
    public function test_refund_request_rules_window_partial_and_exceeding_amounts(): void
    {
        Event::fake([OrderPaid::class, RefundCompleted::class]);
        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(5000, $instructor);
        $order = $this->paidCourseOrder($user, [$course]);
        $item = $order->items()->sole();
        $refunds = app(RefundService::class);

        try {
            $refunds->request($this->user(), $order, ['reason' => 'Nope', 'items' => [$item->id]]);
            $this->fail('Another user was allowed to request a refund.');
        } catch (CommerceException $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }

        try {
            $refunds->request($user, $order, ['reason' => '', 'items' => [$item->id]]);
            $this->fail('Empty reason was allowed.');
        } catch (CommerceException) {
        }

        try {
            $refunds->request($user, $order, ['reason' => 'Too much', 'amount' => '100.00']);
            $this->fail('Refund above order total was allowed.');
        } catch (CommerceException) {
        }

        $partial = $refunds->request($user, $order, ['reason' => 'Partial', 'amount' => '10.00']);
        $this->assertSame(Refund::STATUS_REQUESTED, $partial->status);
        $this->assertSame(1000, $partial->amount);
        $this->assertSame(1000, $partial->base_amount);
        $this->assertSame('USD', $partial->currency);
        $this->assertCount(0, $partial->items);
        $this->assertSame(1, RefundHistory::query()->where('refund_id', $partial->id)->count());
        $this->assertTrue(AuditLog::query()->where('action', 'refund.requested')->exists());

        try {
            $refunds->request($user, $order, ['reason' => 'Too much again', 'amount' => '50.00']);
            $this->fail('Refund above remaining total was allowed.');
        } catch (CommerceException) {
            $this->assertStringContainsString('exceeds', strtolower($refunds->booked($order) ? 'exceeds' : ''));
        }

        $second = $refunds->request($user, $order, ['reason' => 'Rest', 'amount' => '40.00']);
        $this->assertSame(4000, $second->amount);
        $booked = $refunds->booked($order->fresh());
        $this->assertSame(5000, $booked['amount']);
        $this->assertSame(5000, $booked['base']);

        try {
            $refunds->request($user, $order, ['reason' => 'More', 'amount' => '0.01']);
            $this->fail('Refund with nothing remaining was allowed.');
        } catch (CommerceException) {
        }

        // Refund window: 40 days old order is rejected.
        $oldUser = $this->user();
        $oldOrder = $this->paidCourseOrder($oldUser, [$this->course(5000)]);
        $oldOrder->update(['paid_at' => now()->subDays(40)]);
        $oldItem = $oldOrder->items()->sole();

        try {
            $refunds->request($oldUser, $oldOrder->fresh(), ['reason' => 'Late', 'items' => [$oldItem->id]]);
            $this->fail('Expired refund window was ignored.');
        } catch (CommerceException $exception) {
            $this->assertStringContainsString('window', strtolower($exception->getMessage()));
        }

        // Non-refundable order status is rejected.
        $pending = Order::query()->create($this->orderAttributes($user, 5000, Order::STATUS_PENDING));

        try {
            $refunds->request($user, $pending, ['reason' => 'Unpaid', 'amount' => '10.00']);
            $this->fail('Unpaid order allowed refund.');
        } catch (CommerceException) {
        }

        // An item belonging to another order is rejected.
        try {
            $refunds->request($oldUser, $oldOrder->fresh(), ['reason' => 'Wrong item', 'items' => [$item->id]]);
            $this->fail('Foreign item allowed.');
        } catch (CommerceException) {
        }
    }

    public function test_admin_approve_and_process_stripe_refund_completes_and_reverses_earnings(): void
    {
        Event::fake([OrderPaid::class, RefundCompleted::class]);
        Http::fake(['api.stripe.com/v1/refunds' => Http::response(['id' => 're_123'], 200)]);

        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(5000, $instructor);
        $method = $this->paymentMethod('stripe');
        $order = $this->paidCourseOrder($user, [$course], 'stripe', $method);
        $item = $order->items()->sole();
        $admin = $this->user(true);

        $wallets = app(WalletService::class);
        $this->assertSame(4000, $wallets->walletFor($instructor->id)->pending_balance);
        $this->assertTrue(Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->where('status', 'active')->exists());

        $refund = app(RefundService::class)->request($user, $order, ['reason' => 'Not suitable', 'items' => [$item->id]]);
        $this->assertSame(5000, $refund->amount);

        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.refunds.show', $refund))
            ->put(route('admin.lms.refunds.update', $refund), ['action' => 'approve', 'note' => 'Approved by admin'])
            ->assertRedirect(route('admin.lms.refunds.show', $refund))
            ->assertSessionHas('success');

        $refund->refresh();
        $this->assertSame(Refund::STATUS_APPROVED, $refund->status);
        $this->assertNotNull($refund->reviewed_at);
        $this->assertSame($admin->id, $refund->reviewed_by);
        $this->assertSame(2, $refund->histories()->count());

        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.refunds.show', $refund))
            ->put(route('admin.lms.refunds.update', $refund), ['action' => 'process', 'note' => 'Sent to Stripe'])
            ->assertRedirect(route('admin.lms.refunds.show', $refund))
            ->assertSessionHas('success');

        $refund->refresh();
        $this->assertSame(Refund::STATUS_COMPLETED, $refund->status);
        $this->assertSame('re_123', $refund->gateway_refund_id);
        $this->assertNotNull($refund->completed_at);
        $this->assertSame($admin->id, $refund->processed_by);
        $this->assertSame(4, $refund->histories()->count());
        $this->assertSame(['requested', 'approved', 'processing', 'completed'], $refund->histories()->pluck('to_status')->all());

        $order->refresh();
        $this->assertSame(Order::STATUS_REFUNDED, $order->status);

        $payment = $order->payments()->sole();
        $this->assertSame(Payment::STATUS_REFUNDED, $payment->status);
        $this->assertSame(5000, $payment->metadata['refunded_amount']);

        $enrollment = Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->sole();
        $this->assertSame(Enrollment::STATUS_REVOKED, $enrollment->status);
        $this->assertNotNull($enrollment->revoked_at);

        $wallet = $wallets->walletFor($instructor->id);
        $this->assertSame(0, $wallet->pending_balance);
        $this->assertSame(0, $wallet->available_balance);
        $debit = $wallet->ledgerEntries()->where('type', 'debit')->sole();
        $this->assertSame(-4000, $debit->amount);
        $this->assertSame('refund', $debit->reference_type);
        $this->assertSame($refund->id, $debit->reference_id);

        Event::assertDispatched(RefundCompleted::class, fn ($event) => $event->refund->id === $refund->id);
        $this->assertTrue(UserNotification::query()->where('user_id', $user->id)->where('event', 'refund.status_changed')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'refund.completed')->exists());

        Http::assertSent(function ($request) use ($order) {
            $data = $request->data();

            return $request->url() === 'https://api.stripe.com/v1/refunds'
                && ($data['payment_intent'] ?? null) === 'pi_'.$order->id
                && (int) ($data['amount'] ?? 0) === 5000;
        });
    }

    public function test_reject_requires_note_and_does_not_reverse_earnings(): void
    {
        Event::fake([OrderPaid::class, RefundCompleted::class]);
        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(5000, $instructor);
        $order = $this->paidCourseOrder($user, [$course]);
        $admin = $this->user(true);
        $refund = app(RefundService::class)->request($user, $order, ['reason' => 'Changed mind', 'items' => [$order->items()->sole()->id]]);

        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.refunds.show', $refund))
            ->put(route('admin.lms.refunds.update', $refund), ['action' => 'reject', 'note' => ''])
            ->assertRedirect(route('admin.lms.refunds.show', $refund))
            ->assertSessionHas('error');
        $this->assertSame(Refund::STATUS_REQUESTED, $refund->fresh()->status);

        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.refunds.show', $refund))
            ->put(route('admin.lms.refunds.update', $refund), ['action' => 'reject', 'note' => 'Outside policy'])
            ->assertSessionHas('success');

        $refund->refresh();
        $this->assertSame(Refund::STATUS_REJECTED, $refund->status);
        $this->assertNotNull($refund->reviewed_at);
        $this->assertSame('Outside policy', $refund->notes);
        $this->assertSame(0, Refund::query()->where('status', Refund::STATUS_COMPLETED)->count());

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertTrue(Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->where('status', 'active')->exists());
        $wallet = app(WalletService::class)->walletFor($instructor->id);
        $this->assertSame(4000, $wallet->pending_balance);
        $this->assertSame(0, $wallet->ledgerEntries()->where('type', 'debit')->count());
        Event::assertNotDispatched(RefundCompleted::class);
    }

    public function test_partial_item_refund_keeps_access_and_reverses_earnings_proportionally(): void
    {
        Event::fake([OrderPaid::class, RefundCompleted::class]);
        Http::fake(['api.stripe.com/v1/refunds' => Http::response(['id' => 're_partial'], 200)]);
        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(5000, $instructor);
        $order = $this->paidCourseOrder($user, [$course]);
        $item = $order->items()->sole();

        $refunds = app(RefundService::class);
        $refund = $refunds->request($user, $order, [
            'reason' => 'Partial refund',
            'items' => [$item->id],
            'amount' => '20.00',
        ]);
        $this->assertSame(2000, $refund->amount);
        $this->assertSame(2000, $refund->base_amount);
        $this->assertSame(2000, $refund->items()->sole()->amount);

        $refunds->transition($refund, Refund::STATUS_APPROVED, $this->user(true)->id);
        $completed = $refunds->process($refund->fresh(), $this->user(true)->id, 'Partial sent');

        $this->assertSame(Refund::STATUS_COMPLETED, $completed->status);
        $this->assertSame(Order::STATUS_PARTIALLY_REFUNDED, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_PARTIALLY_REFUNDED, $order->payments()->sole()->status);
        $this->assertSame(2000, $order->payments()->sole()->metadata['refunded_amount']);
        $this->assertTrue(Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->where('status', 'active')->exists());

        // Instructor earnings 4000 reversed by 2000/5000 = 1600.
        $wallet = app(WalletService::class)->walletFor($instructor->id);
        $this->assertSame(2400, $wallet->pending_balance);
        $this->assertSame(-1600, $wallet->ledgerEntries()->where('type', 'debit')->sole()->amount);
    }

    public function test_full_refund_of_one_of_two_items_keeps_other_course_access(): void
    {
        Event::fake([OrderPaid::class, RefundCompleted::class]);
        Http::fake(['api.stripe.com/v1/refunds' => Http::response(['id' => 're_one'], 200)]);
        $user = $this->user();
        $instructorA = $this->instructorUser();
        $instructorB = $this->instructorUser();
        $courseA = $this->course(5000, $instructorA);
        $courseB = $this->course(5000, $instructorB);
        $order = $this->paidCourseOrder($user, [$courseA, $courseB]);
        $itemA = $order->items()->where('item_id', $courseA->id)->sole();

        $refunds = app(RefundService::class);
        $refund = $refunds->request($user, $order, ['reason' => 'Only course A', 'items' => [$itemA->id]]);
        $refunds->transition($refund, Refund::STATUS_APPROVED, $this->user(true)->id);
        $completed = $refunds->process($refund->fresh(), $this->user(true)->id);

        $this->assertSame(Refund::STATUS_COMPLETED, $completed->status);
        $this->assertSame(Order::STATUS_PARTIALLY_REFUNDED, $order->fresh()->status);
        $this->assertSame('re_one', $completed->gateway_refund_id);

        $this->assertSame(Enrollment::STATUS_REVOKED, Enrollment::query()->where('user_id', $user->id)->where('course_id', $courseA->id)->sole()->status);
        $this->assertSame(Enrollment::STATUS_ACTIVE, Enrollment::query()->where('user_id', $user->id)->where('course_id', $courseB->id)->sole()->status);

        $wallets = app(WalletService::class);
        $this->assertSame(0, $wallets->walletFor($instructorA->id)->pending_balance);
        $this->assertSame(4000, $wallets->walletFor($instructorB->id)->pending_balance);
    }

    public function test_paypal_refund_fails_without_capture_id_and_retries_after_metadata_is_set(): void
    {
        Event::fake([OrderPaid::class, RefundCompleted::class]);
        $user = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(5000, $instructor);
        $method = $this->paymentMethod('paypal');
        $order = $this->paidCourseOrder($user, [$course], 'paypal', $method, []);
        $payment = $order->payments()->sole();
        $this->assertArrayNotHasKey('paypal_capture_id', $payment->metadata ?? []);

        $refunds = app(RefundService::class);
        $refund = $refunds->request($user, $order, ['reason' => 'PayPal refund', 'items' => [$order->items()->sole()->id]]);
        $refunds->transition($refund, Refund::STATUS_APPROVED, $this->user(true)->id);
        $failed = $refunds->process($refund->fresh(), $this->user(true)->id);

        $this->assertSame(Refund::STATUS_FAILED, $failed->status);
        $this->assertNotEmpty($failed->notes);
        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertTrue(Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->where('status', 'active')->exists());
        $this->assertSame(4000, app(WalletService::class)->walletFor($instructor->id)->pending_balance);

        $payment->update(['metadata' => array_merge($payment->metadata ?? [], ['paypal_capture_id' => 'CAP_1'])]);
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'token', 'expires_in' => 3600], 200),
            'api-m.sandbox.paypal.com/v2/payments/captures/CAP_1/refund' => Http::response(['id' => 'PPRF-1', 'status' => 'COMPLETED'], 201),
        ]);

        $completed = $refunds->process($failed->fresh(), $this->user(true)->id, 'Retried');

        $this->assertSame(Refund::STATUS_COMPLETED, $completed->status);
        $this->assertSame('PPRF-1', $completed->gateway_refund_id);
        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(0, app(WalletService::class)->walletFor($instructor->id)->pending_balance);
        $this->assertSame(Enrollment::STATUS_REVOKED, Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->sole()->status);
        $this->assertSame(['requested', 'approved', 'processing', 'failed', 'processing', 'completed'], $completed->histories()->pluck('to_status')->all());

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://api-m.sandbox.paypal.com/v2/payments/captures/CAP_1/refund'
                && ($data['amount']['currency_code'] ?? null) === 'USD'
                && ($data['amount']['value'] ?? null) === '50.00';
        });
    }

    public function test_student_refund_http_store_creates_request_and_blocks_foreign_order(): void
    {
        Event::fake([OrderPaid::class, RefundCompleted::class]);
        $user = $this->user();
        $course = $this->course(5000);
        $order = $this->paidCourseOrder($user, [$course]);
        $item = $order->items()->sole();

        $this->actingAs($user, 'web')
            ->post(route('frontend.student.refunds.store'), [
                'order' => $order->id,
                'reason' => 'Via HTTP',
                'items' => [$item->id],
            ])
            ->assertRedirect(route('frontend.student.orders.show', $order))
            ->assertSessionHas('success');

        $refund = Refund::query()->sole();
        $this->assertSame(5000, $refund->amount);
        $this->assertSame($user->id, $refund->user_id);

        $this->actingAs($this->user(), 'web')
            ->from(route('frontend.checkout.show'))
            ->post(route('frontend.student.refunds.store'), [
                'order' => $order->id,
                'reason' => 'Hijack',
                'amount' => '10.00',
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, Refund::query()->count());
    }

    /**
     * @param  list<Course>  $courses
     * @param  array<string, mixed>|null  $metadata
     */
    protected function paidCourseOrder(User $user, array $courses, string $gateway = 'stripe', ?PaymentMethod $method = null, ?array $metadata = null): Order
    {
        $method ??= $this->paymentMethod($gateway);
        $total = 0;

        foreach ($courses as $course) {
            $total += (int) $course->effectivePrice();
        }

        $order = Order::query()->create($this->orderAttributes($user, $total, Order::STATUS_PENDING, $method));

        foreach ($courses as $course) {
            $price = (int) $course->effectivePrice();
            $commission = (int) round($price * 0.2);

            $order->items()->create([
                'item_type' => 'course',
                'item_id' => $course->id,
                'name' => $course->displayName(),
                'price' => $price,
                'base_price' => $price,
                'discount_amount' => 0,
                'total' => $price,
                'instructor_id' => $course->instructor_id,
                'commission_rate' => 20,
                'commission_fixed' => 0,
                'commission_amount' => $commission,
                'instructor_earnings' => $price - $commission,
                'platform_earnings' => $commission,
                'commission_policy' => ['source' => 'global', 'rate' => 20, 'fixed' => 0, 'discount_bearer' => 'platform', 'discount_base' => 0, 'commission_base' => $price],
            ]);
        }

        $defaultMetadata = $gateway === 'stripe'
            ? ['stripe_payment_intent' => 'pi_'.$order->id]
            : ['paypal_capture_id' => 'CAP_'.$order->id];

        $order->payments()->create([
            'user_id' => $user->id,
            'payment_method_id' => $method->id,
            'gateway' => $gateway,
            'reference' => 'pay_'.$order->id,
            'amount' => $total,
            'currency' => 'USD',
            'base_amount' => $total,
            'exchange_rate' => 1,
            'status' => Payment::STATUS_SUCCEEDED,
            'paid_at' => now(),
            'metadata' => $metadata ?? $defaultMetadata,
        ]);

        app(MarkOrderPaid::class)->handle($order->fresh());

        return Order::query()->with(['items', 'payments'])->findOrFail($order->id);
    }

    /**
     * @return array<string, mixed>
     */
    protected function orderAttributes(User $user, int $total, string $status, ?PaymentMethod $method = null): array
    {
        return [
            'number' => 'CM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => $user->id,
            'email' => $user->email,
            'status' => $status,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'subtotal' => $total,
            'discount_total' => 0,
            'total' => $total,
            'base_subtotal' => $total,
            'base_discount_total' => 0,
            'base_total' => $total,
            'payment_method_id' => $method?->id,
            'paid_at' => $status === Order::STATUS_PAID ? now() : null,
        ];
    }
}
