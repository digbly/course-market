<?php

namespace App\Http\Controllers\Lms\Instructor;

use App\Http\Controllers\Lms\Instructor\Concerns\OwnedCourseHelpers;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LiveAttendance;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Services\Learning\LearningLinks;
use Modules\Lms\Services\Learning\LiveService;
use Modules\Lms\Support\LmsException;

class LiveSessionController extends Controller
{
    use OwnedCourseHelpers;

    public function __construct(
        protected LiveService $live,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $ownedIds = $this->ownedCourseIds($user);
        $courseId = (string) $request->query('course_id', '');
        $status = (string) $request->query('status', '');
        $status = in_array($status, LiveSession::STATUSES, true) ? $status : '';

        $sessions = LiveSession::query()
            ->whereIn('course_id', $ownedIds)
            ->when($courseId !== '' && in_array($courseId, $ownedIds, true), fn ($query) => $query->where('course_id', $courseId))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->with(['course.translations'])
            ->withCount('attendances')
            ->orderByDesc('starts_at')
            ->paginate(15)
            ->withQueryString();

        return view('frontend.instructor.live.index', [
            'title' => __('lms_learning.instructor.live.title'),
            'sessions' => $sessions,
            'courses' => $this->ownedCourses($user),
            'filters' => ['course_id' => $courseId, 'status' => $status],
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request->user(), new LiveSession([
            'provider' => 'external',
            'join_opens_minutes' => 15,
            'attendance_threshold_percent' => 70,
            'status' => LiveSession::STATUS_SCHEDULED,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request, $user);
        $lesson = $this->validateLessonLink($data['lesson_id'] ?? null, $data['course_id'], Lesson::TYPE_LIVE);

        $session = $this->live->create($user, array_merge($data, [
            'lesson_id' => $lesson?->getKey(),
        ]));

        return redirect()
            ->to(LearningLinks::route('instructor.live.edit', ['session' => $session->getKey()]) ?? url('/instructor/live'))
            ->with('success', __('lms_learning.messages.live_created'));
    }

    public function edit(Request $request, LiveSession $session): View
    {
        $this->assertOwnsCourse($request->user(), $session->course_id);

        $session->load(['course.translations', 'attendances', 'lesson.translations']);

        return $this->form($request->user(), $session, true);
    }

    public function update(Request $request, LiveSession $session): RedirectResponse
    {
        $user = $request->user();
        $this->assertOwnsCourse($user, $session->course_id);

        $data = $this->validated($request, $user, (string) $session->course_id);
        $lesson = $this->validateLessonLink($data['lesson_id'] ?? null, $data['course_id'], Lesson::TYPE_LIVE);

        $this->live->update($session, array_merge($data, [
            'lesson_id' => $lesson?->getKey(),
        ]));

        return redirect()
            ->to(LearningLinks::route('instructor.live.edit', ['session' => $session->getKey()]) ?? url('/instructor/live'))
            ->with('success', __('lms_learning.messages.live_updated'));
    }

    public function destroy(Request $request, LiveSession $session): RedirectResponse
    {
        $this->assertOwnsCourse($request->user(), $session->course_id);

        $this->live->delete($session);

        return redirect()
            ->to(LearningLinks::route('instructor.live.index') ?? url('/instructor/live'))
            ->with('success', __('lms_learning.messages.live_deleted'));
    }

    public function updateAttendance(Request $request, LiveSession $session, string $student): JsonResponse|RedirectResponse
    {
        $this->assertOwnsCourse($request->user(), $session->course_id);

        $studentModel = User::query()->find($student);

        if ($studentModel === null) {
            abort(404);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(LiveAttendance::statuses())],
            'note' => ['required', 'string', 'max:500'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $attendance = $this->live->adjustAttendance($session, $studentModel, $validated, $request->user());
        } catch (LmsException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withInput()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'attendance_status' => $attendance->status,
                'duration_seconds' => (int) $attendance->duration_seconds,
            ]);
        }

        return back()->with('success', __('lms_learning.messages.attendance_updated'));
    }

    protected function form($user, LiveSession $session, bool $withAttendance = false): View
    {
        $ownedIds = $this->ownedCourseIds($user);

        $lessonOptions = Lesson::query()
            ->whereIn('course_id', $ownedIds)
            ->where('type', Lesson::TYPE_LIVE)
            ->where(function ($query) use ($session): void {
                $query->whereNull('live_session_id');

                if ($session->exists) {
                    $query->orWhere('live_session_id', $session->getKey())
                        ->orWhere('id', $session->lesson_id);
                }
            })
            ->with(['course.translations', 'translations'])
            ->orderBy('position')
            ->get();

        $enrolledStudents = collect();
        $attendances = collect();

        if ($withAttendance && $session->exists) {
            $enrolledStudents = Enrollment::query()
                ->where('course_id', $session->course_id)
                ->whereIn('status', [Enrollment::STATUS_ACTIVE, Enrollment::STATUS_COMPLETED])
                ->whereNull('revoked_at')
                ->with('user')
                ->get()
                ->map(fn (Enrollment $enrollment) => $enrollment->user)
                ->filter()
                ->unique('id')
                ->values();

            $attendances = $session->attendances()
                ->get()
                ->keyBy(fn (LiveAttendance $attendance): string => (string) $attendance->user_id);
        }

        return view('frontend.instructor.live.form', [
            'title' => __('lms_learning.instructor.live.'.($session->exists ? 'edit' : 'create')),
            'session' => $session,
            'courses' => $this->ownedCourses($user),
            'lessonOptions' => $lessonOptions,
            'enrolledStudents' => $enrolledStudents,
            'attendances' => $attendances,
            'withAttendance' => $withAttendance && $session->exists,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, $user, ?string $fixedCourseId = null): array
    {
        $data = $request->validate([
            'course_id' => $fixedCourseId !== null ? ['nullable', 'uuid'] : ['required', 'uuid'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'provider' => ['nullable', 'string', 'in:external,zoom,jitsi,google_meet'],
            'join_url' => ['nullable', 'url:http,https', 'max:2048'],
            'recording_url' => ['nullable', 'url:http,https', 'max:2048'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'join_opens_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
            'attendance_threshold_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', 'string', 'in:'.implode(',', LiveSession::STATUSES)],
            'lesson_id' => ['nullable', 'uuid'],
        ]);

        $courseId = $fixedCourseId ?? (string) $data['course_id'];
        $this->assertOwnsCourse($user, $courseId);
        $data['course_id'] = $courseId;

        return $data;
    }
}
