<?php

namespace Modules\Lms\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Modules\Lms\Actions\ChangeOrderStatus;
use Modules\Lms\Actions\MarkOrderPaid;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentEvent;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Payments\Gateways\PayPal;
use Modules\Lms\Payments\Gateways\Stripe;
use Modules\Lms\Services\CommerceUrl;
use Modules\Lms\Services\NotificationService;
use Modules\Lms\Support\Money;
use Throwable;

/**
 * Gateway callbacks. They answer 200 for events that need no action so the
 * gateway stops retrying, and accept the same event any number of times.
 */
class WebhookController
{
    public function __construct(
        protected MarkOrderPaid $markPaid,
        protected ChangeOrderStatus $changeStatus,
        protected NotificationService $notifications
    ) {}

    public function stripe(Request $request, string $method, Stripe $stripe): Response
    {
        $method = $this->method($stripe->key(), $method);

        abort_unless($stripe->verifySignature($request, $method), 400);

        $type = $request->json('type');
        $externalId = $this->externalId($request, $type, $method->id);

        return $this->handleEvent($stripe->key(), $externalId, is_string($type) ? $type : null, $request,
            function () use ($request, $method, $stripe, $type): void {
                $session = (array) $request->json('data.object');
                $payment = $stripe->findPayment((string) ($session['id'] ?? ''), $method);

                if (! $payment) {
                    return;
                }

                match ($type) {
                    'checkout.session.completed', 'checkout.session.async_payment_succeeded' => ($session['payment_status'] ?? null) === 'paid'
                        ? $this->settleStripe($payment, (int) ($session['amount_total'] ?? -1), (string) ($session['currency'] ?? ''), $session)
                        : null,
                    'checkout.session.expired' => $this->abandon($payment, false),
                    'checkout.session.async_payment_failed' => $this->abandon($payment, true),
                    default => null,
                };
            });
    }

    public function paypal(Request $request, string $method, PayPal $paypal): Response
    {
        $method = $this->method($paypal->key(), $method);

        abort_unless($paypal->isConfigured($method) && $paypal->verifySignature($request, $method), 400);

        $type = $request->json('event_type');
        $externalId = $this->externalId($request, $type, $method->id);

        return $this->handleEvent($paypal->key(), $externalId, is_string($type) ? $type : null, $request,
            function () use ($request, $method, $paypal, $type): void {
                $resource = (array) $request->json('resource');

                if ($type === 'CHECKOUT.ORDER.APPROVED') {
                    $payment = $paypal->findPayment($resource['id'] ?? null, $method);

                    // Never capture money for an order that can no longer be fulfilled.
                    if ($payment && in_array($payment->order->status, [Order::STATUS_PENDING, Order::STATUS_PROCESSING, Order::STATUS_FAILED], true)) {
                        $paypal->capture($payment->reference, $method);
                    }
                }

                if ($type === 'PAYMENT.CAPTURE.COMPLETED') {
                    $payment = $paypal->findPayment(data_get($resource, 'supplementary_data.related_ids.order_id'), $method);

                    if (! $payment) {
                        return;
                    }

                    $currency = strtoupper(trim((string) data_get($resource, 'amount.currency_code', '')));
                    $value = (string) data_get($resource, 'amount.value', '');

                    try {
                        $amount = Money::toMinor($value, $currency);
                    } catch (InvalidArgumentException $exception) {
                        Log::warning('Payment capture amount could not be parsed.', [
                            'order' => $payment->order->number,
                            'value' => $value,
                            'currency' => $currency,
                        ]);

                        return;
                    }

                    $metadata = [];
                    $captureId = data_get($resource, 'id');

                    if (is_string($captureId) && $captureId !== '') {
                        $metadata['paypal_capture_id'] = $captureId;
                    }

                    $this->settlePaypal($payment, $amount, $currency, $metadata);
                }

                if (in_array($type, ['PAYMENT.CAPTURE.DENIED', 'CHECKOUT.ORDER.DECLINED'], true)) {
                    $reference = $type === 'CHECKOUT.ORDER.DECLINED'
                        ? ($resource['id'] ?? null)
                        : data_get($resource, 'supplementary_data.related_ids.order_id');

                    $payment = $paypal->findPayment(is_scalar($reference) ? (string) $reference : null, $method);

                    if ($payment) {
                        $this->abandon($payment, true);
                    }
                }
            });
    }

