<?php

namespace Modules\Lms\Tests\Feature\Commerce;

use Digbly\Core\Facades\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\Refund;
use Modules\Lms\Models\RefundHistory;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\CommissionService;
use Modules\Lms\Services\PayoutService;
use Modules\Lms\Services\WalletService;

class AdminCommerceTest extends TestCase
{
    public function test_admin_order_index_show_and_cancel_closes_open_payment(): void
    {
        Http::fake(['api.stripe.com/v1/checkout/sessions/*' => Http::response(['status' => 'expired'], 200)]);

        $admin = $this->user(true);
        $customer = $this->user();
        $course = $this->course(5000);
        $method = $this->paymentMethod('stripe');
        $order = $this->orderWithPayment($customer, $course, $method, 'cs_cancel');

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.orders.index'))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee($customer->email);

        $this->actingAs($admin, 'web')
            ->get(route('admin.lms.orders.show', $order))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee($course->displayName());

        // Admin cannot jump straight to paid.
        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.orders.show', $order))
            ->put(route('admin.lms.orders.update', $order), ['status' => Order::STATUS_PAID])
            ->assertRedirect(route('admin.lms.orders.show', $order))
            ->assertSessionHas('error');
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);

        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.orders.show', $order))
            ->put(route('admin.lms.orders.update', $order), ['status' => Order::STATUS_CANCELLED, 'note' => 'Fraud check'])
            ->assertRedirect(route('admin.lms.orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame(Payment::STATUS_CANCELLED, $order->payments()->sole()->status);
        $this->assertTrue(AuditLog::query()->where('action', 'order.status')->exists());

        // A second cancel is an invalid transition.
        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.orders.show', $order))
            ->put(route('admin.lms.orders.update', $order), ['status' => Order::STATUS_CANCELLED])
            ->assertSessionHas('error');
    }

    public function test_admin_pages_render_and_deny_users_without_permissions(): void
    {
        $admin = $this->user(true);
        $plain = $this->user();
        $customer = $this->user();
        $instructor = $this->instructorUser();
        $course = $this->course(5000, $instructor);
        $method = $this->paymentMethod('stripe');
        $order = $this->orderWithPayment($customer, $course, $method, 'cs_admin');
        $order->update(['status' => Order::STATUS_PAID, 'paid_at' => now()]);
        $order->items()->create([
            'item_type' => 'course',
            'item_id' => $course->id,
            'name' => $course->displayName(),
            'price' => 5000,
            'base_price' => 5000,
            'discount_amount' => 0,
            'total' => 5000,
            'instructor_id' => $instructor->id,
            'commission_rate' => 20,
            'commission_fixed' => 0,
            'commission_amount' => 1000,
            'instructor_earnings' => 4000,
            'platform_earnings' => 1000,
            'commission_policy' => ['source' => 'global', 'rate' => 20, 'fixed' => 0, 'discount_bearer' => 'platform'],
        ]);

        $refund = Refund::query()->create([
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'amount' => 5000,
            'base_amount' => 5000,
            'currency' => 'USD',
            'reason' => 'Admin view check',
            'status' => Refund::STATUS_REQUESTED,
            'requested_at' => now(),
        ]);
        RefundHistory::query()->create([
            'refund_id' => $refund->id,
            'actor_id' => $customer->id,
            'from_status' => null,
            'to_status' => Refund::STATUS_REQUESTED,
            'note' => 'Requested',
        ]);

        $wallets = app(WalletService::class);
        $wallets->creditAvailable($instructor->id, Wallet::KIND_INSTRUCTOR, 10000, 'order_item', 'seed');
        $wallet = $wallets->walletFor($instructor->id);
        $payout = app(PayoutService::class)->request($instructor, '50.00');

        $routes = [
            route('admin.lms.orders.index'),
            route('admin.lms.orders.show', $order),
            route('admin.lms.payments.index'),
            route('admin.lms.payment-methods.index'),
            route('admin.lms.refunds.index'),
            route('admin.lms.refunds.show', $refund),
            route('admin.lms.commissions.index'),
            route('admin.lms.wallets.index'),
            route('admin.lms.wallets.show', $wallet),
            route('admin.lms.payouts.index'),
            route('admin.lms.payouts.show', $payout),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin, 'web')->get($url)->assertOk();
            $this->actingAs($plain, 'web')->get($url)->assertForbidden();
        }

        $this->actingAs($admin, 'web')->get(route('admin.lms.payments.index'))->assertSee('cs_admin');
        $this->actingAs($admin, 'web')->get(route('admin.lms.wallets.show', $wallet))->assertSee($instructor->name);
        $this->actingAs($admin, 'web')->get(route('admin.lms.payouts.index'))->assertSee($payout->reference());
        $this->actingAs($admin, 'web')->get(route('admin.lms.orders.index'), ['status' => 'paid'])->assertOk();
    }

