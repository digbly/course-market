<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Discussion;
use Modules\Lms\Models\DiscussionReply;
use Modules\Lms\Models\Follow;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Services\Engagement\CommunityService;
use Modules\Lms\Services\Engagement\Concerns\ResolvesFrontendUrls;

class CommunityController extends Controller
{
    use ResolvesFrontendUrls;

    public function qaIndex(Request $request, Course $course, CommunityService $community): View
    {
        $userId = (string) $request->user()->getKey();
        $community->ensureCourseAccess($userId, (string) $course->getKey());

        $lessons = $course->lessons()->with('translations')->orderBy('position')->get();
        $lessonFilter = $request->query('lesson');
        $lessonFilter = is_string($lessonFilter) && $lessonFilter !== '' ? $lessonFilter : null;

        if ($lessonFilter !== null && ! $lessons->contains('id', $lessonFilter)) {
            abort(404);
        }

        $search = trim((string) $request->query('q', ''));

        $questions = LessonQuestion::query()
            ->where('course_id', $course->getKey())
            ->where('status', LessonQuestion::STATUS_PUBLISHED)
            ->when($lessonFilter, fn ($query) => $query->where('lesson_id', $lessonFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->with([
                'user',
                'lesson.translations',
                'acceptedAnswer.user',
                'answers' => fn ($query) => $query
                    ->where('status', LessonAnswer::STATUS_PUBLISHED)
                    ->with('user')
                    ->withCount('reactions'),
            ])
            ->withCount([
                'reactions',
                'answers as answers_count' => fn ($query) => $query->where('status', LessonAnswer::STATUS_PUBLISHED),
            ])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $followedQuestionIds = Follow::query()
            ->where('user_id', $userId)
            ->where('followable_type', LessonQuestion::class)
            ->whereIn('followable_id', collect($questions->items())->pluck('id')->all())
            ->pluck('followable_id')
            ->map(fn ($id) => (string) $id)
            ->all();

        return view('frontend.student.community.qa', [
            'title' => __('lms_engagement.qa.title'),
            'course' => $course,
            'lessons' => $lessons,
            'questions' => $questions,
            'lessonFilter' => $lessonFilter,
            'search' => $search,
            'followedQuestionIds' => $followedQuestionIds,
        ]);
    }

    public function qaStore(Request $request, Course $course, CommunityService $community): RedirectResponse
    {
        $data = $request->validate([
            'lesson_id' => ['required', 'uuid', Rule::exists('lms_lessons', 'id')],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        $lesson = Lesson::query()->findOrFail($data['lesson_id']);

        $community->askQuestion(
            (string) $request->user()->getKey(),
            $course,
            $lesson,
            $data['title'] ?? null,
            (string) $data['body']
        );

        return back()->with('success', __('lms_engagement.qa.created'));
    }

    public function qaAnswer(Request $request, LessonQuestion $question, CommunityService $community): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        $community->answerQuestion(
            (string) $request->user()->getKey(),
            $question,
            (string) $data['body']
        );

        return back()->with('success', __('lms_engagement.qa.answered'));
    }

    public function qaAccept(
        Request $request,
        LessonQuestion $question,
        LessonAnswer $answer,
        CommunityService $community
    ): RedirectResponse {
        if ((string) $answer->question_id !== (string) $question->getKey()) {
            abort(404);
        }

        $community->acceptAnswer((string) $request->user()->getKey(), $question, $answer);

        return back()->with('success', __('lms_engagement.qa.accepted_message'));
    }

    public function discussionsIndex(Request $request, Course $course, CommunityService $community): View
    {
        $userId = (string) $request->user()->getKey();
        $community->ensureCourseAccess($userId, (string) $course->getKey());

        $search = trim((string) $request->query('q', ''));

        $discussions = Discussion::query()
            ->where('course_id', $course->getKey())
            ->where('status', Discussion::STATUS_PUBLISHED)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->with(['user'])
            ->withCount([
                'reactions',
                'replies as replies_count' => fn ($query) => $query->where('status', DiscussionReply::STATUS_PUBLISHED),
            ])
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('frontend.student.community.discussions', [
            'title' => __('lms_engagement.discussions.title'),
            'course' => $course,
            'discussions' => $discussions,
            'search' => $search,
        ]);
    }

    public function discussionsStore(Request $request, Course $course, CommunityService $community): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'min:2', 'max:10000'],
        ]);

