<?php

namespace App\Http\Controllers\Lms\Instructor;

use App\Support\Lms\PublicRoute;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Http\Requests\Growth\InstructorCouponRequest;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\Course;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\Growth\CouponService;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $coupons = Coupon::query()
            ->where('instructor_id', (string) $request->user()->getAuthIdentifier())
            ->with(['courses.translations'])
            ->withCount('usages')
            ->withSum('usages', 'discount_amount')
            ->latest()
            ->paginate(20);

        return view('frontend.instructor.coupons.index', [
            'title' => __('lms_growth.instructor_coupons.title'),
            'coupons' => $coupons,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Coupon([
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'min_subtotal' => 0,
            'is_active' => true,
            'applies_to' => Coupon::APPLIES_TO_INSTRUCTOR,
            'discount_bearer' => Coupon::BEARER_INSTRUCTOR,
            'first_order_only' => false,
        ]));
    }

    public function store(InstructorCouponRequest $request, AuditLogger $audit): RedirectResponse
    {
        $coupon = DB::transaction(function () use ($request): Coupon {
            $coupon = Coupon::query()->create($request->attributesForModel() + [
                'created_by' => $request->user()->getAuthIdentifier(),
            ]);
            $coupon->courses()->sync($this->ownedCourseIds($request, $request->courseIds()));

            return $coupon;
        });

        $audit->log('coupon.created', $coupon, null, [
            'code' => $coupon->code,
            'instructor_id' => $coupon->instructor_id,
        ]);

        return $this->backToList()->with('success', __('lms_growth.notices.created'));
    }

    public function edit(Request $request, Coupon $coupon): View
    {
        $this->ensureOwned($request, $coupon);

        return $this->form($request, $coupon);
    }

    public function update(InstructorCouponRequest $request, Coupon $coupon, AuditLogger $audit): RedirectResponse
    {
        $this->ensureOwned($request, $coupon);

        DB::transaction(function () use ($request, $coupon): void {
            $coupon->update($request->attributesForModel());
            $coupon->courses()->sync($this->ownedCourseIds($request, $request->courseIds()));
        });

        $audit->log('coupon.updated', $coupon, null, [
            'code' => $coupon->code,
            'instructor_id' => $coupon->instructor_id,
        ]);

        return $this->backToList()->with('success', __('lms_growth.notices.updated'));
    }

    public function destroy(
        Request $request,
        Coupon $coupon,
        CouponService $coupons,
        AuditLogger $audit
    ): RedirectResponse {
        $this->ensureOwned($request, $coupon);

        if ($coupons->inUse($coupon)) {
            return back()->with('error', __('lms_growth.coupons.in_use'));
        }

        $coupon->delete();
        $audit->log('coupon.deleted', $coupon, null, [
            'code' => $coupon->code,
            'instructor_id' => $coupon->instructor_id,
        ]);

        return $this->backToList()->with('success', __('lms_growth.notices.deleted'));
    }

    protected function form(Request $request, Coupon $coupon): View
    {
        $coupon->loadMissing(['courses', 'categories']);

        $courses = Course::query()
            ->where('instructor_id', (string) $request->user()->getAuthIdentifier())
            ->with('translations')
            ->orderBy('id')
            ->get();

        return view('frontend.instructor.coupons.form', [
            'title' => __('lms_growth.instructor_coupons.'.($coupon->exists ? 'edit' : 'create')),
            'coupon' => $coupon,
            'courses' => $courses,
        ]);
    }

    protected function ensureOwned(Request $request, Coupon $coupon): void
    {
        abort_unless(
            (string) $coupon->instructor_id === (string) $request->user()->getAuthIdentifier(),
            403
        );
    }

    /**
     * @param  list<string>  $requested
     * @return list<string>
     */
    protected function ownedCourseIds(Request $request, array $requested): array
    {
        $owned = Course::query()
            ->where('instructor_id', (string) $request->user()->getAuthIdentifier())
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        return array_values(array_intersect($requested, $owned));
    }

    protected function backToList(): RedirectResponse
    {
        return redirect()->to(PublicRoute::url('instructor.coupons.index', [], 'instructor/coupons'));
    }
}
