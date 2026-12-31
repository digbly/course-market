<?php

namespace Modules\Lms\Tests\Feature\Commerce;

use App\Support\ThemeMedia;
use Illuminate\Support\Facades\Http;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\WalletService;

class FrontendCommercePagesTest extends TestCase
{
    public function test_cart_checkout_result_and_student_pages_render(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_page', 'url' => 'https://stripe.test/page'], 200)]);

        $user = $this->user();
        $course = $this->course(5000);
        $method = $this->paymentMethod('stripe');

        $this->actingAs($user, 'web')
            ->post(route('frontend.cart.items.store'), ['item_type' => 'course', 'item_id' => $course->id])
            ->assertRedirect();

        $container = 'mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10';
        $this->actingAs($user, 'web')->get(route('frontend.cart.index'))->assertOk()->assertSee($course->displayName())->assertSee($container, false);
        $this->actingAs($user, 'web')->get(route('frontend.checkout.show'))->assertOk()->assertSee($method->displayName())->assertSee($container, false);

        $this->actingAs($user, 'web')->post(route('frontend.checkout.store'), [
            'payment_method_id' => $method->id,
            'email' => 'student@example.test',
        ])->assertRedirect('https://stripe.test/page');

        $order = Order::query()->sole();

        $this->actingAs($user, 'web')
            ->get(route('frontend.checkout.result', ['order' => $order->number]))
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee($container, false);

        $this->actingAs($user, 'web')
            ->get(route('frontend.checkout.cancel', ['order' => $order->number]))
            ->assertOk()
            ->assertSee($order->number);

        $this->actingAs($user, 'web')
            ->get(route('frontend.student.orders.index'))
            ->assertOk()
            ->assertSee($order->number);

        $this->actingAs($user, 'web')
            ->get(route('frontend.student.orders.show', $order))
            ->assertOk()
            ->assertSee($course->displayName());

        $this->actingAs($user, 'web')
            ->get(route('frontend.student.payments.index'))
            ->assertOk()
            ->assertSee('cs_page');

        $this->actingAs($user, 'web')
            ->get(route('frontend.student.refunds.index'))
            ->assertOk();
    }

    public function test_cart_line_item_uses_generated_cover_when_course_has_no_thumbnail(): void
    {
        $course = $this->course(5000);

        $this->post(route('frontend.cart.items.store'), [
            'item_type' => 'course',
            'item_id' => $course->id,
        ])->assertRedirect();

        $placeholder = ThemeMedia::coursePlaceholder($course->displaySlug());

        $this->get(route('frontend.cart.index'))
            ->assertOk()
            ->assertSee($course->displayName())
            ->assertSee('src="'.$placeholder.'"', false)
            ->assertSee('alt="'.$course->displayName().'"', false);
    }

    public function test_instructor_commerce_pages_render_and_create_payout(): void
    {
        $instructor = $this->instructorUser();
        $student = $this->user();
        $course = $this->course(5000, $instructor);
        $method = $this->paymentMethod('stripe');

        $order = Order::query()->create([
            'number' => 'CM-PAGE-001',
            'user_id' => $student->id,
            'email' => $student->email,
            'status' => Order::STATUS_PAID,
            'currency' => 'USD',
            'exchange_rate' => 1,
            'subtotal' => 5000,
            'discount_total' => 0,
            'total' => 5000,
            'base_subtotal' => 5000,
            'base_discount_total' => 0,
            'base_total' => 5000,
            'payment_method_id' => $method->id,
            'paid_at' => now(),
        ]);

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
            'commission_policy' => ['source' => 'global', 'rate' => 20, 'fixed' => 0, 'discount_bearer' => 'platform', 'discount_base' => 0, 'commission_base' => 5000],
        ]);

        $wallets = app(WalletService::class);
        $wallets->creditPending($instructor->id, Wallet::KIND_INSTRUCTOR, 4000, 'order_item', (string) $order->items()->sole()->id, 'Earning', now()->addDays(7));
        $wallets->creditAvailable($instructor->id, Wallet::KIND_INSTRUCTOR, 10000, 'order_item', 'seed');

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.revenue.index'))
            ->assertOk()
            ->assertSee($course->displayName())
            ->assertSee($order->number);

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.commissions.index'))
            ->assertOk()
            ->assertSee($course->displayName());

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.balance.index'))
            ->assertOk()
            ->assertSee(__('lms_commerce.buckets.available'))
            ->assertSee(__('lms_commerce.instructor.balance.payout_request'));

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.payouts.index'))
            ->assertOk();

        $this->actingAs($instructor, 'web')
            ->from(route('frontend.instructor.payouts.index'))
            ->post(route('frontend.instructor.payouts.store'), ['amount' => '50.00', 'details' => 'Bank 123'])
            ->assertRedirect(route('frontend.instructor.payouts.index'))
            ->assertSessionHas('success');

        $payout = PayoutRequest::query()->sole();
        $this->assertSame(5000, $payout->amount);
        $this->assertSame(5000, $wallets->walletFor($instructor->id)->available_balance);
        $this->assertSame(5000, $wallets->walletFor($instructor->id)->reserved_balance);

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.payouts.show', $payout))
            ->assertOk()
            ->assertSee($payout->reference());

        // Another instructor cannot see the payout.
        $this->actingAs($this->instructorUser(), 'web')
            ->get(route('frontend.instructor.payouts.show', $payout))
            ->assertForbidden();

        // Non-instructor is redirected away by the instructor middleware.
        $this->actingAs($this->user(), 'web')
            ->get(route('frontend.instructor.balance.index'))
            ->assertRedirect();
    }
}
