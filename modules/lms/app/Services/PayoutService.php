<?php

namespace Modules\Lms\Services;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\PayoutHistory;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;
use Throwable;

class PayoutService
{
    /** @var array<string, list<string>> */
    public const TRANSITIONS = [
        PayoutRequest::STATUS_REQUESTED => [
            PayoutRequest::STATUS_UNDER_REVIEW,
            PayoutRequest::STATUS_APPROVED,
            PayoutRequest::STATUS_REJECTED,
            PayoutRequest::STATUS_CANCELLED,
        ],
        PayoutRequest::STATUS_UNDER_REVIEW => [
            PayoutRequest::STATUS_APPROVED,
            PayoutRequest::STATUS_REJECTED,
            PayoutRequest::STATUS_CANCELLED,
        ],
        PayoutRequest::STATUS_APPROVED => [
            PayoutRequest::STATUS_PROCESSING,
            PayoutRequest::STATUS_REJECTED,
            PayoutRequest::STATUS_CANCELLED,
        ],
        PayoutRequest::STATUS_PROCESSING => [
            PayoutRequest::STATUS_PAID,
            PayoutRequest::STATUS_FAILED,
        ],
        PayoutRequest::STATUS_FAILED => [
            PayoutRequest::STATUS_PROCESSING,
            PayoutRequest::STATUS_REJECTED,
        ],
        PayoutRequest::STATUS_PAID => [],
        PayoutRequest::STATUS_REJECTED => [],
        PayoutRequest::STATUS_CANCELLED => [],
    ];

    public function __construct(
        protected WalletService $wallets,
        protected NotificationService $notifications,
        protected AuditLogger $audit
    ) {}

    public function minimumMinor(): int
    {
        return max(0, (int) setting('lms_min_payout_amount', config('lms.commission.min_payout', 5000)));
    }

    /**
     * Request a payout from the instructor's available balance. The requested
     * amount is reserved immediately.
     *
     * @param  array<string, mixed>|null  $details
     */
    public function request(User $user, string|int $amount, ?array $details = null): PayoutRequest
    {
        $baseCurrency = Currency::base();

        try {
            $minor = is_int($amount)
                ? $amount
                : Money::toMinor(trim((string) $amount), $baseCurrency);
        } catch (Throwable) {
            throw CommerceException::make('amount_invalid');
        }

        if ($minor <= 0) {
            throw CommerceException::make('amount_invalid');
        }

        $minimum = $this->minimumMinor();

        if ($minor < $minimum) {
            throw CommerceException::make('payout_minimum', ['amount' => Money::format($minimum, $baseCurrency)]);
        }

        $userId = (string) $user->getAuthIdentifier();
        $details ??= $this->profilePayoutDetails($userId);

        $payout = DB::transaction(function () use ($userId, $minor, $details): PayoutRequest {
            $wallet = $this->wallets->walletFor($userId, Wallet::KIND_INSTRUCTOR);
            $locked = Wallet::query()->lockForUpdate()->findOrFail($wallet->getKey());

            if ((int) $locked->available_balance < $minor) {
                throw CommerceException::make('insufficient_balance');
            }

            $payout = PayoutRequest::query()->create([
                'user_id' => $userId,
                'wallet_id' => $locked->id,
                'amount' => $minor,
                'payout_details' => $details,
                'status' => PayoutRequest::STATUS_REQUESTED,
                'requested_at' => now(),
            ]);

            $this->wallets->reserve(
                $userId,
                Wallet::KIND_INSTRUCTOR,
                $minor,
                'payout',
                (string) $payout->id,
                __('lms_commerce.ledger.payout_reserve', ['number' => $payout->reference()])
            );

            $this->history($payout, null, PayoutRequest::STATUS_REQUESTED, null, $userId);

            return $payout;
        });

        $this->audit->log('payout.requested', $payout, 'Payout requested', [
            'number' => $payout->reference(),
            'amount' => (int) $payout->amount,
            'user_id' => $userId,
        ]);

        return $payout->load('histories');
    }

