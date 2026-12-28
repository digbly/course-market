<?php

namespace Modules\Lms\Listeners;

use Illuminate\Support\Facades\DB;
use Modules\Lms\Contracts\WalletLedger;
use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\AffiliateConversion;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\AuditLogger;

class RecordAffiliateConversionOnOrderPaid
{
    public function handle(OrderPaid $event): void
    {
        $order = $event->order;

        if ($order->affiliate_id === null) {
            return;
        }

        $affiliate = Affiliate::query()->find($order->affiliate_id);

        if ($affiliate === null || ! $affiliate->isApproved()) {
            return;
        }

        if ($order->user_id !== null && (string) $order->user_id === (string) $affiliate->user_id) {
            return;
        }

        $order->loadMissing('items');
        $rate = $affiliate->effectiveRate();
        $wallet = app(WalletLedger::class);
        $audit = app(AuditLogger::class);
        $holdDays = max(0, (int) setting('lms_payout_hold_days', 7));

        foreach ($order->items as $item) {
            if (! in_array($item->item_type, [
                OrderItem::TYPE_COURSE,
                OrderItem::TYPE_BUNDLE,
                OrderItem::TYPE_SUBSCRIPTION_PLAN,
            ], true)) {
                continue;
            }

            DB::transaction(function () use ($order, $item, $affiliate, $rate, $wallet, $audit, $holdDays): void {
                $baseSale = max(0, (int) $item->base_price);
                $commission = (int) round($baseSale * $rate / 100);

                $conversion = AffiliateConversion::query()->firstOrCreate(
                    ['order_item_id' => $item->getKey()],
                    [
                        'affiliate_id' => $affiliate->getKey(),
                        'order_id' => $order->getKey(),
                        'buyer_user_id' => $order->user_id,
                        'commission_rate' => $rate,
                        'sale_amount' => max(0, (int) $item->price),
                        'base_sale_amount' => $baseSale,
                        'commission_amount' => $commission,
                        'status' => AffiliateConversion::STATUS_PENDING,
                    ]
                );

                if (! $conversion->wasRecentlyCreated) {
                    return;
                }

                if ($commission > 0) {
                    $availableAt = now()->addDays($holdDays);

                    $wallet->creditPending(
                        (string) $affiliate->user_id,
                        Wallet::KIND_AFFILIATE,
                        $commission,
                        'affiliate_conversion',
                        (string) $conversion->getKey(),
                        __('lms_growth.affiliate.ledger_credit', ['order' => (string) ($order->number ?? $order->getKey())]),
                        $availableAt
                    );
                }

                $audit->log('affiliate.conversion_recorded', $conversion, null, [
                    'order_id' => $order->getKey(),
                    'order_item_id' => $item->getKey(),
                    'commission_amount' => $commission,
                    'commission_rate' => $rate,
                ]);
            });
        }
    }
}
