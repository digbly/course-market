<?php

namespace Modules\Lms\Services;

use Digbly\Core\Auth\Models\User;
use Modules\Lms\Actions\MarkOrderPaid;
use Modules\Lms\Actions\PlaceOrder;
use Modules\Lms\Models\Order;
use Modules\Lms\Payments\PaymentIntent;
use Modules\Lms\Payments\PaymentManager;

class CheckoutService
{
    public function __construct(
        protected CartService $cart,
        protected PlaceOrder $placeOrder,
        protected PaymentManager $payments,
        protected MarkOrderPaid $markPaid
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{order: Order, redirect_url: ?string, free: bool}
     */
    public function checkout(User $user, array $data, ?string $returnUrl = null, ?string $cancelUrl = null): array
    {
        $cart = $this->cart->cart();
        $summary = $this->cart->summary($cart);

        if ($summary['count'] === 0) {
            throw CommerceException::make('cart_empty');
        }

        $billing = [
            'name' => $data['name'] ?? $data['billing_name'] ?? $user->name ?? null,
            'email' => $data['email'] ?? $data['billing_email'] ?? $user->email ?? null,
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
        ];

        $affiliateCode = $data['affiliate_code'] ?? null;

        if (blank($affiliateCode)) {
            try {
                $affiliateCode = request()->cookie('lms_affiliate_ref') ?: session('lms_affiliate_ref');
            } catch (\Throwable) {
                $affiliateCode = null;
            }
        }

        $order = $this->placeOrder->handle($user, $cart, [
            'currency' => $summary['currency'],
            'payment_method_id' => $data['payment_method_id'] ?? null,
            'billing' => $billing,
            'affiliate_code' => $affiliateCode,
            'notes' => $data['notes'] ?? null,
        ]);

        if ((int) $order->total <= 0) {
            $this->markPaid->handle($order);

            return [
                'order' => $order->fresh(['items']),
                'redirect_url' => null,
                'free' => true,
            ];
        }

        $returnUrl ??= CommerceUrl::routeOr('checkout.result', ['order' => $order->number], url('/'));
        $cancelUrl ??= CommerceUrl::routeOr('checkout.cancel', ['order' => $order->number], url('/'));

        $intent = $this->payments->pay($order, $returnUrl, $cancelUrl);

        return [
            'order' => $order->fresh(),
            'redirect_url' => $intent->redirectUrl,
            'free' => false,
        ];
    }

    public function pay(Order $order, User $user, string $returnUrl, string $cancelUrl): PaymentIntent
    {
        if ((string) $order->user_id !== (string) $user->getAuthIdentifier()) {
            throw CommerceException::make('order_not_payable');
        }

        return $this->payments->pay($order, $returnUrl, $cancelUrl);
    }
}
