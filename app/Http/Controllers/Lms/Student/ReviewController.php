<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Review;
use Modules\Lms\Services\Engagement\ReviewService;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $userId = (string) $user->getKey();

        $reviews = Review::query()
            ->where('user_id', $userId)
            ->with(['course.translations'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $enrolledCourseIds = Enrollment::query()
            ->where('user_id', $userId)
            ->where(function ($query): void {
                $query->where('status', Enrollment::STATUS_COMPLETED)
                    ->orWhere(function ($query): void {
                        $query->where('status', Enrollment::STATUS_ACTIVE)
                            ->where(function ($query): void {
                                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                            });
                    });
            })
            ->pluck('course_id')
            ->unique()
            ->values();

        $reviewedCourseIds = Review::query()
            ->where('user_id', $userId)
            ->pluck('course_id')
            ->all();

        $reviewableCourses = Course::query()
            ->whereIn('id', $enrolledCourseIds)
            ->whereNotIn('id', $reviewedCourseIds)
            ->with('translations')
            ->orderByDesc('created_at')
            ->get();

        return view('frontend.student.reviews.index', [
            'title' => __('lms_engagement.reviews.title'),
            'reviews' => $reviews,
            'reviewableCourses' => $reviewableCourses,
        ]);
    }

    public function store(Request $request, ReviewService $reviews): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'uuid', Rule::exists('lms_courses', 'id')],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ]);

        $reviews->create((string) $request->user()->getKey(), (string) $data['course_id'], $data);

        return back()->with('success', __('lms_engagement.reviews.created'));
    }

    public function update(Request $request, Review $review, ReviewService $reviews): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['sometimes', 'required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ]);

        $reviews->update($review, (string) $request->user()->getKey(), $data);

        return back()->with('success', __('lms_engagement.reviews.updated'));
    }

    public function destroy(Request $request, Review $review, ReviewService $reviews): RedirectResponse
    {
        $reviews->delete($review, (string) $request->user()->getKey());

        return back()->with('success', __('lms_engagement.reviews.deleted'));
    }
}
