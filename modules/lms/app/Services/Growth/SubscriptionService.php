<?php

namespace Modules\Lms\Services\Growth;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Subscription;
use Modules\Lms\Models\SubscriptionPlan;
use Modules\Lms\Services\NotificationService;
use Throwable;

/**
 * Owns the subscription lifecycle: activation from paid orders, renewals,
 * cancellation, manual activation, expirations and the scheduled sweep.
 */
class SubscriptionService
{
    /**
     * Activate (or extend) subscriptions purchased through a paid order.
     *
     * Order items are tracked in subscription metadata so replaying the same
     * event never activates or extends a subscription twice.
     *
     * @return list<Subscription>
     */
    public function activateFromOrder(Order $order): array
    {
        $userId = $order->user_id === null ? null : (string) $order->user_id;

        if ($userId === null || $userId === '') {
            return [];
        }

        $order->loadMissing(['items', 'paymentMethod']);

        $processed = DB::transaction(function () use ($order, $userId): array {
            $processedIds = $this->processedOrderItemIds($userId);
            $gateway = $order->paymentMethod?->driver;
            $subscriptions = [];
            $now = CarbonImmutable::now();

            foreach ($order->items as $item) {
                if ($item->item_type !== OrderItem::TYPE_SUBSCRIPTION_PLAN) {
                    continue;
                }

                $itemId = (string) $item->getKey();

                if (in_array($itemId, $processedIds, true)) {
                    continue;
                }

                $plan = SubscriptionPlan::query()->find($item->item_id);

                if ($plan === null) {
                    continue;
                }

                // Only one active membership per user: expire other plans.
                Subscription::query()
                    ->where('user_id', $userId)
                    ->where('plan_id', '!=', $plan->getKey())
                    ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_PAST_DUE])
                    ->lockForUpdate()
                    ->get()
                    ->each(fn (Subscription $other) => $this->expire($other, $now));

                $existing = Subscription::query()
                    ->where('user_id', $userId)
                    ->where('plan_id', $plan->getKey())
                    ->whereIn('status', [
                        Subscription::STATUS_PENDING,
                        Subscription::STATUS_ACTIVE,
                        Subscription::STATUS_PAST_DUE,
                    ])
                    ->orderByDesc('current_period_end')
                    ->orderByDesc('created_at')
                    ->lockForUpdate()
                    ->first();

                $metadata = is_array($existing?->metadata) ? $existing->metadata : [];
                $metadata['activated_order_item_ids'] = array_values(array_unique(array_merge(
                    array_map('strval', (array) ($metadata['activated_order_item_ids'] ?? [])),
                    [$itemId]
                )));
                $metadata['last_order_id'] = (string) $order->getKey();
                $metadata['last_order_item_id'] = $itemId;

                $isExtending = $existing !== null
                    && $existing->status === Subscription::STATUS_ACTIVE
                    && $existing->current_period_end !== null
                    && $existing->current_period_end->gt($now);

                if ($isExtending) {
                    $periodStart = CarbonImmutable::instance($existing->current_period_end);
                    $periodEnd = $this->addInterval($periodStart, $plan);

                    $existing->fill([
                        'status' => Subscription::STATUS_ACTIVE,
                        'current_period_start' => $periodStart,
                        'current_period_end' => $periodEnd,
                        'cancel_at_period_end' => false,
                        'cancelled_at' => null,
                        'ends_at' => null,
                        'started_at' => $existing->started_at ?? $now,
                        'gateway' => $gateway ?: $existing->gateway,
                        'metadata' => $metadata,
                    ]);

                    $existing->save();
                    $subscription = $existing;
                } else {
                    $periodStart = $now;
                    $periodEnd = $this->addInterval($periodStart, $plan);

                    $attributes = [
                        'status' => Subscription::STATUS_ACTIVE,
                        'gateway' => $gateway ?? $existing?->gateway,
                        'current_period_start' => $periodStart,
                        'current_period_end' => $periodEnd,
                        'cancel_at_period_end' => false,
                        'cancelled_at' => null,
                        'started_at' => $now,
                        'ends_at' => null,
                        'metadata' => $metadata,
                    ];

                    if ($existing !== null) {
                        $existing->fill($attributes);
                        $existing->save();
                        $subscription = $existing;
                    } else {
                        $subscription = Subscription::query()->create($attributes + [
                            'user_id' => $userId,
                            'plan_id' => $plan->getKey(),
                        ]);
                    }
                }

                $this->grantForSubscription($subscription, $plan);

                $processedIds[] = $itemId;
                $subscriptions[] = $subscription->refresh();
            }

            return $subscriptions;
        });

        return $processed;
    }

    /**
     * Cancel a subscription either immediately or at the end of the period.
     */
    public function cancel(Subscription $subscription, bool $immediate = false): Subscription
    {
        if (in_array($subscription->status, [Subscription::STATUS_EXPIRED, Subscription::STATUS_CANCELLED], true)) {
            return $subscription;
        }

        if ($immediate) {
            $subscription->fill([
                'status' => Subscription::STATUS_CANCELLED,
                'cancel_at_period_end' => false,
                'cancelled_at' => $subscription->cancelled_at ?? now(),
                'ends_at' => now(),
            ])->save();

            $this->revokeForSubscription($subscription);

            return $subscription->refresh();
        }

        $subscription->fill([
            'cancel_at_period_end' => true,
            'cancelled_at' => $subscription->cancelled_at ?? now(),
        ]);

        if ($subscription->status === Subscription::STATUS_ACTIVE
            && $subscription->current_period_end !== null
            && $subscription->current_period_end->lte(now())) {
            $subscription->save();
            $this->expire($subscription);

            return $subscription->refresh();
        }

        $subscription->save();

        return $subscription->refresh();
    }

    /**
     * Expire a subscription and revoke its course grants.
     */
    public function expire(Subscription $subscription, ?CarbonInterface $at = null): Subscription
    {
        if ($subscription->status !== Subscription::STATUS_EXPIRED) {
            $subscription->fill([
                'status' => Subscription::STATUS_EXPIRED,
                'ends_at' => $at ?? now(),
            ])->save();
        }

        $this->revokeForSubscription($subscription);

        return $subscription->refresh();
    }

    /**
     * Manually activate/reactivate a subscription (admin action).
     */
    public function activate(Subscription $subscription, ?CarbonInterface $at = null): Subscription
    {
        return DB::transaction(function () use ($subscription, $at): Subscription {
            $now = $at !== null ? CarbonImmutable::instance($at) : CarbonImmutable::now();
            $plan = $subscription->plan()->first();

            Subscription::query()
                ->where('user_id', $subscription->user_id)
                ->where('id', '!=', $subscription->getKey())
                ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_PAST_DUE])
                ->lockForUpdate()
                ->get()
                ->each(fn (Subscription $other) => $this->expire($other, $now));

            $hasFuturePeriod = $subscription->status === Subscription::STATUS_ACTIVE
                && $subscription->current_period_end !== null
                && $subscription->current_period_end->gt($now);

            if ($hasFuturePeriod) {
                $subscription->fill([
                    'status' => Subscription::STATUS_ACTIVE,
                    'cancel_at_period_end' => false,
                    'cancelled_at' => null,
                    'ends_at' => null,
                ])->save();
            } else {
                $periodStart = $now;
                $periodEnd = $plan !== null ? $this->addInterval($periodStart, $plan) : $periodStart->addMonth();

                $subscription->fill([
                    'status' => Subscription::STATUS_ACTIVE,
                    'started_at' => $subscription->started_at ?? $now,
                    'current_period_start' => $periodStart,
                    'current_period_end' => $periodEnd,
                    'cancel_at_period_end' => false,
                    'cancelled_at' => null,
                    'ends_at' => null,
                ])->save();
            }

            if ($plan !== null) {
                $this->grantForSubscription($subscription, $plan);
            }

            return $subscription->refresh();
        });
    }

    /**
     * The user's current subscription (active, or past due within grace).
     */
    public function activeFor(object|string $user): ?Subscription
    {
        $userId = is_object($user)
            ? (string) ($user->getAuthIdentifier() ?? $user->getKey())
            : $user;

        $now = now();
        $graceDays = $this->graceDays();

        return Subscription::query()
            ->where('user_id', $userId)
            ->where(function ($query) use ($now, $graceDays): void {
                $query->where(function ($query) use ($now): void {
                    $query->where('status', Subscription::STATUS_ACTIVE)
                        ->where(function ($query) use ($now): void {
                            $query->whereNull('current_period_end')
                                ->orWhere('current_period_end', '>', $now);
                        });
                })->orWhere(function ($query) use ($now, $graceDays): void {
                    $query->where('status', Subscription::STATUS_PAST_DUE)
                        ->whereNotNull('current_period_end')
                        ->where('current_period_end', '>', $now->copy()->subDays($graceDays));
                });
            })
            ->with(['plan.translations'])
            ->orderByDesc('current_period_end')
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * Scheduled sweep: renewal reminders, grace-period transitions and expiry.
     *
     * @return array{reminders: int, past_due: int, expired: int}
     */
    public function process(?CarbonInterface $now = null): array
    {
        $now = $now !== null ? CarbonImmutable::instance($now) : CarbonImmutable::now();
        $stats = ['reminders' => 0, 'past_due' => 0, 'expired' => 0];

        $reminders = Subscription::query()
            ->where('status', Subscription::STATUS_ACTIVE)
            ->where('cancel_at_period_end', false)
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '>', $now)
            ->where('current_period_end', '<=', $now->copy()->addDays(3))
            ->with(['plan.translations'])
            ->get();

        foreach ($reminders as $subscription) {
            $metadata = is_array($subscription->metadata) ? $subscription->metadata : [];
            $marker = $subscription->current_period_end->toIso8601String();

            if (($metadata['notified_renewal_for'] ?? null) === $marker) {
                continue;
            }

            app(NotificationService::class)->send(
                (string) $subscription->user_id,
                'subscription.renewing',
                [
                    'plan' => $this->planName($subscription),
                    'date' => $subscription->current_period_end->format('Y-m-d'),
                ],
                $this->studentSubscriptionUrl()
            );

            $metadata['notified_renewal_for'] = $marker;
            $subscription->forceFill(['metadata' => $metadata])->save();
            $stats['reminders']++;
        }

        $due = Subscription::query()
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_PAST_DUE])
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', $now)
            ->with(['plan.translations'])
            ->get();

        foreach ($due as $subscription) {
            if ($subscription->cancel_at_period_end) {
                $this->expire($subscription, $now);
                $this->notifyExpired($subscription);
                $stats['expired']++;

                continue;
            }

            $graceEnd = CarbonImmutable::instance($subscription->current_period_end)->addDays($this->graceDays());

            if ($now->lt($graceEnd)) {
                if ($subscription->status !== Subscription::STATUS_PAST_DUE) {
                    $subscription->fill(['status' => Subscription::STATUS_PAST_DUE])->save();
                    $stats['past_due']++;
                }

                continue;
            }

            $this->expire($subscription, $now);
            $this->notifyExpired($subscription);
            $stats['expired']++;
        }

        return $stats;
    }

    /**
     * Revoke every course grant produced by this subscription.
     */
    public function revokeForSubscription(Subscription $subscription): void
    {
        $enrollments = Enrollment::query()
            ->where('source', Enrollment::SOURCE_SUBSCRIPTION)
            ->where('source_id', (string) $subscription->getKey())
            ->get(['user_id', 'course_id']);

        foreach ($enrollments as $enrollment) {
            $this->enrollments()->revoke(
                (string) $enrollment->user_id,
                (string) $enrollment->course_id,
                Enrollment::SOURCE_SUBSCRIPTION,
                (string) $subscription->getKey()
            );
        }
    }

    protected function grantForSubscription(Subscription $subscription, SubscriptionPlan $plan): void
    {
        $expiresAt = $subscription->current_period_end;

        foreach ($this->courseIdsForPlan($plan) as $courseId) {
            $this->enrollments()->grant(
                (string) $subscription->user_id,
                (string) $courseId,
                Enrollment::SOURCE_SUBSCRIPTION,
                (string) $subscription->getKey(),
                $expiresAt
            );
        }
    }

    /**
     * @return list<string>
     */
    protected function courseIdsForPlan(SubscriptionPlan $plan): array
    {
        if ($plan->is_all_courses) {
            return Course::query()->published()->pluck('id')->map(fn ($id) => (string) $id)->all();
        }

        return $plan->courses()->pluck('lms_courses.id')->map(fn ($id) => (string) $id)->all();
    }

    /**
     * @return list<string>
     */
    protected function processedOrderItemIds(string $userId): array
    {
        return Subscription::query()
            ->where('user_id', $userId)
            ->get(['metadata'])
            ->flatMap(fn (Subscription $subscription) => array_map(
                'strval',
                (array) ($subscription->metadata['activated_order_item_ids'] ?? [])
            ))
            ->unique()
            ->values()
            ->all();
    }

    protected function addInterval(CarbonInterface $start, SubscriptionPlan $plan): CarbonImmutable
    {
        $count = max(1, (int) ($plan->interval_count ?: 1));
        $date = CarbonImmutable::instance($start);

        return $plan->billing_interval === SubscriptionPlan::INTERVAL_YEAR
            ? $date->addYearsNoOverflow($count)
            : $date->addMonthsNoOverflow($count);
    }

    public function graceDays(): int
    {
        return max(0, (int) setting('lms_subscription_grace_days', 3));
    }

    protected function planName(Subscription $subscription): string
    {
        $plan = $subscription->plan;

        return $plan !== null ? ($plan->displayName() ?: (string) $plan->getKey()) : '';
    }

    protected function notifyExpired(Subscription $subscription): void
    {
        app(NotificationService::class)->send(
            (string) $subscription->user_id,
            'subscription.expired',
            ['plan' => $this->planName($subscription)],
            $this->studentSubscriptionUrl()
        );
    }

    protected function studentSubscriptionUrl(): ?string
    {
        try {
            if (Route::has('frontend.student.subscription.index')) {
                return lms_route('student.subscription.index');
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    protected function enrollments(): EnrollmentAccess
    {
        return app(EnrollmentAccess::class);
    }
}
