<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\CommissionService;

class CommissionController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request, CommissionService $commissions): View
    {
        $items = OrderItem::query()
            ->with(['order', 'instructor'])
            ->whereHas('order', fn ($query) => $query->whereIn('status', [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED, Order::STATUS_REFUNDED]))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $totals = OrderItem::query()
            ->whereHas('order', fn ($query) => $query->whereIn('status', [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED]))
            ->selectRaw('COALESCE(SUM(instructor_earnings), 0) as instructor_earnings, COALESCE(SUM(platform_earnings), 0) as platform_earnings, COALESCE(SUM(commission_amount), 0) as commission_amount')
            ->first();

        return view('lms::admin.commissions.index', [
            'title' => __('lms_commerce.admin.commissions.title'),
            'items' => $items,
            'totals' => [
                'instructor_earnings' => (int) ($totals->instructor_earnings ?? 0),
                'platform_earnings' => (int) ($totals->platform_earnings ?? 0),
                'commission_amount' => (int) ($totals->commission_amount ?? 0),
            ],
            'globalRate' => $commissions->globalRate(),
            'globalFixed' => $commissions->globalFixed(),
            'instructors' => InstructorProfile::query()->with('user')->whereNotNull('commission_rate')->orderBy('display_name')->get(),
            'courses' => Course::query()->with(['translations', 'instructor'])->whereNotNull('commission_rate')->limit(50)->get(),
            'canUpdate' => $this->allows($request, Permission::CommissionsUpdate->value),
        ]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge([
            'commission_rate' => $request->input('commission_rate', $request->input('lms_commission_rate')),
            'commission_fixed' => $request->input('commission_fixed', $request->input('lms_commission_fixed')),
        ]);

        $data = $request->validate([
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'commission_fixed' => ['required', 'integer', 'min:0'],
        ]);

        $oldRate = setting('lms_commission_rate');
        $oldFixed = setting('lms_commission_fixed');

        Setting::set('lms_commission_rate', (string) $data['commission_rate']);
        Setting::set('lms_commission_fixed', (string) (int) $data['commission_fixed']);

        $audit->log('commission.settings', null, 'Commission settings updated', [
            'rate' => ['from' => (string) $oldRate, 'to' => (string) $data['commission_rate']],
            'fixed' => ['from' => (string) $oldFixed, 'to' => (string) (int) $data['commission_fixed']],
        ]);

        return back()->with('success', __('lms_commerce.notices.updated'));
    }
}