        $discussion = $community->createDiscussion(
            (string) $request->user()->getKey(),
            (string) $course->getKey(),
            $data
        );

        return $this->redirectToFrontend(
            'student.discussions.show',
            ['discussion' => $discussion->getKey()],
            __('lms_engagement.discussions.created')
        );
    }

    public function discussionsShow(Request $request, Discussion $discussion, CommunityService $community): View
    {
        if (! $discussion->isVisible()) {
            abort(404);
        }

        $userId = (string) $request->user()->getKey();

        if ($discussion->course_id !== null) {
            $community->ensureCourseAccess($userId, (string) $discussion->course_id);
        }

        $discussion->load(['user', 'course.translations']);
        $discussion->loadCount('reactions');

        $replies = $discussion->replies()
            ->where('status', DiscussionReply::STATUS_PUBLISHED)
            ->with(['user', 'parent.user'])
            ->withCount('reactions')
            ->get();

        $isFollowing = Follow::query()
            ->where('user_id', $userId)
            ->where('followable_type', Discussion::class)
            ->where('followable_id', $discussion->getKey())
            ->exists();

        return view('frontend.student.community.discussion', [
            'title' => $discussion->title,
            'discussion' => $discussion,
            'replies' => $replies,
            'isFollowing' => $isFollowing,
            'canReply' => ! $discussion->is_locked,
            'isInstructor' => $community->isInstructorForCourse($userId, $discussion->course_id),
            'parentId' => $request->query('parent'),
        ]);
    }

    public function discussionsReply(Request $request, Discussion $discussion, CommunityService $community): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:10000'],
            'parent_id' => ['nullable', 'uuid'],
        ]);

        $community->replyToDiscussion(
            (string) $request->user()->getKey(),
            $discussion,
            (string) $data['body'],
            $data['parent_id'] ?? null
        );

        return back()->with('success', __('lms_engagement.discussions.replied'));
    }

    public function reactionToggle(Request $request, CommunityService $community): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'reactable_type' => ['required', 'string', 'max:190'],
            'reactable_id' => ['required', 'uuid'],
            'type' => ['nullable', 'string', Rule::in(['like'])],
        ]);

        $result = $community->toggleReaction(
            (string) $request->user()->getKey(),
            (string) $data['reactable_type'],
            (string) $data['reactable_id'],
            $data['type'] ?? 'like'
        );

        $message = $result['active']
            ? __('lms_engagement.community.reaction_added')
            : __('lms_engagement.community.reaction_removed');

        if ($request->expectsJson()) {
            return response()->json($result + ['message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function followToggle(Request $request, CommunityService $community): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'followable_type' => ['required', 'string', 'max:190'],
            'followable_id' => ['required', 'uuid'],
        ]);

        $result = $community->toggleFollow(
            (string) $request->user()->getKey(),
            (string) $data['followable_type'],
            (string) $data['followable_id']
        );

        $message = $result['following']
            ? __('lms_engagement.community.following')
            : __('lms_engagement.community.unfollowed');

        if ($request->expectsJson()) {
            return response()->json($result + ['message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function report(Request $request, CommunityService $community): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'reportable_type' => ['required', 'string', 'max:190'],
            'reportable_id' => ['required', 'uuid'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $report = $community->report(
            (string) $request->user()->getKey(),
            (string) $data['reportable_type'],
            (string) $data['reportable_id'],
            (string) $data['reason']
        );

        $message = __('lms_engagement.community.reported');

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $report->getKey(),
                'status' => $report->status,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
