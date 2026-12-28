<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\LiveAttendance;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Services\Learning\LearningAccess;
use Modules\Lms\Services\Learning\LiveService;
use Modules\Lms\Support\LmsException;

class LiveController extends Controller
{
    public function __construct(
        protected LearningAccess $access,
        protected LiveService $live,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $courseIds = $this->access->enrolledCourseIds($user);

        $upcoming = LiveSession::query()
            ->whereIn('course_id', $courseIds)
            ->whereIn('status', [LiveSession::STATUS_SCHEDULED, LiveSession::STATUS_LIVE])
            ->where('ends_at', '>=', now())
            ->with(['course.translations', 'instructor'])
            ->orderBy('starts_at')
            ->get();

        $past = LiveSession::query()
            ->whereIn('course_id', $courseIds)
            ->where(function ($query): void {
                $query->where('ends_at', '<', now())
                    ->orWhereIn('status', [LiveSession::STATUS_COMPLETED, LiveSession::STATUS_CANCELLED]);
            })
            ->with(['course.translations', 'instructor'])
            ->orderByDesc('starts_at')
            ->limit(20)
            ->get();

        $attendance = LiveAttendance::query()
            ->where('user_id', $user->getKey())
            ->whereIn('live_session_id', $upcoming->pluck('id')->concat($past->pluck('id'))->all())
            ->get()
            ->keyBy(fn (LiveAttendance $item): string => (string) $item->live_session_id);

        return view('frontend.student.live.index', [
            'title' => __('lms_learning.student.live.title'),
            'upcoming' => $upcoming,
            'past' => $past,
            'attendance' => $attendance,
        ]);
    }

    public function show(Request $request, LiveSession $session): View
    {
        $user = $request->user();

        if (! $this->access->isEnrolled($user, $session->course_id) && ! $this->access->ownsCourse($user, $session->course_id)) {
            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        $session->load(['course.translations', 'instructor', 'lesson']);

        $attendance = $this->live->attendanceFor($session, (string) $user->getKey());
        $joinable = $session->isJoinable();
        $recordingUrl = $this->live->recordingUrlFor($user, $session);

        return view('frontend.student.live.show', [
            'title' => $session->title,
            'session' => $session,
            'attendance' => $attendance,
            'joinable' => $joinable,
            'recordingUrl' => $recordingUrl,
            'attendedCount' => $session->attendances()->whereIn('status', [LiveAttendance::STATUS_ATTENDED, LiveAttendance::STATUS_PARTIAL])->count(),
        ]);
    }

    public function join(Request $request, LiveSession $session): JsonResponse|RedirectResponse
    {
        try {
            $result = $this->live->join($request->user(), $session);
        } catch (LmsException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'join_url' => $result['join_url'],
                'attendance' => [
                    'status' => $result['attendance']->status,
                    'joined_at' => $result['attendance']->joined_at?->toIso8601String(),
                ],
            ]);
        }

        if (preg_match('#^https?://#i', $result['join_url']) === 1) {
            return redirect()->away($result['join_url']);
        }

        return redirect()
            ->to($result['join_url'])
            ->with('success', __('lms_learning.messages.live_joined'));
    }

    public function leave(Request $request, LiveSession $session): JsonResponse|RedirectResponse
    {
        try {
            $attendance = $this->live->leave($request->user(), $session);
        } catch (LmsException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'attendance' => [
                    'status' => $attendance->status,
                    'duration_seconds' => (int) $attendance->duration_seconds,
                ],
            ]);
        }

        return back()->with('success', __('lms_learning.messages.live_left'));
    }
}
