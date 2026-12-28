<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\Growth\CouponRequest;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\Growth\CouponService;

class CouponController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        $coupons = Coupon::query()
            ->with(['courses.translations', 'categories.translations'])
            ->latest()
            ->paginate(20);

        return view('lms::admin.coupons.index', [
            'title' => __('lms_growth.coupons.title'),
            'coupons' => $coupons,
            'abilities' => [
                'create' => $this->allows($request, Permission::CouponsCreate->value),
                'update' => $this->allows($request, Permission::CouponsUpdate->value),
                'delete' => $this->allows($request, Permission::CouponsDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new Coupon([
            'type' => Coupon::TYPE_PERCENT,
            'is_active' => true,
            'applies_to' => Coupon::APPLIES_TO_ALL,
            'discount_bearer' => Coupon::BEARER_PLATFORM,
            'first_order_only' => false,
            'value' => 10,
            'min_subtotal' => 0,
        ]));
    }

    public function edit(Coupon $coupon): View
    {
        return $this->form($coupon);
    }

    public function store(CouponRequest $request, AuditLogger $audit): RedirectResponse
    {
        $coupon = DB::transaction(function () use ($request): Coupon {
            $coupon = Coupon::query()->create($request->attributesForModel() + [
                'created_by' => $request->user()->getAuthIdentifier(),
            ]);
            $coupon->courses()->sync($request->courseIds());
            $coupon->categories()->sync($request->categoryIds());

            return $coupon;
        });

        $audit->log('coupon.created', $coupon, null, $coupon->only(['code', 'type', 'value', 'applies_to']));

        return redirect()
            ->route('admin.lms.coupons.index')
            ->with('success', __('lms_growth.notices.created'));
    }

    public function update(CouponRequest $request, Coupon $coupon, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $coupon): void {
            $coupon->update($request->attributesForModel());
            $coupon->courses()->sync($request->courseIds());
            $coupon->categories()->sync($request->categoryIds());
        });

        $audit->log('coupon.updated', $coupon, null, $coupon->only(['code', 'type', 'value', 'applies_to']));

        return redirect()
            ->route('admin.lms.coupons.index')
            ->with('success', __('lms_growth.notices.updated'));
    }

    public function destroy(Coupon $coupon, CouponService $coupons, AuditLogger $audit): RedirectResponse
    {
        if ($coupons->inUse($coupon)) {
            return back()->with('error', __('lms_growth.coupons.in_use'));
        }

        $coupon->delete();
        $audit->log('coupon.deleted', $coupon, null, ['code' => $coupon->code]);

        return redirect()
            ->route('admin.lms.coupons.index')
            ->with('success', __('lms_growth.notices.deleted'));
    }

    protected function form(Coupon $coupon): View
    {
        $coupon->loadMissing(['courses', 'categories']);

        return view('lms::admin.coupons.form', [
            'title' => __('lms_growth.coupons.'.($coupon->exists ? 'edit' : 'create')),
            'coupon' => $coupon,
            'courses' => Course::query()->with('translations')->orderBy('id')->get(),
            'categories' => Category::query()->with('translations')->orderBy('position')->get(),
            'instructors' => InstructorProfile::query()
                ->where('status', InstructorProfile::STATUS_APPROVED)
                ->with('user')
                ->get(),
        ]);
    }
}