    /**
     * Admin status transition. Paid converts reserved funds to paid; rejected,
     * cancelled and failed release reserved funds back to available.
     */
    public function transition(PayoutRequest $payout, string $to, ?string $actorId = null, ?string $note = null): PayoutRequest
    {
        $updated = DB::transaction(function () use ($payout, $to, $actorId, $note): PayoutRequest {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->getKey());
            $from = (string) $locked->status;

            if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
                throw CommerceException::make('status_transition');
            }

            $attributes = ['status' => $to];

            if ($note !== null) {
                $attributes['admin_note'] = $note;
            }

            if (in_array($to, [PayoutRequest::STATUS_UNDER_REVIEW, PayoutRequest::STATUS_APPROVED, PayoutRequest::STATUS_REJECTED], true)) {
                $attributes['reviewed_at'] = now();
                $attributes['reviewed_by'] = $actorId;
            }

            if (in_array($to, [PayoutRequest::STATUS_PROCESSING, PayoutRequest::STATUS_PAID, PayoutRequest::STATUS_FAILED], true)) {
                $attributes['processed_at'] = now();
                $attributes['processed_by'] = $actorId;
            }

            if ($to === PayoutRequest::STATUS_PAID) {
                $attributes['paid_at'] = now();
            }

            $locked->update($attributes);

            $userId = (string) $locked->user_id;
            $amount = (int) $locked->amount;
            $reference = (string) $locked->id;

            if ($to === PayoutRequest::STATUS_PAID) {
                $this->wallets->markPaid(
                    $userId,
                    Wallet::KIND_INSTRUCTOR,
                    $amount,
                    'payout',
                    $reference,
                    __('lms_commerce.ledger.payout_paid', ['number' => $locked->reference()])
                );
            } elseif (in_array($to, [PayoutRequest::STATUS_REJECTED, PayoutRequest::STATUS_CANCELLED, PayoutRequest::STATUS_FAILED], true)) {
                $this->wallets->releaseReserve(
                    $userId,
                    Wallet::KIND_INSTRUCTOR,
                    $amount,
                    'payout',
                    $reference,
                    __('lms_commerce.ledger.payout_released', ['number' => $locked->reference()])
                );
            } elseif ($from === PayoutRequest::STATUS_FAILED && $to === PayoutRequest::STATUS_PROCESSING) {
                // A failed payout returned its funds to available; retrying
                // reserves them again before they can be marked paid.
                $this->wallets->reserve(
                    $userId,
                    Wallet::KIND_INSTRUCTOR,
                    $amount,
                    'payout',
                    $reference,
                    __('lms_commerce.ledger.payout_reserve', ['number' => $locked->reference()])
                );
            }

            $this->history($locked, $from, $to, $note, $actorId);

            return $locked;
        });

        $updated = $updated->fresh(['histories']);

        $this->notifications->send(
            (string) $updated->user_id,
            'payout.status_changed',
            [
                'number' => $updated->reference(),
                'status' => __('lms_commerce.payout_status.'.$to),
            ],
            CommerceUrl::route('instructor.payouts.index')
        );

        $this->audit->log('payout.'.$to, $updated, 'Payout status changed to '.$to, [
            'number' => $updated->reference(),
            'status' => $to,
            'note' => $note,
            'amount' => (int) $updated->amount,
        ], $actorId);

        return $updated;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function profilePayoutDetails(string $userId): ?array
    {
        $profile = InstructorProfile::query()->where('user_id', $userId)->first();
        $details = $profile?->payment_details;

        if (is_array($details)) {
            return $details;
        }

        if (is_string($details) && $details !== '') {
            $decoded = json_decode($details, true);

            return is_array($decoded) ? $decoded : ['details' => $details];
        }

        return null;
    }

    protected function history(PayoutRequest $payout, ?string $from, string $to, ?string $note, ?string $actorId): PayoutHistory
    {
        return PayoutHistory::query()->create([
            'payout_request_id' => $payout->id,
            'actor_id' => $actorId,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }
}
