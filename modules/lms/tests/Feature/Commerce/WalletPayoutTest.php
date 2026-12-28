<?php

namespace Modules\Lms\Tests\Feature\Commerce;

use Illuminate\Contracts\Console\Kernel;
use LogicException;
use Modules\Lms\Console\ReleasePendingFunds;
use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\LedgerEntry;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\PayoutService;
use Modules\Lms\Services\WalletService;

class WalletPayoutTest extends TestCase
{
    public function test_pending_credit_release_and_balances(): void
    {
        $user = $this->user();
        $wallets = app(WalletService::class);

        $wallets->creditPending($user->id, Wallet::KIND_INSTRUCTOR, 4000, 'order_item', 'item-1', 'Earning', now()->subDay());
        $wallets->creditPending($user->id, Wallet::KIND_INSTRUCTOR, 2000, 'order_item', 'item-2', 'Future earning', now()->addDays(5));

        $wallet = $wallets->walletFor($user->id);
        $this->assertSame(6000, $wallet->pending_balance);
        $this->assertSame(0, $wallet->available_balance);
        $this->assertSame(2, LedgerEntry::query()->count());

        $released = $wallets->releaseDuePending();
        $this->assertSame(4000, $released);

        $wallet->refresh();
        $this->assertSame(2000, $wallet->pending_balance);
        $this->assertSame(4000, $wallet->available_balance);

        // Release entries are appended and the original credit is marked.
        $this->assertSame(4, LedgerEntry::query()->count());
        $original = LedgerEntry::query()->where('reference_id', 'item-1')->first();
        $this->assertNotNull($original->released_at);

        // Re-running the release command is a no-op.
        $this->assertSame(0, $wallets->releaseDuePending());
        $this->assertSame(4000, $wallet->fresh()->available_balance);
    }

    public function test_release_pending_funds_command(): void
    {
        $user = $this->user();
        app(WalletService::class)->creditPending($user->id, Wallet::KIND_INSTRUCTOR, 3000, 'order_item', 'item-1', null, now()->subMinute());

        $kernel = $this->app->make(Kernel::class);
        if (method_exists($kernel, 'registerCommand')) {
            $kernel->registerCommand($this->app->make(ReleasePendingFunds::class));
        }

        $this->artisan('lms:release-pending-funds')->assertSuccessful();

        $wallet = Wallet::query()->where('user_id', $user->id)->sole();
        $this->assertSame(0, $wallet->pending_balance);
        $this->assertSame(3000, $wallet->available_balance);
    }

    public function test_debit_uses_pending_first_then_available_and_allows_negative(): void
    {
        $user = $this->user();
        $wallets = app(WalletService::class);
        $wallets->creditPending($user->id, Wallet::KIND_INSTRUCTOR, 1000, 'order_item', 'item-1', null, now()->addDays(7));
        $wallets->creditAvailable($user->id, Wallet::KIND_INSTRUCTOR, 500, 'order_item', 'item-2');

        $wallets->debit($user->id, Wallet::KIND_INSTRUCTOR, 700, 'refund', 'refund-1');
        $wallet = $wallets->walletFor($user->id);
        $this->assertSame(300, $wallet->pending_balance);
        $this->assertSame(500, $wallet->available_balance);

        $wallets->debit($user->id, Wallet::KIND_INSTRUCTOR, 1000, 'refund', 'refund-2');
        $wallet->refresh();
        $this->assertSame(0, $wallet->pending_balance);
        $this->assertSame(-200, $wallet->available_balance);

        $debits = LedgerEntry::query()->where('type', 'debit')->get();
        $this->assertCount(3, $debits);
        $this->assertSame(-300, (int) LedgerEntry::query()->where('reference_id', 'refund-2')->where('bucket', 'pending')->value('amount'));
        $this->assertSame(-700, (int) LedgerEntry::query()->where('reference_id', 'refund-1')->where('bucket', 'pending')->value('amount'));
        $this->assertSame(-700, (int) LedgerEntry::query()->where('reference_id', 'refund-2')->where('bucket', 'available')->value('amount'));
    }

    public function test_ledger_entries_are_append_only(): void
    {
        $user = $this->user();
        app(WalletService::class)->creditAvailable($user->id, Wallet::KIND_INSTRUCTOR, 1000, 'seed', 'seed-1');
        $entry = LedgerEntry::query()->firstOrFail();

        $this->expectException(LogicException::class);
        $entry->update(['amount' => 9999]);
    }

