<?php

namespace App\Http\Controllers\Lms\Instructor;

use App\Http\Controllers\Lms\Instructor\Concerns\OwnedCourseHelpers;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\AssignmentSubmission;
use Modules\Lms\Services\Learning\AssignmentService;
use Modules\Lms\Support\LmsException;

class SubmissionController extends Controller
{
    use OwnedCourseHelpers;

    public function __construct(
        protected AssignmentService $assignments,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $ownedIds = $this->ownedCourseIds($user);
        $status = (string) $request->query('status', '');
        $status = in_array($status, AssignmentSubmission::statuses(), true) ? $status : '';
        $assignmentId = (string) $request->query('assignment_id', '');

        $submissions = AssignmentSubmission::query()
            ->whereIn('course_id', $ownedIds)
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($assignmentId !== '', fn ($query) => $query->where('assignment_id', $assignmentId))
            ->with(['assignment.course.translations', 'user', 'media', 'grader'])
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        $assignments = Assignment::query()
            ->whereIn('course_id', $ownedIds)
            ->with('course.translations')
            ->orderBy('title')
            ->get();

        return view('frontend.instructor.submissions.index', [
            'title' => __('lms_learning.instructor.submissions.title'),
            'submissions' => $submissions,
            'assignments' => $assignments,
            'filters' => ['status' => $status, 'assignment_id' => $assignmentId],
        ]);
    }

    public function update(Request $request, AssignmentSubmission $submission): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $submission->loadMissing('assignment.course');

        if ($submission->assignment === null) {
            abort(404);
        }

        $this->assertOwnsCourse($user, $submission->assignment->course_id);

        $maxScore = (int) $submission->assignment->max_score;

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                AssignmentSubmission::STATUS_GRADED,
                AssignmentSubmission::STATUS_RETURNED,
                AssignmentSubmission::STATUS_UNDER_REVIEW,
            ])],
            'score' => [
                'nullable',
                'required_if:status,graded',
                'required_if:status,returned',
                'numeric',
                'min:0',
                'max:'.$maxScore,
            ],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $submission = $this->assignments->grade($submission, [
                'status' => $validated['status'],
                'score' => $validated['score'] ?? null,
                'feedback' => $validated['feedback'] ?? null,
            ], $user);
        } catch (LmsException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withInput()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'submission_status' => $submission->status,
                'score' => $submission->score !== null ? (float) $submission->score : null,
            ]);
        }

        return back()->with('success', __('lms_learning.messages.submission_graded'));
    }
}
