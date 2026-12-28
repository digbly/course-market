<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\Growth\SubscriptionUpdateRequest;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\Subscription;
use Modules\Lms\Models\SubscriptionPlan;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\Growth\SubscriptionService;
use Modules\Lms\Services\NotificationService;
use Throwable;

class SubscriptionController extends Controller
{
    use AuthorizesAdmin;

    public const STATUSES = [
        Subscription::STATUS_PENDING,
        Subscription::STATUS_ACTIVE,
        Subscription::STATUS_PAST_DUE,
        Subscription::STATUS_CANCELLED,
        Subscription::STATUS_EXPIRED,
    ];

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'plan_id' => (string) $request->query('plan_id', ''),
        ];

        $query = Subscription::query()->with(['plan.translations', 'user']);

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->whereHas('user', function (Builder $user) use ($search): void {
                $user->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (in_array($filters['status'], self::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        if ($filters['plan_id'] !== '') {
            $query->where('plan_id', $filters['plan_id']);
        }

        $subscriptions = $query
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $plans = SubscriptionPlan::query()->with('translations')->orderBy('position')->get();

        return view('lms::admin.subscriptions.index', [
            'title' => __('lms_growth.subscriptions.title'),
            'subscriptions' => $subscriptions,
            'plans' => $plans,
            'filters' => $filters,
            'statuses' => self::STATUSES,
            'abilities' => [
                'view' => $this->allows($request, Permission::SubscriptionsView->value),
                'update' => $this->allows($request, Permission::SubscriptionsUpdate->value),
            ],
        ]);
    }

    public function show(Request $request, Subscription $subscription): View
    {
        $subscription->loadMissing(['plan.translations', 'user']);

        $payments = Payment::query()
            ->where('subscription_id', $subscription->getKey())
            ->latest()
            ->get();

        return view('lms::admin.subscriptions.show', [
            'title' => __('lms_growth.subscriptions.show_title'),
            'subscription' => $subscription,
            'payments' => $payments,
            'abilities' => [
                'update' => $this->allows($request, Permission::SubscriptionsUpdate->value),
            ],
        ]);
    }

    public function update(
        SubscriptionUpdateRequest $request,
        Subscription $subscription,
        SubscriptionService $subscriptions,
        NotificationService $notifications,
        AuditLogger $audit
    ): RedirectResponse {
        $rawAction = (string) ($request->validated('action') ?: $request->validated('status'));
        $action = match ($rawAction) {
            'cancelled' => 'cancel',
            'expired' => 'expire',
            'active' => 'activate',
            default => $rawAction,
        };
        $from = $subscription->status;
        $immediate = false;

        switch ($action) {
            case 'cancel':
            case 'cancel_immediate':
                $immediate = $action === 'cancel_immediate' || $request->boolean('immediate');
                $subscription = $subscriptions->cancel($subscription, $immediate);
                $auditAction = 'subscription.cancelled';

                if ($immediate && $from !== Subscription::STATUS_CANCELLED && $from !== Subscription::STATUS_EXPIRED) {
                    $this->notifyExpired($subscription, $notifications);
                }
                break;
            case 'expire':
                $subscription = $subscriptions->expire($subscription);
                $auditAction = 'subscription.expired';

                if ($from !== Subscription::STATUS_EXPIRED) {
                    $this->notifyExpired($subscription, $notifications);
                }
                break;
            default:
                $subscription = $subscriptions->activate($subscription);
                $auditAction = 'subscription.activated';
                break;
        }

        $audit->log($auditAction, $subscription, null, [
            'action' => $action,
            'from' => $from,
            'to' => $subscription->status,
            'immediate' => $immediate,
        ]);

        return redirect()
            ->route('admin.lms.subscriptions.show', $subscription)
            ->with('success', __('lms_growth.notices.updated'));
    }

    protected function notifyExpired(Subscription $subscription, NotificationService $notifications): void
    {
        $plan = $subscription->plan;

        $url = null;

        try {
            if (Route::has('frontend.student.subscription.index')) {
                $url = lms_route('student.subscription.index');
            }
        } catch (Throwable) {
            $url = null;
        }

        $notifications->send(
            (string) $subscription->user_id,
            'subscription.expired',
            ['plan' => $plan !== null ? ($plan->displayName() ?: (string) $plan->getKey()) : ''],
            $url
        );
    }
}
