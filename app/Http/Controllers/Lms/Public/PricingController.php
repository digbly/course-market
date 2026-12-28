<?php

namespace App\Http\Controllers\Lms\Public;

use App\Http\Controllers\FrontendController;
use App\Support\Lms\PublicRoute;
use Illuminate\Contracts\View\View;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\SubscriptionPlan;

class PricingController extends FrontendController
{
    public function index(): View
    {
        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->with('translations')
            ->orderBy('position')
            ->orderBy('price')
            ->get();

        $publishedCoursesCount = Course::query()->published()->count();

        $planCourseCounts = [];

        foreach ($plans as $plan) {
            $planCourseCounts[(string) $plan->getKey()] = $plan->is_all_courses
                ? $publishedCoursesCount
                : $plan->courses()->published()->count();
        }

        return $this->render('frontend.pages.pricing', [
            'plans' => $plans,
            'planCourseCounts' => $planCourseCounts,
            'publishedCoursesCount' => $publishedCoursesCount,
            'heading' => __('frontend.pricing_title'),
            'subheading' => __('frontend.pricing_subtitle'),
            'metaTitle' => __('frontend.pricing_title'),
            'metaDescription' => __('frontend.pricing_subtitle'),
            'hasCartRoute' => PublicRoute::has('cart.items.store'),
        ]);
    }
}
