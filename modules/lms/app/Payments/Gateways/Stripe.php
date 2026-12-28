<?php

namespace Modules\Lms\Payments\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Payments\ClosesPayments;
use Modules\Lms\Payments\PaymentGateway;
use Modules\Lms\Payments\PaymentIntent;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Support\Currency;

/**
 * Stripe Checkout (hosted page).
 */
class Stripe implements ClosesPayments, PaymentGateway
{
    protected const SIGNATURE_TOLERANCE = 300;

    public function key(): string
    {
        return 'stripe';
    }

    public function label(): string
    {
        return 'Stripe';
    }

    public function fields(): array
    {
        return [
            'secret' => ['label' => 'Secret key', 'secret' => true],
            'webhook_secret' => ['label' => 'Webhook signing secret', 'secret' => true],
        ];
    }

    public function isConfigured(PaymentMethod $method): bool
    {
        return filled($method->setting('secret')) && filled($method->setting('webhook_secret'));
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function supportsCurrency(string $currency): bool
    {
        return Currency::isSupported($currency);
    }

    public function initiate(Order $order, PaymentMethod $method, string $returnUrl, string $cancelUrl): PaymentIntent
    {
        // Reusing the open session stops a customer paying twice.
        // Checkout sessions expire after 24 hours.
        $open = $order->payments()
            ->where('gateway', $this->key())
            ->where('status', Payment::STATUS_PENDING)
            ->where('created_at', '>', now()->subHours(24))
            ->latest('id')
            ->first();

        if ($open) {
            return new PaymentIntent($open->redirect_url);
        }

        $currency = strtoupper(trim((string) ($order->currency ?: Currency::base())));
        $email = $order->email ?: $order->user?->email;

        $response = $this->client($method)->asForm()->post('https://api.stripe.com/v1/checkout/sessions', [
            'mode' => 'payment',
            'client_reference_id' => $order->id,
            'customer_email' => $email,
            'success_url' => $returnUrl,
            'cancel_url' => $cancelUrl,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($currency),
                    'unit_amount' => (int) $order->total,
                    'product_data' => ['name' => 'Order '.$order->number],
                ],
            ]],
        ]);

        if ($response->failed()) {
            report(new \RuntimeException('Stripe session failed: '.$response->body()));

            throw CommerceException::make('gateway_error');
        }

        $order->payments()->create([
            'user_id' => $order->user_id,
            'payment_method_id' => $method->id,
            'gateway' => $this->key(),
            'reference' => $response->json('id'),
            'amount' => (int) $order->total,
            'currency' => $currency,
            'base_amount' => (int) $order->base_total,
            'exchange_rate' => $order->exchange_rate,
            'redirect_url' => $response->json('url'),
            'expires_at' => now()->addHours(24),
            'metadata' => ['stripe_session_id' => $response->json('id')],
        ]);

        return new PaymentIntent($response->json('url'));
    }

    public function close(Payment $payment, PaymentMethod $method): bool
    {
        if (blank($method->setting('secret'))) {
            return false;
        }

        if ($payment->status === Payment::STATUS_SUCCEEDED) {
            return false;
        }

        $url = 'https://api.stripe.com/v1/checkout/sessions/'.rawurlencode((string) $payment->reference);

        // Stripe refuses to expire a session that is no longer open, so ask
        // which way it ended: only an expired one is safely closed.
        $closed = $this->client($method)->post($url.'/expire')->successful()
            || $this->client($method)->get($url)->json('status') === 'expired';

        if ($closed && $payment->status !== Payment::STATUS_SUCCEEDED) {
            $payment->markExpired();
        }

        return $closed;
    }

    public function verifySignature(Request $request, PaymentMethod $method): bool
    {
        $secret = (string) $method->setting('webhook_secret');
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', (string) $request->header('Stripe-Signature')) as $part) {
            [$name, $value] = array_pad(explode('=', $part, 2), 2, '');

            if ($name === 't') {
                $timestamp = $value;
            } elseif ($name === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($secret === '' || ! ctype_digit((string) $timestamp) || abs(time() - (int) $timestamp) > self::SIGNATURE_TOLERANCE) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    public function findPayment(string $sessionId, PaymentMethod $method): ?Payment
    {
        return Payment::query()->with('order')
            ->where('gateway', $this->key())
            ->where('reference', $sessionId)
            ->whereHas('order', fn ($query) => $query->where('payment_method_id', $method->id))
            ->first();
    }

    /**
     * Issue a Stripe refund against the PaymentIntent (or charge) that settled
     * the checkout session.
     */
    public function refund(Payment $payment, int $amountMinor, PaymentMethod $method): ?string
    {
        $metadata = $payment->metadata ?? [];
        $paymentIntent = $metadata['stripe_payment_intent'] ?? null;
        $charge = $metadata['stripe_charge'] ?? null;

        if (blank($paymentIntent) && blank($charge) && filled($payment->reference)) {
            $session = $this->client($method)->get('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode((string) $payment->reference));
            $session->throw();
            $paymentIntent = $session->json('payment_intent');
        }

        if (blank($paymentIntent) && blank($charge)) {
            return null;
        }

        $payload = ['amount' => $amountMinor];

        if (filled($paymentIntent)) {
            $payload['payment_intent'] = (string) $paymentIntent;
        } else {
            $payload['charge'] = (string) $charge;
        }

        $response = $this->client($method)->asForm()->post('https://api.stripe.com/v1/refunds', $payload);
        $response->throw();

        return $response->json('id');
    }

    protected function client(PaymentMethod $method): PendingRequest
    {
        return Http::withToken((string) $method->setting('secret'))->timeout(20);
    }
}
