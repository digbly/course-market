<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\AssignmentSubmission;
use Modules\Lms\Models\MediaAsset;
use Modules\Lms\Services\Learning\AssignmentService;
use Modules\Lms\Services\Learning\LearningAccess;
use Modules\Lms\Services\Learning\LearningLinks;
use Modules\Lms\Support\LmsException;

class AssignmentController extends Controller
{
    public function __construct(
        protected LearningAccess $access,
        protected AssignmentService $assignments,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $courseIds = $this->access->enrolledCourseIds($user);
        $status = (string) $request->query('status', '');
        $status = in_array($status, ['pending', 'submitted', 'graded', 'overdue'], true) ? $status : '';

        $query = Assignment::query()
            ->whereIn('course_id', $courseIds)
            ->with(['course.translations', 'lesson.translations'])
            ->when($status === 'pending', function ($query) use ($user): void {
                $query->whereDoesntHave('submissions', fn ($query) => $query->where('user_id', $user->getKey()));
            })
            ->when($status === 'submitted', function ($query) use ($user): void {
                $query->whereHas('submissions', function ($query) use ($user): void {
                    $query->where('user_id', $user->getKey())
                        ->whereIn('status', [
                            AssignmentSubmission::STATUS_SUBMITTED,
                            AssignmentSubmission::STATUS_UNDER_REVIEW,
                            AssignmentSubmission::STATUS_RETURNED,
                        ]);
                });
            })
            ->when($status === 'graded', function ($query) use ($user): void {
                $query->whereHas('submissions', function ($query) use ($user): void {
                    $query->where('user_id', $user->getKey())
                        ->where('status', AssignmentSubmission::STATUS_GRADED);
                });
            })
            ->when($status === 'overdue', function ($query) use ($user): void {
                $query->whereNotNull('due_at')
                    ->where('due_at', '<', now())
                    ->whereDoesntHave('submissions', fn ($query) => $query->where('user_id', $user->getKey()));
            })
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at ASC')
            ->orderByDesc('created_at');

        $assignments = $query->paginate(12)->withQueryString();

        $assignmentIds = $assignments->getCollection()->pluck('id')->map(fn ($id): string => (string) $id)->all();

        $latestSubmissions = AssignmentSubmission::query()
            ->where('user_id', $user->getKey())
            ->whereIn('assignment_id', $assignmentIds)
            ->orderByDesc('attempt_number')
            ->get()
            ->unique('assignment_id')
            ->keyBy(fn (AssignmentSubmission $item): string => (string) $item->assignment_id);

        return view('frontend.student.assignments.index', [
            'title' => __('lms_learning.student.assignments.title'),
            'assignments' => $assignments,
            'latestSubmissions' => $latestSubmissions,
            'status' => $status,
        ]);
    }

    public function show(Request $request, Assignment $assignment): View
    {
        $user = $request->user();

        if (! $this->access->isEnrolled($user, $assignment->course_id) && ! $this->access->ownsCourse($user, $assignment->course_id)) {
            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        $assignment->load(['course.translations', 'lesson.translations']);

        $submissions = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->getKey())
            ->where('user_id', $user->getKey())
            ->with('media')
            ->orderByDesc('attempt_number')
            ->get();

        $latest = $submissions->first();

        $canSubmit = $this->access->isEnrolled($user, $assignment->course_id)
            && ! $assignment->isPastDue()
            && ($latest === null
                || $assignment->allow_resubmit
                || $latest->status === AssignmentSubmission::STATUS_RETURNED);

        return view('frontend.student.assignments.show', [
            'title' => $assignment->title,
            'assignment' => $assignment,
            'submissions' => $submissions,
            'latest' => $latest,
            'canSubmit' => $canSubmit,
            'backUrl' => LearningLinks::route('student.assignments.index'),
        ]);
    }

    public function submit(Request $request, Assignment $assignment): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $this->access->isEnrolled($user, $assignment->course_id)) {
            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        $validated = $request->validate([
            'text_answer' => ['nullable', 'string', 'max:20000'],
            'file' => ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,ppt,pptx,txt,zip,jpg,jpeg,png,mp4,webm'],
        ]);

        $mediaId = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');

            if ($file instanceof UploadedFile) {
                $mediaId = (string) $this->storeUpload($user, $file)->getKey();
            }
        }

        try {
            $submission = $this->assignments->submit($user, $assignment, [
                'text_answer' => $validated['text_answer'] ?? null,
                'media_id' => $mediaId,
            ]);
        } catch (LmsException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withInput()->with('error', $exception->getMessage());
        }

        $url = LearningLinks::route('student.assignments.show', ['assignment' => $assignment->getKey()]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'submission_id' => (string) $submission->getKey(),
                'attempt_number' => (int) $submission->attempt_number,
                'url' => $url,
            ]);
        }

        return redirect()
            ->to($url ?? url('/student/assignments'))
            ->with('success', __('lms_learning.messages.assignment_submitted'));
    }

    protected function storeUpload($user, UploadedFile $file): MediaAsset
    {
        $directory = 'lms/assignments/'.$user->getKey();
        $path = $file->store($directory, 'local');

        $mime = (string) $file->getMimeType();

        $type = match (true) {
            str_starts_with($mime, 'video/') => MediaAsset::TYPE_VIDEO,
            str_starts_with($mime, 'audio/') => MediaAsset::TYPE_AUDIO,
            str_starts_with($mime, 'image/') => MediaAsset::TYPE_IMAGE,
            default => MediaAsset::TYPE_PDF,
        };

        return MediaAsset::query()->create([
            'owner_id' => (string) $user->getKey(),
            'type' => $type,
            'title' => (string) $file->getClientOriginalName(),
            'original_name' => (string) $file->getClientOriginalName(),
            'path' => (string) $path,
            'disk' => 'local',
            'mime_type' => $mime,
            'size' => (int) $file->getSize(),
            'status' => MediaAsset::STATUS_UPLOADED,
        ]);
    }
}
