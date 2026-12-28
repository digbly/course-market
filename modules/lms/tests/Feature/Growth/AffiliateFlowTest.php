<?php

namespace Modules\Lms\Tests\Feature\Growth;

use App\Http\Controllers\Lms\Growth\AffiliateRedirectController;
use Carbon\Carbon;
use Digbly\Core\Facades\Setting;
use Illuminate\Http\Request;
use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Events\RefundCompleted;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\AffiliateClick;
use Modules\Lms\Models\AffiliateConversion;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Refund;
use Modules\Lms\Models\RefundItem;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\Growth\AffiliateService;

class AffiliateFlowTest extends GrowthTestCase
{
    public function test_apply_uses_manual_or_auto_approval_and_returns_existing(): void
    {
        Setting::set('lms_affiliate_auto_approve', '0');

        $manualUser = $this->makeUser();
        $service = app(AffiliateService::class);

        $pending = $service->apply($manualUser);

        $this->assertSame(Affiliate::STATUS_PENDING, $pending->status);
        $this->assertNull($pending->approved_at);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{8,10}$/', $pending->referral_code);
        $this->assertSame((string) $pending->getKey(), (string) $service->apply($manualUser)->getKey());
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'affiliate.applied']);

        Setting::set('lms_affiliate_auto_approve', '1');

        $autoUser = $this->makeUser();
        $approved = $service->apply($autoUser);

        $this->assertSame(Affiliate::STATUS_APPROVED, $approved->status);
        $this->assertNotNull($approved->approved_at);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $autoUser->getKey(),
            'event' => 'affiliate.approved',
        ]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'affiliate.approved']);
    }

    public function test_redirect_records_hashed_click_sets_cookie_and_redirects_to_course(): void
    {
        $affiliate = $this->makeAffiliate($this->makeUser(), Affiliate::STATUS_APPROVED, [
            'referral_code' => 'TESTCODE',
            'cookie_days' => 7,
        ]);
        $course = $this->makeCourse('Referral Course');
        $slug = $course->translations()->first()->slug;

        $request = Request::create('/r/TESTCODE?course='.$slug, 'GET', [], [], [], [
            'REMOTE_ADDR' => '203.0.113.9',
            'HTTP_USER_AGENT' => 'Growth Test Agent',
        ]);
        $request->setLaravelSession(app('session')->driver());

        $response = (new AffiliateRedirectController)($request, 'TESTCODE', app(AffiliateService::class));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(home_url('courses/'.$slug), $response->getTargetUrl());

        $click = AffiliateClick::query()->sole();
        $this->assertSame((string) $affiliate->getKey(), (string) $click->affiliate_id);
        $this->assertSame((string) $course->getKey(), (string) $click->course_id);
        $this->assertSame('Growth Test Agent', $click->user_agent);
        $this->assertSame(hash('sha256', '203.0.113.9|'.config('app.key')), $click->ip_hash);
        $this->assertStringNotContainsString('203.0.113.9', (string) $click->ip_hash);
        $this->assertNotNull($click->landing_url);

        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === 'lms_affiliate_ref');
        $this->assertNotNull($cookie);
        $this->assertSame('TESTCODE', $cookie->getValue());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame('TESTCODE', $request->session()->get('lms_affiliate_ref'));
        $this->assertSame((string) $affiliate->getKey(), $request->session()->get('lms_affiliate_id'));

        $unknown = Request::create('/r/UNKNOWN', 'GET');
        $unknown->setLaravelSession(app('session')->driver());
        $unknownResponse = (new AffiliateRedirectController)($unknown, 'UNKNOWN', app(AffiliateService::class));

        $this->assertSame(home_url(), $unknownResponse->getTargetUrl());
        $this->assertSame(1, AffiliateClick::query()->count());
    }

    public function test_conversion_created_once_per_item_and_self_referral_is_skipped(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 10:00:00'));

        $affiliateUser = $this->makeUser();
        $affiliate = $this->makeAffiliate($affiliateUser, Affiliate::STATUS_APPROVED, [
            'commission_rate' => 10,
            'referral_code' => 'AFF10OFF',
        ]);
        $buyer = $this->makeUser();
        $course = $this->makeCourse('Course');
        $bundle = $this->makeBundle();
        $plan = $this->makePlan();

        $order = $this->makeOrder($buyer, [
            ['item_type' => OrderItem::TYPE_COURSE, 'item_id' => $course->getKey(), 'price' => 20000, 'base_price' => 20000],
            ['item_type' => OrderItem::TYPE_BUNDLE, 'item_id' => $bundle->getKey(), 'price' => 15000, 'base_price' => 15000],
            ['item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN, 'item_id' => $plan->getKey(), 'price' => 3000, 'base_price' => 3000],
        ], [
            'affiliate_id' => $affiliate->getKey(),
            'affiliate_code' => $affiliate->referral_code,
        ]);

        OrderPaid::dispatch($order);

        $conversions = AffiliateConversion::query()->orderByDesc('commission_amount')->get();
        $this->assertCount(3, $conversions);
        $this->assertSame([2000, 1500, 300], $conversions->pluck('commission_amount')->all());
        $this->assertSame([20000, 15000, 3000], $conversions->pluck('base_sale_amount')->all());
        $this->assertTrue($conversions->every(fn (AffiliateConversion $conversion) => $conversion->status === AffiliateConversion::STATUS_PENDING));
        $this->assertCount(3, $this->wallet->credits);

        $credit = $this->wallet->credits[0];
        $this->assertSame((string) $affiliateUser->getKey(), $credit['user_id']);
        $this->assertSame(Wallet::KIND_AFFILIATE, $credit['kind']);
        $this->assertSame('affiliate_conversion', $credit['reference_type']);
        $this->assertSame(2000, $credit['amount']);
        $this->assertNotNull($credit['available_at']);
        $this->assertTrue($credit['available_at']->equalTo(now()->addDays(7)));

        // Re-dispatching the event must not create new conversions or credits.
        OrderPaid::dispatch($order);
        $this->assertSame(3, AffiliateConversion::query()->count());
        $this->assertCount(3, $this->wallet->credits);

        // Self-referral is ignored.
        $selfOrder = $this->makeOrder($affiliateUser, [
            ['item_type' => OrderItem::TYPE_COURSE, 'item_id' => $course->getKey(), 'price' => 5000, 'base_price' => 5000],
        ], [
            'affiliate_id' => $affiliate->getKey(),
            'affiliate_code' => $affiliate->referral_code,
        ]);
        OrderPaid::dispatch($selfOrder);

        $this->assertSame(3, AffiliateConversion::query()->count());
        $this->assertSame(0, AffiliateConversion::query()->where('order_id', $selfOrder->getKey())->count());
        $this->assertCount(3, $this->wallet->credits);

        // Non-approved affiliate is ignored too.
        $pendingAffiliate = $this->makeAffiliate($this->makeUser(), Affiliate::STATUS_PENDING);
        $pendingOrder = $this->makeOrder($buyer, [
            ['item_type' => OrderItem::TYPE_COURSE, 'item_id' => $course->getKey(), 'price' => 5000, 'base_price' => 5000],
        ], [
            'affiliate_id' => $pendingAffiliate->getKey(),
            'affiliate_code' => $pendingAffiliate->referral_code,
        ]);
        OrderPaid::dispatch($pendingOrder);
        $this->assertSame(3, AffiliateConversion::query()->count());
    }

    public function test_refund_completed_reverses_conversion_and_debits_wallet_once(): void
    {
        $affiliateUser = $this->makeUser();
        $affiliate = $this->makeAffiliate($affiliateUser, Affiliate::STATUS_APPROVED, [
            'commission_rate' => 10,
        ]);
        $buyer = $this->makeUser();
        $course = $this->makeCourse('Course');

        $order = $this->makeOrder($buyer, [
            ['item_type' => OrderItem::TYPE_COURSE, 'item_id' => $course->getKey(), 'price' => 10000, 'base_price' => 10000],
        ], [
            'affiliate_id' => $affiliate->getKey(),
            'affiliate_code' => $affiliate->referral_code,
        ]);

        OrderPaid::dispatch($order);

        $orderItem = $order->items()->sole();
        $conversion = AffiliateConversion::query()->where('order_item_id', $orderItem->getKey())->sole();
        $this->assertSame(1000, $conversion->commission_amount);

        $refund = Refund::query()->create([
            'order_id' => $order->getKey(),
            'user_id' => $buyer->getKey(),
            'amount' => 10000,
            'base_amount' => 10000,
            'currency' => 'USD',
            'reason' => 'Not satisfied',
            'status' => Refund::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);
        RefundItem::query()->create([
            'refund_id' => $refund->getKey(),
            'order_item_id' => $orderItem->getKey(),
            'amount' => 10000,
            'base_amount' => 10000,
        ]);

        RefundCompleted::dispatch($refund);

        $conversion->refresh();
        $this->assertSame(AffiliateConversion::STATUS_REVERSED, $conversion->status);
        $this->assertCount(1, $this->wallet->debits);
        $debit = $this->wallet->debits[0];
        $this->assertSame((string) $affiliateUser->getKey(), $debit['user_id']);
        $this->assertSame(Wallet::KIND_AFFILIATE, $debit['kind']);
        $this->assertSame(1000, $debit['amount']);
        $this->assertSame('affiliate_conversion_reversal', $debit['reference_type']);
        $this->assertSame((string) $conversion->getKey(), $debit['reference_id']);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'affiliate.conversion_reversed']);

        RefundCompleted::dispatch($refund);
        $this->assertCount(1, $this->wallet->debits);
    }

    public function test_stats_aggregate_clicks_valid_revenue_pending_commission_and_wallet(): void
    {
        $affiliateUser = $this->makeUser();
        $affiliate = $this->makeAffiliate($affiliateUser, Affiliate::STATUS_APPROVED);

        AffiliateClick::query()->create(['affiliate_id' => $affiliate->getKey(), 'ip_hash' => 'a']);
        AffiliateClick::query()->create(['affiliate_id' => $affiliate->getKey(), 'ip_hash' => 'b']);

        AffiliateConversion::query()->create([
            'affiliate_id' => $affiliate->getKey(),
            'commission_rate' => 10,
            'sale_amount' => 1000,
            'base_sale_amount' => 10000,
            'commission_amount' => 1000,
            'status' => AffiliateConversion::STATUS_PENDING,
        ]);
        AffiliateConversion::query()->create([
            'affiliate_id' => $affiliate->getKey(),
            'commission_rate' => 10,
            'sale_amount' => 2000,
            'base_sale_amount' => 20000,
            'commission_amount' => 2000,
            'status' => AffiliateConversion::STATUS_APPROVED,
        ]);
        AffiliateConversion::query()->create([
            'affiliate_id' => $affiliate->getKey(),
            'commission_rate' => 10,
            'sale_amount' => 5000,
            'base_sale_amount' => 50000,
            'commission_amount' => 5000,
            'status' => AffiliateConversion::STATUS_REVERSED,
        ]);
        AffiliateConversion::query()->create([
            'affiliate_id' => $affiliate->getKey(),
            'commission_rate' => 10,
            'sale_amount' => 3000,
            'base_sale_amount' => 30000,
            'commission_amount' => 3000,
            'status' => AffiliateConversion::STATUS_REJECTED,
        ]);

        Wallet::query()->create([
            'user_id' => $affiliateUser->getKey(),
            'kind' => Wallet::KIND_AFFILIATE,
            'pending_balance' => 1000,
            'available_balance' => 2000,
        ]);

        $stats = app(AffiliateService::class)->stats($affiliate);

        $this->assertSame(2, $stats['clicks']);
        $this->assertSame(4, $stats['conversions']);
        $this->assertSame(2, $stats['valid_conversions']);
        $this->assertSame(30000, $stats['revenue']);
        $this->assertSame(1000, $stats['pending_commission']);
        $this->assertSame(3000, $stats['total_commission']);
        $this->assertSame(1000, $stats['wallet_pending']);
        $this->assertSame(2000, $stats['wallet_available']);
    }
}
