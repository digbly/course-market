<?php

namespace Modules\Lms\Payments\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Payments\ClosesPayments;
use Modules\Lms\Payments\PaymentGateway;
use Modules\Lms\Payments\PaymentIntent;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;

/**
 * PayPal Orders v2. The approval webhook triggers the capture.
 */
class PayPal implements ClosesPayments, PaymentGateway
{
    /** @var array<string, array{token: string, expires_at: int}> */
    protected array $tokens = [];

    public function key(): string
    {
        return 'paypal';
    }

    public function label(): string
    {
        return 'PayPal';
    }

    public function fields(): array
    {
        return [
            'client_id' => ['label' => 'Client ID'],
            'secret' => ['label' => 'Secret', 'secret' => true],
            'webhook_id' => ['label' => 'Webhook ID'],
            'mode' => ['label' => 'Mode', 'options' => ['sandbox', 'live']],
        ];
    }

    public function isConfigured(PaymentMethod $method): bool
    {
        return filled($method->setting('client_id'))
            && filled($method->setting('secret'))
            && filled($method->setting('webhook_id'));
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function supportsCurrency(string $currency): bool
    {
        return in_array(strtoupper(trim($currency)), [
            'USD', 'EUR', 'GBP', 'JPY', 'AUD', 'CAD', 'CNY', 'SGD', 'THB', 'MYR', 'PHP',
        ], true);
    }

    public function initiate(Order $order, PaymentMethod $method, string $returnUrl, string $cancelUrl): PaymentIntent
    {
        // An approval link is only dependable for a few hours.
        $open = $order->payments()
            ->where('gateway', $this->key())
            ->where('status', Payment::STATUS_PENDING)
            ->where('created_at', '>', now()->subHours(3))
            ->latest('id')
            ->first();

        if ($open) {
            return new PaymentIntent($open->redirect_url);
        }

        $currency = strtoupper(trim((string) ($order->currency ?: Currency::base())));

        $response = $this->client($method)->post($this->url($method, '/v2/checkout/orders'), [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $order->id,
                'invoice_id' => $order->number,
                'amount' => [
                    'currency_code' => $currency,
                    'value' => Money::toDecimal((int) $order->total, $currency),
                ],
            ]],
            'application_context' => [
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
                'user_action' => 'PAY_NOW',
            ],
        ]);

        $approve = collect($response->json('links'))->firstWhere('rel', 'approve')['href'] ?? null;

        if ($response->failed() || $approve === null) {
            report(new \RuntimeException('PayPal order failed: '.$response->body()));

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
            'redirect_url' => $approve,
            'expires_at' => now()->addHours(3),
            'metadata' => ['paypal_order_id' => $response->json('id')],
        ]);

        return new PaymentIntent($approve);
    }

    /**
     * PayPal has no close endpoint for an approved order, but the capture
     * webhook refuses cancelled/paid orders, so marking it expired locally is
     * enough to stop it being treated as open.
     */
    public function close(Payment $payment, PaymentMethod $method): bool
    {
        return DB::transaction(function () use ($payment): bool {
            $locked = Payment::query()->lockForUpdate()->find($payment->getKey());

            if (! $locked) {
                return false;
            }

            // Never overwrite money that was actually received.
            if ($locked->status === Payment::STATUS_SUCCEEDED) {
                return false;
            }

            if ($locked->status === Payment::STATUS_CANCELLED) {
                return true;
            }

            if ($locked->status !== Payment::STATUS_PENDING) {
                return false;
            }

            $locked->markExpired();

            return true;
        });
    }

    public function capture(string $reference, PaymentMethod $method): void
    {
        $response = $this->client($method)
            ->withHeaders(['PayPal-Request-Id' => 'capture-'.$reference])
            ->withBody('{}', 'application/json')
            ->post($this->url($method, "/v2/checkout/orders/{$reference}/capture"));

        // A redelivered approval finds the order already captured; the capture
        // webhook is what marks it paid.
        if ($response->failed() && $response->json('details.0.issue') !== 'ORDER_ALREADY_CAPTURED') {
            $response->throw();
        }
    }

    public function verifySignature(Request $request, PaymentMethod $method): bool
    {
        $response = $this->client($method)->post($this->url($method, '/v1/notifications/verify-webhook-signature'), [
            'auth_algo' => $request->header('PayPal-Auth-Algo'),
            'cert_url' => $request->header('PayPal-Cert-Url'),
            'transmission_id' => $request->header('PayPal-Transmission-Id'),
            'transmission_sig' => $request->header('PayPal-Transmission-Sig'),
            'transmission_time' => $request->header('PayPal-Transmission-Time'),
            'webhook_id' => $method->setting('webhook_id'),
            'webhook_event' => $request->json()->all(),
        ]);

        return $response->json('verification_status') === 'SUCCESS';
    }

    public function findPayment(?string $reference, PaymentMethod $method): ?Payment
    {
        return Payment::query()->with('order')
            ->where('gateway', $this->key())
            ->where('reference', (string) $reference)
            ->whereHas('order', fn ($query) => $query->where('payment_method_id', $method->id))
            ->first();
    }

    /**
     * Refund a captured PayPal payment using the capture id stored from the
     * PAYMENT.CAPTURE.COMPLETED webhook.
     */
    public function refund(Payment $payment, int $amountMinor, PaymentMethod $method): ?string
    {
        $captureId = $payment->metadata['paypal_capture_id'] ?? null;

        if (blank($captureId)) {
            return null;
        }

        $currency = strtoupper((string) ($payment->currency ?: Currency::base()));

        $response = $this->client($method)->post(
            $this->url($method, '/v2/payments/captures/'.rawurlencode((string) $captureId).'/refund'),
            [
                'amount' => [
                    'currency_code' => $currency,
                    'value' => Money::toDecimal($amountMinor, $currency),
                ],
            ]
        );

        $response->throw();

        return $response->json('id');
    }

    protected function client(PaymentMethod $method): PendingRequest
    {
        return Http::withToken($this->accessToken($method))->acceptJson()->timeout(20);
    }

    protected function accessToken(PaymentMethod $method): string
    {
        $cacheKey = $method->id.'|'.($method->setting('mode') ?? 'sandbox');
        $cached = $this->tokens[$cacheKey] ?? null;

        if (is_array($cached) && $cached['expires_at'] > time() + 30) {
            return $cached['token'];
        }

        $response = Http::asForm()
            ->withBasicAuth((string) $method->setting('client_id'), (string) $method->setting('secret'))
            ->timeout(20)
            ->post($this->url($method, '/v1/oauth2/token'), ['grant_type' => 'client_credentials'])
            ->throw();

        $token = (string) $response->json('access_token');
        $lifetime = (int) $response->json('expires_in', 3600);

        $this->tokens[$cacheKey] = [
            'token' => $token,
            'expires_at' => time() + max(60, $lifetime),
        ];

        return $token;
    }

    protected function url(PaymentMethod $method, string $path): string
    {
        $host = $method->setting('mode') === 'live' ? 'api-m.paypal.com' : 'api-m.sandbox.paypal.com';

        return "https://{$host}{$path}";
    }
}
