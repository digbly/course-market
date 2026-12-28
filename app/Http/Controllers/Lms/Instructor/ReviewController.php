<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Review;
use Modules\Lms\Services\Engagement\CommunityService;
use Modules\Lms\Services\Engagement\Concerns\ResolvesFrontendUrls;
use Modules\Lms\Services\NotificationService;

class ReviewController extends Controller
{
    use ResolvesFrontendUrls;

    public function index(Request $request, CommunityService $community): View
    {
        $userId = (string) $request->user()->getKey();
        $courseIds = $community->courseIdsForInstructor($userId);

        $courses = Course::query()
            ->whereIn('id', $courseIds)
            ->with('translations')
            ->orderByDesc('created_at')
            ->get();

        $courseFilter = (string) $request->query('course', '');
        $ratingFilter = (int) $request->query('rating', 0);
        $statusFilter = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $reviews = Review::query()
            ->whereIn('course_id', $courseIds)
            ->when($courseFilter !== '' && in_array($courseFilter, $courseIds, true), fn ($query) => $query->where('course_id', $courseFilter))
            ->when($ratingFilter >= 1 && $ratingFilter <= 5, fn ($query) => $query->where('rating', $ratingFilter))
            ->when(in_array($statusFilter, [
                Review::STATUS_PENDING,
                Review::STATUS_APPROVED,
                Review::STATUS_REJECTED,
                Review::STATUS_HIDDEN,
            ], true), fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('comment', 'like', "%{$search}%")
                        ->orWhere('instructor_reply', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->with(['course.translations', 'user'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('frontend.instructor.reviews.index', [
            'title' => __('lms_engagement.instructor_reviews.title'),
            'courses' => $courses,
            'reviews' => $reviews,
            'filters' => [
                'course' => $courseFilter,
                'rating' => $ratingFilter,
                'status' => $statusFilter,
                'q' => $search,
            ],
        ]);
    }

    public function reply(
        Request $request,
        Review $review,
        CommunityService $community,
        NotificationService $notifications
    ): RedirectResponse {
        $userId = (string) $request->user()->getKey();

        if (! $community->isInstructorForCourse($userId, (string) $review->course_id)) {
            abort(403, __('lms_engagement.community.no_access'));
        }

        if (! $request->filled('instructor_reply') && $request->filled('reply')) {
            $request->merge(['instructor_reply' => $request->input('reply')]);
        }

        $data = $request->validate([
            'instructor_reply' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        $review->forceFill([
            'instructor_reply' => trim((string) $data['instructor_reply']),
            'replied_at' => now(),
        ])->save();

        $reviewerId = (string) $review->user_id;

        if ($reviewerId !== '' && $reviewerId !== $userId) {
            $courseName = (string) ($review->course?->displayName() ?? '');
            $locale = $notifications->recipientLocale($reviewerId);
            $url = $this->frontendUrl('student.reviews.index');

            $notifications->send(
                $reviewerId,
                'review.reply',
                [],
                $url,
                __('lms_engagement.notifications.review_reply.title', ['course' => $courseName], $locale),
                __('lms_engagement.notifications.review_reply.body', ['course' => $courseName], $locale)
            );
        }

        return back()->with('success', __('lms_engagement.instructor_reviews.replied'));
    }

    public function report(Request $request, Review $review, CommunityService $community): RedirectResponse|JsonResponse
    {
        $userId = (string) $request->user()->getKey();

        if (! $community->isInstructorForCourse($userId, (string) $review->course_id)) {
            abort(403, __('lms_engagement.community.no_access'));
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $report = $community->report($userId, Review::class, (string) $review->getKey(), (string) $data['reason']);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $report->getKey(),
                'status' => $report->status,
                'message' => __('lms_engagement.instructor_reviews.reported'),
            ]);
        }

        return back()->with('success', __('lms_engagement.instructor_reviews.reported'));
    }
}
