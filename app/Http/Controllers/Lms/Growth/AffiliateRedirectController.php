<?php

namespace App\Http\Controllers\Lms\Growth;

use App\Support\Lms\PublicRoute;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\Course;
use Modules\Lms\Services\Growth\AffiliateService;

class AffiliateRedirectController extends Controller
{
    public function __invoke(Request $request, string $code, AffiliateService $affiliates): RedirectResponse
    {
        $affiliate = Affiliate::query()
            ->where('referral_code', strtoupper(trim($code)))
            ->where('status', Affiliate::STATUS_APPROVED)
            ->first();

        if ($affiliate === null) {
            return redirect()->to(home_url());
        }

        $course = null;
        $courseParam = trim((string) $request->query('course', ''));

        if ($courseParam !== '') {
            $course = Course::query()
                ->published()
                ->with(['translations'])
                ->where(function ($query) use ($courseParam): void {
                    $query->where('id', $courseParam)
                        ->orWhereHas('translations', fn ($translations) => $translations->where('slug', $courseParam));
                })
                ->first();
        }

        $affiliates->recordClick($affiliate, $request, $course);

        $request->session()->put('lms_affiliate_ref', $affiliate->referral_code);
        $request->session()->put('lms_affiliate_id', (string) $affiliate->getKey());

        $target = home_url();

        if ($course !== null) {
            $slug = $course->displaySlug() ?: (string) $course->getKey();
            $target = PublicRoute::url('courses.show', [$slug], 'courses/'.$slug);
        }

        $cookie = cookie(
            'lms_affiliate_ref',
            $affiliate->referral_code,
            max(1, $affiliate->effectiveCookieDays()) * 1440,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax'
        );

        return redirect()->to($target)->withCookie($cookie);
    }
}
