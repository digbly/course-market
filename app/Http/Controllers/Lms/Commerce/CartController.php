<?php

namespace App\Http\Controllers\Lms\Commerce;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\CartItem;
use Modules\Lms\Payments\PaymentManager;
use Modules\Lms\Services\CartService;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Support\Currency;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected PaymentManager $payments
    ) {}

    public function index(Request $request): View
    {
        $summary = $this->cart->summary();
        $currency = $summary['currency'];

        return view('frontend.pages.cart', [
            'title' => __('lms_commerce.cart.title'),
            'summary' => $summary,
            'currencies' => $this->currencies(),
            'methods' => $this->payments->available($currency),
        ]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_type' => ['required', 'string', 'in:'.implode(',', CartItem::TYPES)],
            'item_id' => ['required', 'string', 'max:64'],
        ]);

        try {
            $this->cart->add($data['item_type'], $data['item_id']);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('lms_commerce.notices.cart_added'));
    }

    public function destroyItem(Request $request, CartItem $item): RedirectResponse
    {
        $cart = $this->cart->cart();

        if (! $this->cart->itemBelongsToCart($item, $cart)) {
            abort(404);
        }

        $this->cart->remove($item);

        return back()->with('success', __('lms_commerce.notices.cart_removed'));
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60'],
        ]);

        try {
            $this->cart->applyCoupon($data['code']);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('lms_commerce.notices.coupon_applied'));
    }

    public function destroyCoupon(Request $request): RedirectResponse
    {
        $this->cart->removeCoupon();

        return back()->with('success', __('lms_commerce.notices.coupon_removed'));
    }

    public function currency(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'currency' => ['required', 'string', 'max:3'],
        ]);

        try {
            $this->cart->setCurrency($data['currency']);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('lms_commerce.notices.currency_updated'));
    }

    /**
     * @return list<array{code: string, name: string, symbol: string}>
     */
    protected function currencies(): array
    {
        return array_map(
            fn (string $code) => [
                'code' => $code,
                'name' => Currency::name($code),
                'symbol' => Currency::symbol($code),
            ],
            Currency::active()
        );
    }
}