    public function test_payout_request_reserves_and_paid_transitions_to_paid_bucket(): void
    {
        $user = $this->instructorUser();
        $wallets = app(WalletService::class);
        $payouts = app(PayoutService::class);
        $wallets->creditAvailable($user->id, Wallet::KIND_INSTRUCTOR, 10000, 'order_item', 'item-1');

        $payout = $payouts->request($user, '50.00');
        $this->assertSame(PayoutRequest::STATUS_REQUESTED, $payout->status);
        $this->assertSame(5000, $payout->amount);

        $wallet = $wallets->walletFor($user->id);
        $this->assertSame(5000, $wallet->available_balance);
        $this->assertSame(5000, $wallet->reserved_balance);
        $this->assertSame(0, $wallet->paid_balance);

        $adminId = $this->user(true)->id;
        $payout = $payouts->transition($payout, PayoutRequest::STATUS_UNDER_REVIEW, $adminId);
        $payout = $payouts->transition($payout, PayoutRequest::STATUS_APPROVED, $adminId);
        $payout = $payouts->transition($payout, PayoutRequest::STATUS_PROCESSING, $adminId);
        $payout = $payouts->transition($payout, PayoutRequest::STATUS_PAID, $adminId, 'Transferred');

        $this->assertSame(PayoutRequest::STATUS_PAID, $payout->status);
        $this->assertNotNull($payout->paid_at);
        $this->assertCount(5, $payout->histories);

        $wallet->refresh();
        $this->assertSame(5000, $wallet->available_balance);
        $this->assertSame(0, $wallet->reserved_balance);
        $this->assertSame(5000, $wallet->paid_balance);

        $this->assertSame(4, UserNotification::query()->where('user_id', $user->id)->where('event', 'payout.status_changed')->count());
        $this->assertTrue(AuditLog::query()->where('action', 'payout.paid')->exists());
    }

    public function test_payout_rejection_and_failure_release_reserved_funds(): void
    {
        $user = $this->instructorUser();
        $wallets = app(WalletService::class);
        $payouts = app(PayoutService::class);
        $wallets->creditAvailable($user->id, Wallet::KIND_INSTRUCTOR, 12000, 'order_item', 'item-1');
        $adminId = $this->user(true)->id;

        $first = $payouts->request($user, '50.00');
        $payouts->transition($first, PayoutRequest::STATUS_REJECTED, $adminId, 'Missing details');

        $wallet = $wallets->walletFor($user->id);
        $this->assertSame(12000, $wallet->available_balance);
        $this->assertSame(0, $wallet->reserved_balance);
        $this->assertSame(PayoutRequest::STATUS_REJECTED, $first->fresh()->status);

        $second = $payouts->request($user, '80.00');
        $payouts->transition($second, PayoutRequest::STATUS_APPROVED, $adminId);
        $payouts->transition($second, PayoutRequest::STATUS_PROCESSING, $adminId);
        $payouts->transition($second, PayoutRequest::STATUS_FAILED, $adminId, 'Bank rejected');
        $wallet->refresh();
        $this->assertSame(12000, $wallet->available_balance);
        $this->assertSame(0, $wallet->reserved_balance);
        $this->assertSame(PayoutRequest::STATUS_FAILED, $second->fresh()->status);

        // Retrying a failed payout reserves the funds again before paying.
        $retry = $payouts->transition($second->fresh(), PayoutRequest::STATUS_PROCESSING, $adminId);
        $this->assertSame(8000, $wallet->fresh()->reserved_balance);
        $this->assertSame(4000, $wallet->fresh()->available_balance);
        $paid = $payouts->transition($retry, PayoutRequest::STATUS_PAID, $adminId);
        $this->assertSame(PayoutRequest::STATUS_PAID, $paid->status);
        $this->assertSame(8000, $wallet->fresh()->paid_balance);
        $this->assertSame(0, $wallet->fresh()->reserved_balance);
    }

    public function test_payout_amount_validation(): void
    {
        $user = $this->instructorUser();
        $payouts = app(PayoutService::class);
        $wallets = app(WalletService::class);

        try {
            $payouts->request($user, '10.00');
            $this->fail('Minimum payout was not enforced.');
        } catch (CommerceException $exception) {
            $this->assertStringContainsString('minimum', strtolower($exception->getMessage()));
        }

        $wallets->creditAvailable($user->id, Wallet::KIND_INSTRUCTOR, 1000, 'order_item', 'item-1');

        try {
            $payouts->request($user, '50.00');
            $this->fail('Insufficient balance was not enforced.');
        } catch (CommerceException $exception) {
            $this->assertStringContainsString('balance', strtolower($exception->getMessage()));
        }

        $this->assertSame(0, PayoutRequest::query()->count());

        $this->travel(1)->days();
        $this->expectException(CommerceException::class);
        $payouts->transition(PayoutRequest::query()->create([
            'user_id' => $user->id,
            'wallet_id' => $wallets->walletFor($user->id)->id,
            'amount' => 5000,
            'status' => PayoutRequest::STATUS_PAID,
            'requested_at' => now(),
        ]), PayoutRequest::STATUS_PAID);
    }
}
