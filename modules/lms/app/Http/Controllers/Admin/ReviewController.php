<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Review;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\Engagement\ReviewService;

class ReviewController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(
        protected ReviewService $reviews,
        protected AuditLogger $audit
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->allows($request, Permission::ReviewsView->value), 403);

        $status = (string) $request->query('status', '');
        $status = in_array($status, [
            Review::STATUS_PENDING,
            Review::STATUS_APPROVED,
            Review::STATUS_REJECTED,
            Review::STATUS_HIDDEN,
        ], true) ? $status : '';

        $courseId = (string) $request->query('course', '');
        $rating = (int) $request->query('rating', 0);
        $search = trim((string) $request->query('q', ''));

        $reviews = Review::query()
            ->with(['course.translations', 'user'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($courseId !== '', fn ($query) => $query->where('course_id', $courseId))
            ->when($rating >= 1 && $rating <= 5, fn ($query) => $query->where('rating', $rating))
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
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('lms::admin.reviews.index', [
            'title' => __('lms_engagement.admin.reviews_title'),
            'reviews' => $reviews,
            'courses' => Course::query()->with('translations')->orderByDesc('created_at')->get(),
            'filters' => [
                'status' => $status,
                'course' => $courseId,
                'rating' => $rating,
                'q' => $search,
            ],
            'abilities' => [
                'view' => true,
                'update' => $this->allows($request, Permission::ReviewsUpdate->value),
            ],
        ]);
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::ReviewsUpdate->value), 403);

        if (! $request->filled('status') && $request->filled('action')) {
            $action = strtolower((string) $request->input('action'));
            $map = [
                'approve' => Review::STATUS_APPROVED,
                'approved' => Review::STATUS_APPROVED,
                'reject' => Review::STATUS_REJECTED,
                'rejected' => Review::STATUS_REJECTED,
                'hide' => Review::STATUS_HIDDEN,
                'hidden' => Review::STATUS_HIDDEN,
                'pending' => Review::STATUS_PENDING,
            ];

            if (isset($map[$action])) {
                $request->merge(['status' => $map[$action]]);
            }
        }

        $data = $request->validate([
            'status' => ['required', Rule::in([
                Review::STATUS_PENDING,
                Review::STATUS_APPROVED,
                Review::STATUS_REJECTED,
                Review::STATUS_HIDDEN,
            ])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $oldStatus = $review->status;
        $review = $this->reviews->updateStatus($review, (string) $data['status'], $data['note'] ?? null);

        $this->audit->log('review.update', $review, __('lms_engagement.admin.review_status_changed'), [
            'from' => $oldStatus,
            'to' => $review->status,
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('success', __('lms_engagement.admin.review_updated'));
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::ReviewsUpdate->value), 403);

        $this->audit->log('review.delete', $review, __('lms_engagement.admin.review_deleted'), [
            'course_id' => (string) $review->course_id,
            'rating' => $review->rating,
        ]);

        $this->reviews->deleteAsAdmin($review);

        return back()->with('success', __('lms_engagement.admin.review_deleted'));
    }
}
