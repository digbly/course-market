<?php

namespace App\Http\Controllers\Lms\Student;

use App\Support\Lms\PublicRoute;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Cart;
use Modules\Lms\Models\CartItem;
use Modules\Lms\Models\SubscriptionPlan;
use Modules\Lms\Services\Growth\SubscriptionService;

class SubscriptionController extends Controller
{
    public function index(Request $request, SubscriptionService $subscriptions): View
    {
        $current = $subscriptions->activeFor($request->user());

        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->with(['translations', 'courses.translations'])
            ->orderBy('position')
            ->orderBy('price')
            ->get();

        return view('frontend.student.subscription.index', [
            'title' => __('lms_growth.student.subscription.title'),
            'current' => $current,
            'plans' => $plans,
            'hasCartRoute' => PublicRoute::has('cart.items.store'),
        ]);
    }

    public function cancel(Request $request, SubscriptionService $subscriptions): RedirectResponse
    {
        $subscription = $subscriptions->activeFor($request->user());

        if ($subscription === null) {
            return $this->backToIndex()->with('error', __('lms_growth.student.subscription.none'));
        }

        $subscriptions->cancel($subscription, $request->boolean('immediate'));

        return $this->backToIndex()->with('success', __('lms_growth.student.subscription.cancelled'));
    }

    public function renew(Request $request, SubscriptionService $subscriptions): RedirectResponse
    {
        $subscription = $subscriptions->activeFor($request->user());
        $plan = $subscription?->plan;

        if ($plan === null || ! $plan->is_active) {
            return $this->backToIndex()->with('error', __('lms_growth.student.subscription.no_plan'));
        }

        $cart = Cart::query()->firstOrCreate([
            'user_id' => (string) $request->user()->getAuthIdentifier(),
        ]);

        $cart->items()->firstOrCreate([
            'item_type' => CartItem::TYPE_SUBSCRIPTION_PLAN,
            'item_id' => (string) $plan->getKey(),
        ]);

        $target = PublicRoute::has('cart.index')
            ? PublicRoute::url('cart.index', [], 'cart')
            : PublicRoute::url('pricing', [], 'pricing');

        return redirect()->to($target)->with('success', __('lms_growth.student.subscription.renew_added'));
    }

    protected function backToIndex(): RedirectResponse
    {
        return redirect()->to(PublicRoute::url('student.subscription.index', [], 'student/subscription'));
    }
}
