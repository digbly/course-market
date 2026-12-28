<?php

namespace App\Http\Controllers\Lms\Student;

use App\Support\Lms\PublicRoute;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Services\Growth\AffiliateService;

class AffiliateController extends Controller
{
    public function index(Request $request, AffiliateService $affiliates): View
    {
        $user = $request->user();
        $affiliate = Affiliate::query()->where('user_id', $user->getKey())->first();

        return view('frontend.student.affiliate.index', [
            'title' => __('lms_growth.student.affiliate.title'),
            'affiliate' => $affiliate,
            'stats' => $affiliate !== null ? $affiliates->stats($affiliate) : null,
            'conversions' => $affiliate !== null
                ? $affiliate->conversions()->with('order')->latest()->limit(10)->get()
                : collect(),
            'commissionRate' => $affiliate !== null
                ? $affiliate->effectiveRate()
                : (float) setting('lms_affiliate_commission_rate', 10),
            'cookieDays' => (int) setting('lms_affiliate_cookie_days', 30),
        ]);
    }

    public function store(Request $request, AffiliateService $affiliates): RedirectResponse
    {
        $affiliate = $affiliates->apply($request->user());

        $message = match ($affiliate->status) {
            Affiliate::STATUS_APPROVED => __('lms_growth.student.affiliate.approved'),
            Affiliate::STATUS_REJECTED => __('lms_growth.student.affiliate.rejected'),
            Affiliate::STATUS_SUSPENDED => __('lms_growth.student.affiliate.suspended'),
            default => __('lms_growth.student.affiliate.pending'),
        };

        return redirect()
            ->to(PublicRoute::url('student.affiliate.index', [], 'student/affiliate'))
            ->with('success', $message);
    }
}
