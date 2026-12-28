<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\Lms\Actions\Catalog\SaveCurriculumItem;
use Modules\Lms\Http\Requests\Instructor\ChapterRequest;
use Modules\Lms\Http\Requests\Instructor\LessonRequest;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\Chapter;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\MediaAsset;
use Modules\Lms\Models\Quiz;
use Throwable;

class CurriculumController extends Controller
{
    public function __construct(protected SaveCurriculumItem $curriculum) {}

    public function show(Request $request, Course $course): View
    {
        $this->authorizeOwner($course, $request);

        $course->load([
            'translations',
            'chapters.translations',
            'chapters.lessons.translations',
            'chapters.lessons.media',
        ]);

        $userId = (string) $request->user()->getKey();

        $mediaAssets = MediaAsset::query()
            ->where('owner_id', $userId)
            ->where('status', '!=', MediaAsset::STATUS_DELETED)
            ->latest()
            ->get();

        $courseLessons = Lesson::query()
            ->with('translations')
            ->where('course_id', $course->getKey())
            ->orderBy('position')
            ->get();

        $liveSessions = collect();
        $quizzes = collect();
        $assignments = collect();

        try {
            if (class_exists(LiveSession::class) && Schema::hasTable('lms_live_sessions')) {
                $liveSessions = LiveSession::query()
                    ->where('course_id', $course->getKey())
                    ->orderBy('starts_at')
                    ->get();
            }
        } catch (Throwable) {
            $liveSessions = collect();
        }

        try {
            if (class_exists(Quiz::class) && Schema::hasTable('lms_quizzes')) {
                $quizzes = Quiz::query()->where('course_id', $course->getKey())->orderBy('title')->get();
            }
        } catch (Throwable) {
            $quizzes = collect();
        }

        try {
            if (class_exists(Assignment::class) && Schema::hasTable('lms_assignments')) {
                $assignments = Assignment::query()->where('course_id', $course->getKey())->orderBy('title')->get();
            }
        } catch (Throwable) {
            $assignments = collect();
        }

        return view('frontend.instructor.curriculum.index', [
            'title' => __('lms_catalog.instructor.curriculum.title'),
            'course' => $course,
            'chapters' => $course->chapters,
            'courseLessons' => $courseLessons,
            'mediaAssets' => $mediaAssets,
            'liveSessions' => $liveSessions,
            'quizzes' => $quizzes,
            'assignments' => $assignments,
            'locales' => Language::formLocales(),
        ]);
    }

    public function storeChapter(ChapterRequest $request, Course $course): RedirectResponse
    {
        $this->curriculum->saveChapter($course, null, $request->validated(), $request->user());

        return redirect()
            ->to(lms_route('instructor.courses.curriculum', $course))
            ->with('success', __('lms_catalog.instructor.curriculum.notices.chapter_saved'));
    }

    public function updateChapter(ChapterRequest $request, Chapter $chapter): RedirectResponse
    {
        $course = $this->chapterCourse($chapter, $request);

        $this->curriculum->saveChapter($course, $chapter, $request->validated(), $request->user());

        return redirect()
            ->to(lms_route('instructor.courses.curriculum', $course))
            ->with('success', __('lms_catalog.instructor.curriculum.notices.chapter_saved'));
    }

    public function destroyChapter(Request $request, Chapter $chapter): RedirectResponse
    {
        $course = $this->chapterCourse($chapter, $request);

        $this->curriculum->deleteChapter($chapter, $request->user());

        return redirect()
            ->to(lms_route('instructor.courses.curriculum', $course))
            ->with('success', __('lms_catalog.instructor.curriculum.notices.chapter_deleted'));
    }

    public function reorderChapters(Request $request, Course $course): RedirectResponse|JsonResponse
    {
        $this->authorizeOwner($course, $request);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['uuid'],
        ]);

        $this->curriculum->reorderChapters($course, array_values($data['ids']), $request->user());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->to(lms_route('instructor.courses.curriculum', $course))
            ->with('success', __('lms_catalog.instructor.curriculum.notices.chapter_reordered'));
    }

    public function storeLesson(LessonRequest $request, Course $course): RedirectResponse
    {
        $this->curriculum->saveLesson($course, null, $request->validated(), $request->user());

        return redirect()
            ->to(lms_route('instructor.courses.curriculum', $course))
            ->with('success', __('lms_catalog.instructor.curriculum.notices.lesson_saved'));
    }

    public function updateLesson(LessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $course = $this->lessonCourse($lesson, $request);

        $this->curriculum->saveLesson($course, $lesson, $request->validated(), $request->user());

        return redirect()
            ->to(lms_route('instructor.courses.curriculum', $course))
            ->with('success', __('lms_catalog.instructor.curriculum.notices.lesson_saved'));
    }

    public function destroyLesson(Request $request, Lesson $lesson): RedirectResponse
    {
        $course = $this->lessonCourse($lesson, $request);

        $this->curriculum->deleteLesson($lesson, $request->user());

        return redirect()
            ->to(lms_route('instructor.courses.curriculum', $course))
            ->with('success', __('lms_catalog.instructor.curriculum.notices.lesson_deleted'));
    }

    public function reorderLessons(Request $request, Course $course): RedirectResponse|JsonResponse
    {
        $this->authorizeOwner($course, $request);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['uuid'],
            'chapter_id' => ['nullable', 'uuid', 'exists:lms_chapters,id'],
        ]);

        $this->curriculum->reorderLessons(
            $course,
            array_values($data['ids']),
            filled($data['chapter_id'] ?? null) ? (string) $data['chapter_id'] : null,
            $request->exists('chapter_id'),
            $request->user()
        );

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->to(lms_route('instructor.courses.curriculum', $course))
            ->with('success', __('lms_catalog.instructor.curriculum.notices.lesson_reordered'));
    }

    protected function authorizeOwner(Course $course, Request $request): void
    {
        abort_if(
            (string) $course->instructor_id !== (string) $request->user()->getKey(),
            403,
            __('lms.errors.forbidden')
        );
    }

    protected function chapterCourse(Chapter $chapter, Request $request): Course
    {
        $course = $chapter->course;

        abort_if($course === null, 404);

        $this->authorizeOwner($course, $request);

        return $course;
    }

    protected function lessonCourse(Lesson $lesson, Request $request): Course
    {
        $course = $lesson->course;

        abort_if($course === null, 404);

        $this->authorizeOwner($course, $request);

        return $course;
    }
}
