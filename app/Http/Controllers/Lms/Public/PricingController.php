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
        $planFeatures = [];

        foreach ($plans as $plan) {
            $planCourseCounts[(string) $plan->getKey()] = $plan->is_all_courses
                ? $publishedCoursesCount
                : $plan->courses()->published()->count();

            $planFeatures[(string) $plan->getKey()] = $this->extraFeatures($plan);
        }

        return $this->render('frontend.pages.pricing', [
            'plans' => $plans,
            'planCourseCounts' => $planCourseCounts,
            'planFeatures' => $planFeatures,
            'publishedCoursesCount' => $publishedCoursesCount,
            'heading' => __('frontend.pricing_title'),
            'subheading' => __('frontend.pricing_subtitle'),
            'metaTitle' => __('frontend.pricing_title'),
            'metaDescription' => __('frontend.pricing_subtitle'),
            'hasCartRoute' => PublicRoute::has('cart.items.store'),
        ]);
    }

    /**
     * Admin-managed features that are not already covered by the plan's
     * generated course-access and community bullets.
     *
     * @return array<int, string>
     */
    private function extraFeatures(SubscriptionPlan $plan): array
    {
        $features = is_array($plan->features) ? $plan->features : [];
        $extra = [];

        foreach ($features as $feature) {
            $text = is_array($feature)
                ? ($feature['text'] ?? $feature['title'] ?? $feature['name'] ?? '')
                : (string) $feature;
            $text = trim((string) $text);

            if ($text === '') {
                continue;
            }

            if (preg_match('/\b(?:unlimited\s+)?access\s+to\b.*\bcourses?\b/i', $text)) {
                continue;
            }

            if ($plan->community_access && preg_match('/\bcommunity\b/i', $text)) {
                continue;
            }

            $extra[] = $text;
        }

        return array_values(array_unique($extra));
    }
}