    /**
     * Record and process an event once. A repeated external id, even with a
     * different event type, is acknowledged without running the handler again.
     */
    protected function handleEvent(string $gateway, string $externalId, ?string $type, Request $request, callable $process): Response
    {
        if (PaymentEvent::query()->where('gateway', $gateway)->where('external_id', $externalId)->exists()) {
            return response()->noContent(200);
        }

        try {
            $event = PaymentEvent::query()->create([
                'gateway' => $gateway,
                'external_id' => $externalId,
                'event_type' => $type,
                'payload' => $request->json()->all() ?: null,
                'status' => PaymentEvent::STATUS_RECEIVED,
                'attempts' => 1,
            ]);
        } catch (QueryException $exception) {
            // Another worker claimed the same event between the check and insert.
            if (PaymentEvent::query()->where('gateway', $gateway)->where('external_id', $externalId)->exists()) {
                return response()->noContent(200);
            }

            throw $exception;
        }

        try {
            $process();

            $event->markProcessed();

            return response()->noContent(200);
        } catch (Throwable $exception) {
            report($exception);

            $event->update([
                'status' => PaymentEvent::STATUS_FAILED,
                'attempts' => $event->attempts + 1,
                'error' => $exception->getMessage(),
                'processed_at' => null,
            ]);

            return response()->noContent(500);
        }
    }

    /**
     * Prefer the gateway's own event id. Older payloads without one get a hash
     * of the event type and a canonical form of the payload.
     */
    protected function externalId(Request $request, mixed $type, ?string $scope = null): string
    {
        $id = $request->json('id');

        if (is_string($id) && $id !== '') {
            return $id;
        }

        $payload = $this->canonicalize($request->json()->all());

        return hash('sha256', ($scope ?? '').'|'.(is_string($type) ? $type : '').'|'.json_encode($payload));
    }

    protected function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn ($item) => $this->canonicalize($item), $value);
    }

    /** An inactive method still receives callbacks for payments already started. */
    protected function method(string $driver, string $id): PaymentMethod
    {
        return PaymentMethod::query()->where('driver', $driver)->findOrFail($id);
    }

    protected function settleStripe(Payment $payment, int $amount, string $currency, array $session): void
    {
        if ($amount !== (int) $payment->amount || strcasecmp($currency, (string) $payment->currency) !== 0) {
            Log::warning('Stripe payment amount mismatch.', [
                'order' => $payment->order?->number,
                'amount' => $amount,
                'currency' => $currency,
            ]);

            return;
        }

        $metadata = [];
        $intent = $session['payment_intent'] ?? null;

        if (is_string($intent) && $intent !== '') {
            $metadata['stripe_payment_intent'] = $intent;
        }

        if (is_string($session['charge'] ?? null) && $session['charge'] !== '') {
            $metadata['stripe_charge'] = $session['charge'];
        }

        $this->settle($payment, $metadata);
    }

    protected function settlePaypal(Payment $payment, int $amount, string $currency, array $metadata): void
    {
        if ($amount !== (int) $payment->amount || strcasecmp($currency, (string) $payment->currency) !== 0) {
            Log::warning('PayPal payment amount mismatch.', [
                'order' => $payment->order?->number,
                'amount' => $amount,
                'currency' => $currency,
            ]);

            return;
        }

        $this->settle($payment, $metadata);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    protected function settle(Payment $payment, array $metadata = []): void
    {
        if ($payment->status !== Payment::STATUS_SUCCEEDED) {
            $payment->markPaid($metadata);
        } elseif ($metadata !== []) {
            $payment->update(['metadata' => array_merge($payment->metadata ?? [], $metadata)]);
        }

        $order = Order::query()->find($payment->order_id);

        if ($order) {
            $this->markPaid->handle($order);
        }
    }

    protected function abandon(Payment $payment, bool $failed): void
    {
        if ($payment->status === Payment::STATUS_SUCCEEDED) {
            return;
        }

        if ($failed) {
            $payment->markFailed('Gateway reported failure');
        } else {
            $payment->markExpired();
        }

        $order = $payment->order()->first();

        if (! $order) {
            return;
        }

        if ($order->status === Order::STATUS_PENDING) {
            try {
                $this->changeStatus->handle($order, Order::STATUS_CANCELLED);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $this->notifications->send(
            (string) $order->user_id,
            'payment.failed',
            ['number' => $order->number],
            CommerceUrl::route('checkout.result', ['order' => $order->number])
        );
    }
}
