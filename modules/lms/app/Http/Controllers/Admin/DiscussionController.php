<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Discussion;
use Modules\Lms\Models\DiscussionReply;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\ModerationReport;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\Engagement\CommunityService;

class DiscussionController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(
        protected CommunityService $community,
        protected AuditLogger $audit
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->allows($request, Permission::DiscussionsView->value), 403);

        $search = trim((string) $request->query('q', ''));
        $discussionStatus = (string) $request->query('discussion_status', '');
        $reportStatus = (string) $request->query('report_status', '');
        $questionStatus = (string) $request->query('question_status', '');
        $courseId = (string) $request->query('course', '');

        $discussions = Discussion::query()
            ->with(['course.translations', 'user'])
            ->withCount(['replies', 'reactions'])
            ->when($courseId !== '', fn ($query) => $query->where('course_id', $courseId))
            ->when(in_array($discussionStatus, [
                Discussion::STATUS_PUBLISHED,
                Discussion::STATUS_HIDDEN,
                Discussion::STATUS_REMOVED,
            ], true), fn ($query) => $query->where('status', $discussionStatus))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $replies = DiscussionReply::query()
            ->with(['discussion.user', 'user'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('body', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10, ['*'], 'replies_page')
            ->withQueryString();

        $reports = ModerationReport::query()
            ->with(['reporter', 'resolver', 'reportable'])
            ->when(in_array($reportStatus, [
                ModerationReport::STATUS_OPEN,
                ModerationReport::STATUS_RESOLVED,
                ModerationReport::STATUS_DISMISSED,
            ], true), fn ($query) => $query->where('status', $reportStatus))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('reason', 'like', "%{$search}%")
                        ->orWhere('note', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10, ['*'], 'reports_page')
            ->withQueryString();

        $questions = LessonQuestion::query()
            ->with(['course.translations', 'lesson.translations', 'user', 'acceptedAnswer'])
            ->withCount(['answers', 'reactions'])
            ->when($courseId !== '', fn ($query) => $query->where('course_id', $courseId))
            ->when(in_array($questionStatus, [
                LessonQuestion::STATUS_PUBLISHED,
                LessonQuestion::STATUS_HIDDEN,
                LessonQuestion::STATUS_REMOVED,
            ], true), fn ($query) => $query->where('status', $questionStatus))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10, ['*'], 'questions_page')
            ->withQueryString();

        $answers = LessonAnswer::query()
            ->with(['question.course.translations', 'question.lesson.translations', 'user'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('body', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10, ['*'], 'answers_page')
            ->withQueryString();

        return view('lms::admin.discussions.index', [
            'title' => __('lms_engagement.admin.discussions_title'),
            'discussions' => $discussions,
            'replies' => $replies,
            'reports' => $reports,
            'questions' => $questions,
            'answers' => $answers,
            'courses' => Course::query()->with('translations')->orderByDesc('created_at')->get(),
            'filters' => [
                'q' => $search,
                'course' => $courseId,
                'discussion_status' => $discussionStatus,
                'report_status' => $reportStatus,
                'question_status' => $questionStatus,
            ],
            'abilities' => [
                'view' => true,
                'update' => $this->allows($request, Permission::DiscussionsUpdate->value),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::DiscussionsUpdate->value), 403);

        if (! $request->filled('target_type') && $request->filled('type')) {
            $request->merge(['target_type' => $request->input('type')]);
        }

        if (! $request->filled('target_id') && $request->filled('id')) {
            $request->merge(['target_id' => $request->input('id')]);
        }

        $data = $request->validate([
            'target_type' => ['required', 'string', 'max:190'],
            'target_id' => ['required', 'uuid'],
            'action' => ['required', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $target = $this->community->moderate(
            (string) $data['target_type'],
            (string) $data['target_id'],
            (string) $data['action'],
            (string) $request->user()->getKey(),
            $data['note'] ?? null
        );

        $this->audit->log('discussion.moderate', $target, __('lms_engagement.admin.moderation_applied'), [
            'target_type' => $data['target_type'],
            'target_id' => $data['target_id'],
            'action' => $data['action'],
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('success', __('lms_engagement.admin.moderation_applied'));
    }
}
