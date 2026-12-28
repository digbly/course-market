<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Services\CommissionService;

class CommissionController extends Controller
{
    public function index(Request $request, CommissionService $commissions): View
    {
        $userId = (string) $request->user()->getAuthIdentifier();

        $items = OrderItem::query()
            ->with('order')
            ->where('instructor_id', $userId)
            ->whereHas('order', fn ($query) => $query->whereIn('status', [Order::STATUS_PAID, Order::STATUS_PARTIALLY_REFUNDED, Order::STATUS_REFUNDED]))
            ->latest()
            ->paginate(20);

        $profile = InstructorProfile::query()->where('user_id', $userId)->first();

        return view('frontend.instructor.commissions.index', [
            'title' => __('lms_commerce.instructor.commissions.title'),
            'items' => $items,
            'globalRate' => $commissions->globalRate(),
            'globalFixed' => $commissions->globalFixed(),
            'instructorRate' => $profile?->commission_rate,
            'courseOverrides' => Course::query()
                ->with('translations')
                ->where('instructor_id', $userId)
                ->whereNotNull('commission_rate')
                ->orderBy('created_at')
                ->get(),
        ]);
    }
}
