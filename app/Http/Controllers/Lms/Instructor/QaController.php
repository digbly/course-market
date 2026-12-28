<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Services\Engagement\CommunityService;

class QaController extends Controller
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

        $lessons = Lesson::query()
            ->whereIn('course_id', $courseIds)
            ->with('translations')
            ->orderBy('position')
            ->get();

        $courseFilter = (string) $request->query('course', '');
        $lessonFilter = (string) $request->query('lesson', '');
        $answered = (string) $request->query('answered', '');
        $search = trim((string) $request->query('q', ''));

        $questions = LessonQuestion::query()
            ->whereIn('course_id', $courseIds)
            ->when($courseFilter !== '' && in_array($courseFilter, $courseIds, true), fn ($query) => $query->where('course_id', $courseFilter))
            ->when($lessonFilter !== '', fn ($query) => $query->where('lesson_id', $lessonFilter))
            ->when($answered === 'answered', fn ($query) => $query->whereNotNull('accepted_answer_id'))
            ->when($answered === 'unanswered', fn ($query) => $query->whereNull('accepted_answer_id'))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->with([
                'course.translations',
                'lesson.translations',
                'user',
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
            ->paginate(15)
            ->withQueryString();

        return view('frontend.instructor.qa.index', [
            'title' => __('lms_engagement.instructor_qa.title'),
            'courses' => $courses,
            'lessons' => $lessons,
            'questions' => $questions,
            'filters' => [
                'course' => $courseFilter,
                'lesson' => $lessonFilter,
                'answered' => $answered,
                'q' => $search,
            ],
        ]);
    }

    public function answer(Request $request, LessonQuestion $question, CommunityService $community): RedirectResponse
    {
        $userId = (string) $request->user()->getKey();

        if (! $community->isInstructorForCourse($userId, (string) $question->course_id)) {
            abort(403, __('lms_engagement.community.no_access'));
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        $community->answerQuestion(
            $userId,
            $question,
            (string) $data['body'],
            'qa.answered'
        );

        return back()->with('success', __('lms_engagement.instructor_qa.answered'));
    }
}