    public function test_admin_commission_settings_update_and_audit(): void
    {
        $admin = $this->user(true);

        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.commissions.index'))
            ->put(route('admin.lms.commissions.update'), [
                'commission_rate' => 15,
                'commission_fixed' => 250,
            ])
            ->assertRedirect(route('admin.lms.commissions.index'))
            ->assertSessionHas('success');

        $this->assertSame('15', (string) Setting::get('lms_commission_rate'));
        $this->assertSame('250', (string) Setting::get('lms_commission_fixed'));
        $this->assertTrue(AuditLog::query()->where('action', 'commission.settings')->exists());

        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.commissions.index'))
            ->put(route('admin.lms.commissions.update'), [
                'commission_rate' => 150,
                'commission_fixed' => -1,
            ])
            ->assertSessionHasErrors(['commission_rate', 'commission_fixed']);

        $this->assertSame('15', (string) Setting::get('lms_commission_rate'));

        // Confirm new global values drive new commission snapshots.
        $course = $this->course(10000);
        $commission = app(CommissionService::class)->compute($course, 10000);
        $this->assertSame(15.0, $commission['commission_rate']);
        $this->assertSame(250, $commission['commission_fixed']);
        $this->assertSame(1750, $commission['commission_amount']);
        $this->assertSame(8250, $commission['instructor_earnings']);
    }

    public function test_admin_payout_update_via_http_moves_funds_to_paid(): void
    {
        $admin = $this->user(true);
        $instructor = $this->instructorUser();
        $wallets = app(WalletService::class);
        $wallets->creditAvailable($instructor->id, Wallet::KIND_INSTRUCTOR, 10000, 'order_item', 'seed');
        $payout = app(PayoutService::class)->request($instructor, '50.00');

        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.payouts.show', $payout))
            ->put(route('admin.lms.payouts.update', $payout), ['status' => 'approved', 'note' => 'Checked'])
            ->assertRedirect(route('admin.lms.payouts.show', $payout))
            ->assertSessionHas('success');
        $this->assertSame(PayoutRequest::STATUS_APPROVED, $payout->fresh()->status);
        $this->assertSame('Checked', $payout->fresh()->admin_note);

        $this->actingAs($admin, 'web')->from(route('admin.lms.payouts.show', $payout))
            ->put(route('admin.lms.payouts.update', $payout), ['status' => 'processing'])
            ->assertSessionHas('success');
        $this->actingAs($admin, 'web')->from(route('admin.lms.payouts.show', $payout))
            ->put(route('admin.lms.payouts.update', $payout), ['status' => 'paid', 'note' => 'Bank transfer #1'])
            ->assertSessionHas('success');

        $payout->refresh();
        $this->assertSame(PayoutRequest::STATUS_PAID, $payout->status);
        $this->assertNotNull($payout->paid_at);
        $wallet = $wallets->walletFor($instructor->id);
        $this->assertSame(5000, $wallet->available_balance);
        $this->assertSame(0, $wallet->reserved_balance);
        $this->assertSame(5000, $wallet->paid_balance);
        $this->assertTrue(AuditLog::query()->where('action', 'payout.paid')->exists());

        // Invalid transition from paid is rejected.
        $this->actingAs($admin, 'web')
            ->from(route('admin.lms.payouts.show', $payout))
            ->put(route('admin.lms.payouts.update', $payout), ['status' => 'rejected', 'note' => 'Too late'])
            ->assertSessionHas('error');
        $this->assertSame(PayoutRequest::STATUS_PAID, $payout->fresh()->status);
    }

    protected function orderWithPayment($customer, $course, PaymentMethod $method, string $reference): Order
    {
        $order = Order::query()->create([
            'number' => 'CM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => $customer->id,
            'email' => $customer->email,
            'status' => Order::STATUS_PENDING,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'subtotal' => 5000,
            'discount_total' => 0,
            'total' => 5000,
            'base_subtotal' => 5000,
            'base_discount_total' => 0,
            'base_total' => 5000,
            'payment_method_id' => $method->id,
            'paid_at' => null,
        ]);

        $order->items()->create([
            'item_type' => 'course',
            'item_id' => $course->id,
            'name' => $course->displayName(),
            'price' => 5000,
            'base_price' => 5000,
            'discount_amount' => 0,
            'total' => 5000,
            'instructor_id' => $course->instructor_id,
            'commission_rate' => 20,
            'commission_fixed' => 0,
            'commission_amount' => 1000,
            'instructor_earnings' => 4000,
            'platform_earnings' => 1000,
            'commission_policy' => ['source' => 'global', 'rate' => 20, 'fixed' => 0, 'discount_bearer' => 'platform'],
        ]);

        $order->payments()->create([
            'user_id' => $customer->id,
            'payment_method_id' => $method->id,
            'gateway' => 'stripe',
            'reference' => $reference,
            'amount' => 5000,
            'currency' => 'USD',
            'base_amount' => 5000,
            'exchange_rate' => 1,
            'status' => Payment::STATUS_PENDING,
            'redirect_url' => 'https://stripe.test/pay',
            'expires_at' => now()->addHour(),
        ]);

        return $order->fresh(['items', 'payments']);
    }
}
