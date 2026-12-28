<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Course;
use Modules\Lms\Services\Engagement\CommunityService;

/**
 * Deterministic demo AI course assistant. No external model is called.
 */
class AiAssistantController extends Controller
{
    /** @var list<string> */
    public const MODES = ['outline', 'description', 'objectives', 'quiz', 'seo'];

    public function index(Request $request, CommunityService $community): View
    {
        $userId = (string) $request->user()->getKey();
        $courseIds = $community->courseIdsForInstructor($userId);

        $courses = Course::query()
            ->whereIn('id', $courseIds)
            ->with('translations')
            ->orderByDesc('created_at')
            ->get();

        $modes = [];

        foreach (self::MODES as $mode) {
            $modes[$mode] = __('lms_engagement.ai_assistant.modes.'.$mode);
        }

        return view('frontend.instructor.ai-assistant.index', [
            'title' => __('lms_engagement.ai_assistant.title'),
            'courses' => $courses,
            'modes' => $modes,
            'result' => session('ai_result'),
            'resultMode' => session('ai_mode'),
            'resultTopic' => session('ai_topic'),
            'resultCourseId' => old('course_id', session('ai_course_id')),
        ]);
    }

    public function generate(Request $request, CommunityService $community): RedirectResponse|JsonResponse
    {
        if (! $request->filled('topic') && $request->filled('description')) {
            $request->merge(['topic' => $request->input('description')]);
        }

        $data = $request->validate([
            'course_id' => ['required', 'uuid', Rule::exists('lms_courses', 'id')],
            'mode' => ['required', 'string', Rule::in(self::MODES)],
            'topic' => ['nullable', 'string', 'max:2000'],
        ]);

        $userId = (string) $request->user()->getKey();
        $courseIds = $community->courseIdsForInstructor($userId);

        if (! in_array((string) $data['course_id'], $courseIds, true)) {
            abort(403, __('lms_engagement.community.no_access'));
        }

        $course = Course::query()->with('translations')->findOrFail($data['course_id']);
        $mode = (string) $data['mode'];
        $topic = trim((string) ($data['topic'] ?? ''));

        $result = $this->buildResult($mode, $course, $topic);

        $payload = [
            'demo' => true,
            'mode' => $mode,
            'course_id' => $course->getKey(),
            'course' => $course->displayName(),
            'topic' => $topic,
            'result' => $result,
            'content' => $result,
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return back()->with([
            'ai_result' => $result,
            'ai_mode' => $mode,
            'ai_course_id' => $course->getKey(),
            'ai_topic' => $topic,
        ]);
    }

    protected function buildResult(string $mode, Course $course, string $topic): string
    {
        $courseName = $course->displayName();
        $topicText = $topic !== ''
            ? $topic
            : ($course->displayShortDescription() ?: $courseName);

        $lessonTitles = $course->lessons()
            ->where('is_published', true)
            ->with('translations')
            ->orderBy('position')
            ->limit(10)
            ->get()
            ->map(fn ($lesson) => $lesson->displayTitle())
            ->filter()
            ->values()
            ->all();

        $lessonsText = $lessonTitles !== []
            ? implode(', ', $lessonTitles)
            : __('lms_engagement.ai_assistant.lessons_none');

        return (string) __('lms_engagement.ai_assistant.results.'.$mode, [
            'course' => $courseName,
            'topic' => $topicText,
            'lessons' => $lessonsText,
        ]);
    }
}
