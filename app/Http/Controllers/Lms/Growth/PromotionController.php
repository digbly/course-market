<?php

namespace App\Http\Controllers\Lms\Growth;

use App\Http\Controllers\FrontendController;
use Illuminate\Contracts\View\View;
use Modules\Lms\Services\Growth\PromotionService;

class PromotionController extends FrontendController
{
    public function show(string $slug, PromotionService $promotions): View
    {
        $promotion = $promotions->findActiveBySlug($slug);

        abort_if($promotion === null, 404);

        $promotions->registerView($promotion);

        $courses = $promotions->coursesFor($promotion);

        return $this->render('frontend.pages.promotion', [
            'promotion' => $promotion,
            'courses' => $courses,
            'title' => $promotion->name,
            'metaTitle' => $promotion->name,
            'metaDescription' => $promotion->description,
        ]);
    }
}
