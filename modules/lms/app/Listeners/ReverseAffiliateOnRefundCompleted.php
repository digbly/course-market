<?php

namespace Modules\Lms\Listeners;

use Illuminate\Support\Facades\DB;
use Modules\Lms\Contracts\WalletLedger;
use Modules\Lms\Events\RefundCompleted;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\AffiliateConversion;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\AuditLogger;

class ReverseAffiliateOnRefundCompleted
{
    public function handle(RefundCompleted $event): void
    {
        $refund = $event->refund;
        $refund->loadMissing('items');

        $wallet = app(WalletLedger::class);
        $audit = app(AuditLogger::class);

        foreach ($refund->items as $refundItem) {
            if ($refundItem->order_item_id === null) {
                continue;
            }

            $conversion = AffiliateConversion::query()
                ->where('order_item_id', $refundItem->order_item_id)
                ->first();

            if ($conversion === null || $conversion->status === AffiliateConversion::STATUS_REVERSED) {
                continue;
            }

            DB::transaction(function () use ($conversion, $refund, $refundItem, $wallet, $audit): void {
                $fresh = AffiliateConversion::query()->lockForUpdate()->find($conversion->getKey());

                if ($fresh === null || $fresh->status === AffiliateConversion::STATUS_REVERSED) {
                    return;
                }

                $fresh->update(['status' => AffiliateConversion::STATUS_REVERSED]);

                $affiliate = Affiliate::query()->find($fresh->affiliate_id);
                $amount = max(0, (int) $fresh->commission_amount);

                if ($affiliate !== null && $amount > 0) {
                    $wallet->debit(
                        (string) $affiliate->user_id,
                        Wallet::KIND_AFFILIATE,
                        $amount,
                        'affiliate_conversion_reversal',
                        (string) $fresh->getKey(),
                        __('lms_growth.affiliate.ledger_reversal', ['order' => (string) $refund->order_id])
                    );
                }

                $audit->log('affiliate.conversion_reversed', $fresh, null, [
                    'refund_id' => $refund->getKey(),
                    'order_item_id' => $refundItem->order_item_id,
                    'amount' => $amount,
                ]);
            });
        }
    }
}
