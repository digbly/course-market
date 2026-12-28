<?php

namespace App\Http\Controllers\Lms\Commerce;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Order;
use Modules\Lms\Payments\PaymentManager;
use Modules\Lms\Services\CartService;
use Modules\Lms\Services\CheckoutService;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\CommerceUrl;
use Modules\Lms\Support\Currency;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected PaymentManager $payments
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $summary = $this->cart->summary();

        if ($summary['count'] === 0) {
            return redirect()->to(lms_route('cart.index'))->with('error', __('lms_commerce.errors.cart_empty'));
        }

        return view('frontend.pages.checkout', [
            'title' => __('lms_commerce.checkout.title'),
            'summary' => $summary,
            'methods' => $this->payments->available($summary['currency']),
            'currencies' => array_map(
                fn (string $code) => ['code' => $code, 'name' => Currency::name($code)],
                Currency::active()
            ),
            'refundPolicy' => setting('lms_refund_policy_text', ''),
        ]);
    }

    public function store(Request $request, CheckoutService $checkout): RedirectResponse
    {
        $data = $request->validate([
            'payment_method_id' => ['nullable', 'string', 'max:64'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        try {
            $result = $checkout->checkout($user, $data);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        if ($result['redirect_url']) {
            return redirect()->away($result['redirect_url']);
        }

        return redirect()
            ->to(lms_route('checkout.result', ['order' => $result['order']->number]))
            ->with('success', __('lms_commerce.notices.order_placed'));
    }

    public function result(Request $request, string $order): View
    {
        $orderModel = $this->ownedOrder($request, $order);

        $orderModel->load(['items', 'payments' => fn ($query) => $query->latest(), 'paymentMethod.translations']);

        return view('frontend.pages.checkout-result', [
            'title' => __('lms_commerce.result.title'),
            'order' => $orderModel,
            'cancelled' => false,
            'methods' => $this->payments->available($orderModel->currency),
        ]);
    }

    public function cancel(Request $request, string $order): View
    {
        $orderModel = $this->ownedOrder($request, $order);
        $orderModel->load(['items', 'payments' => fn ($query) => $query->latest(), 'paymentMethod.translations']);

        return view('frontend.pages.checkout-result', [
            'title' => __('lms_commerce.result.cancelled_title'),
            'order' => $orderModel,
            'cancelled' => true,
            'methods' => $this->payments->available($orderModel->currency),
        ]);
    }

    public function pay(Request $request, string $order, CheckoutService $checkout): RedirectResponse
    {
        $orderModel = $this->ownedOrder($request, $order);

        /** @var User $user */
        $user = $request->user();

        $returnUrl = CommerceUrl::route('checkout.result', ['order' => $orderModel->number]);
        $cancelUrl = CommerceUrl::route('checkout.cancel', ['order' => $orderModel->number]);

        try {
            $intent = $checkout->pay($orderModel, $user, (string) $returnUrl, (string) $cancelUrl);
        } catch (CommerceException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($intent->redirectUrl) {
            return redirect()->away($intent->redirectUrl);
        }

        return redirect()
            ->to(lms_route('checkout.result', ['order' => $orderModel->number]))
            ->with('success', __('lms_commerce.notices.updated'));
    }

    protected function ownedOrder(Request $request, string $number): Order
    {
        $order = Order::query()->where('number', $number)->firstOrFail();

        abort_unless((string) $order->user_id === (string) $request->user()?->getAuthIdentifier(), 403);

        return $order;
    }
}
