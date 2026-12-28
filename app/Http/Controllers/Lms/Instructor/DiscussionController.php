<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Discussion;
use Modules\Lms\Models\DiscussionReply;
use Modules\Lms\Services\Engagement\CommunityService;

class DiscussionController extends Controller
{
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
        $search = trim((string) $request->query('q', ''));

        $discussions = Discussion::query()
            ->whereIn('course_id', $courseIds)
            ->when($courseFilter !== '' && in_array($courseFilter, $courseIds, true), fn ($query) => $query->where('course_id', $courseFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->with([
                'course.translations',
                'user',
                'replies' => fn ($query) => $query
                    ->where('status', DiscussionReply::STATUS_PUBLISHED)
                    ->with('user')
                    ->latest(),
            ])
            ->withCount([
                'reactions',
                'replies as replies_count' => fn ($query) => $query->where('status', DiscussionReply::STATUS_PUBLISHED),
            ])
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('frontend.instructor.discussions.index', [
            'title' => __('lms_engagement.instructor_discussions.title'),
            'courses' => $courses,
            'discussions' => $discussions,
            'filters' => [
                'course' => $courseFilter,
                'q' => $search,
            ],
        ]);
    }

    public function reply(Request $request, Discussion $discussion, CommunityService $community): RedirectResponse
    {
        $userId = (string) $request->user()->getKey();

        if ($discussion->course_id !== null && ! $community->isInstructorForCourse($userId, (string) $discussion->course_id)) {
            abort(403, __('lms_engagement.community.no_access'));
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:10000'],
            'parent_id' => ['nullable', 'uuid'],
        ]);

        $community->replyToDiscussion(
            $userId,
            $discussion,
            (string) $data['body'],
            $data['parent_id'] ?? null
        );

        return back()->with('success', __('lms_engagement.instructor_discussions.replied'));
    }
}
