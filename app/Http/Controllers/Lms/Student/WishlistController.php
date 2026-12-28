<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Course;
use Modules\Lms\Services\Engagement\WishlistService;

class WishlistController extends Controller
{
    public function index(Request $request, WishlistService $wishlist): View
    {
        return view('frontend.student.wishlist.index', [
            'title' => __('lms_engagement.wishlist.title'),
            'wishlists' => $wishlist->paginateForUser((string) $request->user()->getKey()),
        ]);
    }

    public function toggle(Request $request, Course $course, WishlistService $wishlist): RedirectResponse|JsonResponse
    {
        $inWishlist = $wishlist->toggle((string) $request->user()->getKey(), (string) $course->getKey());
        $message = $inWishlist ? __('lms_engagement.wishlist.added') : __('lms_engagement.wishlist.removed');

        if ($request->expectsJson()) {
            return response()->json([
                'in_wishlist' => $inWishlist,
                'wishlisted' => $inWishlist,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
