<?php

namespace Modules\Lms\Services\Growth;

use Digbly\Core\Auth\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\AffiliateClick;
use Modules\Lms\Models\AffiliateConversion;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\NotificationService;
use Modules\Lms\Support\LmsException;
use Throwable;

/**
 * Affiliate programme: applications, attribution clicks, reporting and status
 * transitions. Commission payouts live in the wallet ledger contract.
 */
class AffiliateService
{
    public function apply(User $user, array $data = []): Affiliate
    {
        $existing = Affiliate::query()->where('user_id', $user->getKey())->first();

        if ($existing !== null) {
            return $existing;
        }

        $autoApprove = filter_var(setting('lms_affiliate_auto_approve', '0'), FILTER_VALIDATE_BOOLEAN);
        $status = $autoApprove ? Affiliate::STATUS_APPROVED : Affiliate::STATUS_PENDING;

        $affiliate = Affiliate::query()->create([
            'user_id' => $user->getKey(),
            'status' => $status,
            'referral_code' => $this->generateReferralCode(),
            'commission_rate' => $data['commission_rate'] ?? null,
            'cookie_days' => $data['cookie_days'] ?? null,
            'approved_at' => $autoApprove ? now() : null,
        ]);

        $audit = app(AuditLogger::class);

        if ($autoApprove) {
            $this->notifyApproved($affiliate);
            $audit->log('affiliate.approved', $affiliate, null, ['auto' => true], (string) $user->getKey());
        } else {
            $audit->log('affiliate.applied', $affiliate, null, [], (string) $user->getKey());
        }

        return $affiliate->refresh();
    }

    public function recordClick(Affiliate $affiliate, Request $request, ?Course $course = null): AffiliateClick
    {
        $userAgent = (string) ($request->userAgent() ?? '');
        $ip = (string) ($request->ip() ?? '');

        return AffiliateClick::query()->create([
            'affiliate_id' => $affiliate->getKey(),
            'course_id' => $course?->getKey(),
            'landing_url' => Str::limit($request->fullUrl(), 2048, ''),
            'ip_hash' => hash('sha256', $ip.'|'.(string) config('app.key')),
            'user_agent' => $userAgent !== '' ? mb_substr($userAgent, 0, 1000) : null,
        ]);
    }

    /**
     * Aggregate affiliate performance and wallet totals.
     *
     * @return array<string, int>
     */
    public function stats(Affiliate $affiliate): array
    {
        $conversions = AffiliateConversion::query()->where('affiliate_id', $affiliate->getKey());
        $valid = AffiliateConversion::query()
            ->where('affiliate_id', $affiliate->getKey())
            ->whereNotIn('status', [
                AffiliateConversion::STATUS_REJECTED,
                AffiliateConversion::STATUS_REVERSED,
            ]);

        $wallet = Wallet::query()
            ->where('user_id', $affiliate->user_id)
            ->where('kind', Wallet::KIND_AFFILIATE)
            ->first();

        $validRevenue = (int) (clone $valid)->sum('base_sale_amount');

        return [
            'clicks' => AffiliateClick::query()->where('affiliate_id', $affiliate->getKey())->count(),
            'conversions' => (clone $conversions)->count(),
            'valid_conversions' => (clone $valid)->count(),
            'revenue' => $validRevenue,
            'valid_revenue' => $validRevenue,
            'pending_commission' => (int) (clone $conversions)
                ->where('status', AffiliateConversion::STATUS_PENDING)
                ->sum('commission_amount'),
            'total_commission' => (int) (clone $valid)->sum('commission_amount'),
            'wallet_pending' => (int) ($wallet?->pending_balance ?? 0),
            'wallet_available' => (int) ($wallet?->available_balance ?? 0),
        ];
    }

    /**
     * Apply an administrative status transition.
     */
    public function transition(Affiliate $affiliate, string $action, ?string $reason = null, ?string $notes = null): Affiliate
    {
        return DB::transaction(function () use ($affiliate, $action, $reason, $notes): Affiliate {
            $from = $affiliate->status;

            switch ($action) {
                case 'approve':
                    $attributes = [
                        'status' => Affiliate::STATUS_APPROVED,
                        'approved_at' => $affiliate->approved_at ?? now(),
                        'rejection_reason' => null,
                    ];
                    $auditAction = 'affiliate.approved';
                    $notify = true;
                    break;
                case 'reject':
                    $attributes = [
                        'status' => Affiliate::STATUS_REJECTED,
                        'approved_at' => null,
                        'rejection_reason' => $reason ?: $notes,
                    ];
                    $auditAction = 'affiliate.rejected';
                    $notify = false;
                    break;
                case 'suspend':
                    $attributes = [
                        'status' => Affiliate::STATUS_SUSPENDED,
                        'rejection_reason' => $reason ?: $notes,
                    ];
                    $auditAction = 'affiliate.suspended';
                    $notify = false;
                    break;
                case 'resume':
                    $attributes = [
                        'status' => Affiliate::STATUS_APPROVED,
                        'approved_at' => $affiliate->approved_at ?? now(),
                        'rejection_reason' => null,
                    ];
                    $auditAction = 'affiliate.resumed';
                    $notify = true;
                    break;
                default:
                    throw LmsException::make('invalid_state');
            }

            $affiliate->fill($attributes)->save();

            if ($notify) {
                $this->notifyApproved($affiliate);
            }

            app(AuditLogger::class)->log($auditAction, $affiliate, null, [
                'action' => $action,
                'from' => $from,
                'to' => $affiliate->status,
                'reason' => $reason,
                'notes' => $notes,
            ]);

            return $affiliate->refresh();
        });
    }

    protected function generateReferralCode(): string
    {
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $code = strtoupper(Str::random(8));

            if (! Affiliate::query()->where('referral_code', $code)->exists()) {
                return $code;
            }
        }

        return strtoupper(Str::random(10));
    }

    protected function notifyApproved(Affiliate $affiliate): void
    {
        app(NotificationService::class)->send(
            (string) $affiliate->user_id,
            'affiliate.approved',
            [],
            $this->studentAffiliateUrl()
        );
    }

    protected function studentAffiliateUrl(): ?string
    {
        try {
            if (Route::has('frontend.student.affiliate.index')) {
                return lms_route('student.affiliate.index');
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }
}
