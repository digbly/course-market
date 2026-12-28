<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Services\Engagement\CommunityService;

/**
 * Deterministic demo AI tutor. No external model is called; the response is
 * assembled from translated templates and the student's enrolled courses.
 */
class AiTutorController extends Controller
{
    public function __construct(
        protected CommunityService $community
    ) {}

    public function index(Request $request): View
    {
        $userId = (string) $request->user()->getKey();

        $courses = $this->accessibleCourses($userId);

        return view('frontend.student.ai-tutor.index', [
            'title' => __('lms_engagement.ai_tutor.title'),
            'courses' => $courses,
            'suggestedPrompts' => (array) trans('lms_engagement.ai_tutor.suggested_prompts'),
            'answer' => session('ai_answer'),
            'question' => session('ai_question'),
            'selectedCourseId' => old('course_id', session('ai_course_id')),
        ]);
    }

    public function message(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'course_id' => ['nullable', 'uuid', Rule::exists('lms_courses', 'id')],
        ]);

        $userId = (string) $request->user()->getKey();
        $courses = $this->accessibleCourses($userId);

        $course = null;

        if (! empty($data['course_id'])) {
            if (! $courses->contains('id', $data['course_id']) && ! $this->community->hasCourseAccess($userId, (string) $data['course_id'])) {
                throw ValidationException::withMessages([
                    'course_id' => __('lms_engagement.ai_tutor.course_not_available'),
                ]);
            }

            $course = Course::query()->with('translations')->find($data['course_id']);
        } elseif ($courses->isNotEmpty()) {
            $course = $courses->first();
        }

        $message = trim((string) $data['message']);
        $intent = $this->detectIntent($message);

        $courseName = $course?->displayName() ?: __('lms_engagement.ai_tutor.general_course');

        $lessonTitles = [];

        if ($course !== null) {
            $lessonTitles = $course->lessons()
                ->where('is_published', true)
                ->with('translations')
                ->orderBy('position')
                ->limit(5)
                ->get()
                ->map(fn ($lesson) => $lesson->displayTitle())
                ->filter()
                ->values()
                ->all();
        }

        $lessonsText = $lessonTitles !== []
            ? implode(', ', $lessonTitles)
            : __('lms_engagement.ai_tutor.lessons_none');

        $answer = __('lms_engagement.ai_tutor.answers.'.$intent, [
            'course' => $courseName,
            'lessons' => $lessonsText,
        ]);

        $suggestions = array_slice((array) trans('lms_engagement.ai_tutor.suggested_prompts'), 0, 3);

        $payload = [
            'demo' => true,
            'answer' => $answer,
            'reply' => $answer,
            'intent' => $intent,
            'course_id' => $course?->getKey(),
            'course' => $course?->displayName(),
            'lessons' => $lessonTitles,
            'suggestions' => $suggestions,
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return back()->with([
            'ai_answer' => $answer,
            'ai_question' => $message,
            'ai_course_id' => $course?->getKey(),
        ]);
    }

    protected function accessibleCourses(string $userId)
    {
        $courseIds = Enrollment::query()
            ->where('user_id', $userId)
            ->where(function ($query): void {
                $query->where('status', Enrollment::STATUS_COMPLETED)
                    ->orWhere(function ($query): void {
                        $query->where('status', Enrollment::STATUS_ACTIVE)
                            ->where(function ($query): void {
                                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                            });
                    });
            })
            ->pluck('course_id')
            ->unique()
            ->values();

        return Course::query()
            ->whereIn('id', $courseIds)
            ->with('translations')
            ->orderByDesc('created_at')
            ->get();
    }

    protected function detectIntent(string $message): string
    {
        $text = Str::lower($message);

        $map = [
            'quiz' => ['quiz', 'test', 'trắc nghiệm', 'kiểm tra'],
            'assignment' => ['assignment', 'homework', 'bài tập'],
            'certificate' => ['certificate', 'chứng chỉ'],
            'live' => ['live', 'session', 'trực tiếp'],
            'payment' => ['refund', 'price', 'payment', 'hoàn tiền', 'thanh toán', 'giá'],
            'lesson' => ['lesson', 'video', 'content', 'bài học', 'nội dung'],
        ];

        foreach ($map as $intent => $keywords) {
            if (Str::contains($text, $keywords)) {
                return $intent;
            }
        }

        return 'default';
    }
}
