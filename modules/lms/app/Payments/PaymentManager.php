<?php

namespace Modules\Lms\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Support\Currency;
use Throwable;

class PaymentManager
{
    /** @var array<string, PaymentGateway> */
    protected array $gateways = [];

    /** Other modules add payment types by registering a gateway here. */
    public function register(PaymentGateway $gateway): void
    {
        $this->gateways[$gateway->key()] = $gateway;
    }

    /**
     * @return array<string, PaymentGateway>
     */
    public function all(): array
    {
        return $this->gateways;
    }

    /**
     * Payment methods a new order can use.
     *
     * @return Collection<int, PaymentMethod>
     */
    public function available(?string $currency = null): Collection
    {
        $currencyCode = $this->currencyCode($currency);

        return PaymentMethod::query()->active()->with('translations')->orderBy('position')->orderBy('created_at')->get()
            ->filter(fn (PaymentMethod $method) => $this->isUsable($method, $currencyCode))
            ->values();
    }

    public function findAvailable(string $id, ?string $currency = null): PaymentMethod
    {
        $method = PaymentMethod::query()->active()->with('translations')->find($id);

        if (! $method || ! $this->isUsable($method, $currency)) {
            throw CommerceException::make('payment_method_unavailable');
        }

        return $method;
    }

    public function isUsable(PaymentMethod $method, ?string $currency = null): bool
    {
        $gateway = $this->gateways[$method->driver] ?? null;

        return $gateway !== null
            && $gateway->isConfigured($method)
            && $gateway->supportsCurrency($this->currencyCode($currency));
    }

    protected function currencyCode(?string $currency): string
    {
        if ($currency === null || trim($currency) === '') {
            return Currency::base();
        }

        return strtoupper(trim($currency));
    }

    public function get(string $key): PaymentGateway
    {
        return $this->gateways[$key] ?? throw CommerceException::make('payment_method_unavailable');
    }

    public function label(string $key): string
    {
        return isset($this->gateways[$key]) ? $this->gateways[$key]->label() : $key;
    }

    /**
     * Best effort: an unreachable gateway must not undo what already happened to
     * the order. Payments left pending are the ones that could not be closed.
     */
    public function closePending(Order $order): void
    {
        $method = $order->paymentMethod()->with('translations')->first();

        foreach ($order->payments()->where('status', Payment::STATUS_PENDING)->get() as $payment) {
            $gateway = $this->gateways[$payment->gateway] ?? null;

            if (! $gateway instanceof ClosesPayments) {
                continue;
            }

            $method = $payment->paymentMethod ?: $method;

            if (! $method) {
                Log::warning('Payment session could not be closed without a payment method.', [
                    'order' => $order->number,
                    'reference' => $payment->reference,
                ]);

                continue;
            }

            try {
                if (! $gateway->close($payment, $method)) {
                    Log::warning('Payment session could not be closed.', ['order' => $order->number, 'reference' => $payment->reference]);
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    public function hasOpenPayment(Order $order): bool
    {
        $closable = array_keys(array_filter($this->gateways, fn (PaymentGateway $gateway) => $gateway instanceof ClosesPayments));

        if ($closable === []) {
            return false;
        }

        return $order->payments()
            ->where('status', Payment::STATUS_PENDING)
            ->whereIn('gateway', $closable)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    public function pay(Order $order, string $returnUrl, string $cancelUrl): PaymentIntent
    {
        if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_PROCESSING], true) || (int) $order->total <= 0) {
            throw CommerceException::make('order_not_payable');
        }

        try {
            $method = $order->paymentMethod()->with('translations')->first();

            // A method that was switched off still serves the orders already using it
            // as long as its driver is configured.
            if (! $method || ! $this->isUsable($method, $order->currency)) {
                throw CommerceException::make('payment_method_unavailable');
            }

            return $this->get($method->driver)->initiate($order, $method, $returnUrl, $cancelUrl);
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            throw CommerceException::make('gateway_error');
        }
    }

    /**
     * Ask the payment's gateway to refund an amount (minor units of the payment
     * currency). Returns the gateway refund id, or null when the gateway cannot
     * issue an automatic refund.
     */
    public function refund(Payment $payment, int $amountMinor, PaymentMethod $method): ?string
    {
        $gateway = $this->gateways[$payment->gateway] ?? null;

        if (! $gateway || ! method_exists($gateway, 'refund')) {
            return null;
        }

        try {
            return $gateway->refund($payment, $amountMinor, $method);
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            throw CommerceException::make('gateway_error');
        }
    }
}
