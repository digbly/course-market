<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Blog\Http\Controllers\Concerns\SyncsTranslations;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\Growth\SubscriptionPlanRequest;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Subscription;
use Modules\Lms\Models\SubscriptionPlan;
use Modules\Lms\Services\AuditLogger;

class SubscriptionPlanController extends Controller
{
    use AuthorizesAdmin, SyncsTranslations;

    public function index(Request $request): View
    {
        $plans = SubscriptionPlan::query()
            ->with(['translations'])
            ->withCount('courses')
            ->orderBy('position')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('lms::admin.subscription-plans.index', [
            'title' => __('lms_growth.subscription_plans.title'),
            'plans' => $plans,
            'abilities' => [
                'create' => $this->allows($request, Permission::SubscriptionPlansCreate->value),
                'update' => $this->allows($request, Permission::SubscriptionPlansUpdate->value),
                'delete' => $this->allows($request, Permission::SubscriptionPlansDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new SubscriptionPlan([
            'is_active' => true,
            'price' => 0,
            'billing_interval' => SubscriptionPlan::INTERVAL_MONTH,
            'interval_count' => 1,
            'is_all_courses' => false,
            'community_access' => true,
            'features' => [],
            'position' => 0,
        ]));
    }

    public function edit(SubscriptionPlan $plan): View
    {
        return $this->form($plan);
    }

    public function store(SubscriptionPlanRequest $request, AuditLogger $audit): RedirectResponse
    {
        $plan = DB::transaction(function () use ($request): SubscriptionPlan {
            $plan = SubscriptionPlan::query()->create($request->attributesForModel());
            $this->syncTranslations($plan, $request->translationRows());
            $plan->courses()->sync($request->courseIds());

            return $plan;
        });

        $audit->log('subscription_plan.created', $plan, null, [
            'price' => $plan->price,
            'billing_interval' => $plan->billing_interval,
        ]);

        return redirect()
            ->route('admin.lms.subscription-plans.index')
            ->with('success', __('lms_growth.notices.created'));
    }

    public function update(SubscriptionPlanRequest $request, SubscriptionPlan $plan, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $plan): void {
            $plan->update($request->attributesForModel());
            $this->syncTranslations($plan, $request->translationRows());
            $plan->courses()->sync($request->courseIds());
        });

        $audit->log('subscription_plan.updated', $plan, null, [
            'price' => $plan->price,
            'billing_interval' => $plan->billing_interval,
        ]);

        return redirect()
            ->route('admin.lms.subscription-plans.index')
            ->with('success', __('lms_growth.notices.updated'));
    }

    public function destroy(SubscriptionPlan $plan, AuditLogger $audit): RedirectResponse
    {
        $inUse = Subscription::query()->where('plan_id', $plan->getKey())->exists()
            || OrderItem::query()
                ->where('item_type', OrderItem::TYPE_SUBSCRIPTION_PLAN)
                ->where('item_id', $plan->getKey())
                ->exists();

        if ($inUse) {
            return back()->with('error', __('lms_growth.subscription_plans.in_use'));
        }

        $plan->delete();
        $audit->log('subscription_plan.deleted', $plan, null, ['price' => $plan->price]);

        return redirect()
            ->route('admin.lms.subscription-plans.index')
            ->with('success', __('lms_growth.notices.deleted'));
    }

    protected function form(SubscriptionPlan $plan): View
    {
        $plan->loadMissing(['translations', 'courses']);

        return view('lms::admin.subscription-plans.form', [
            'title' => __('lms_growth.subscription_plans.'.($plan->exists ? 'edit' : 'create')),
            'plan' => $plan,
            'locales' => Language::formLocales(),
            'courses' => Course::query()->with('translations')->orderBy('id')->get(),
        ]);
    }
}
