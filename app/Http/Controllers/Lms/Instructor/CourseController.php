<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Actions\Catalog\SaveCourse;
use Modules\Lms\Actions\Catalog\SubmitCourseForReview;
use Modules\Lms\Http\Requests\Instructor\CourseRequest;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Course;
use Modules\Lms\Support\Currency;

class CourseController extends Controller
{
    public function __construct(
        protected SaveCourse $saveCourse,
        protected SubmitCourseForReview $submitCourse
    ) {}

    public function index(Request $request): View
    {
        $userId = (string) $request->user()->getKey();
        $search = trim((string) $request->query('search', ''));

        $courses = Course::query()
            ->with(['translations', 'category.translations'])
            ->withCount(['chapters', 'lessons'])
            ->where('instructor_id', $userId)
            ->when($search !== '', fn ($query) => $query->whereHas(
                'translations',
                fn ($translations) => $translations->where('name', 'like', "%{$search}%")
            ))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('frontend.instructor.courses.index', [
            'title' => __('lms_catalog.instructor.courses.title'),
            'courses' => $courses,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $course = new Course([
            'level' => Course::LEVEL_ALL,
            'language' => (string) (setting('language') ?: 'en'),
            'price' => 0,
            'status' => Course::STATUS_DRAFT,
        ]);

        return $this->form($course);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $course = $this->saveCourse->handle(
            new Course,
            $request->validated(),
            $request->user(),
            $request->file('thumbnail'),
            $request->file('cover')
        );

        return redirect()
            ->to(lms_route('instructor.courses.edit', $course))
            ->with('success', __('lms_catalog.instructor.courses.notices.created'));
    }

    public function edit(Request $request, Course $course): View
    {
        $this->authorizeOwner($course, $request);
        $course->load(['translations', 'tags']);

        return $this->form($course);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $this->authorizeOwner($course, $request);

        if (in_array($course->status, [Course::STATUS_SUBMITTED, Course::STATUS_UNDER_REVIEW, Course::STATUS_ARCHIVED], true)) {
            throw ValidationException::withMessages([
                'status' => __('lms_catalog.instructor.courses.errors.edit_invalid_state'),
            ]);
        }

        $this->saveCourse->handle(
            $course,
            $request->validated(),
            $request->user(),
            $request->file('thumbnail'),
            $request->file('cover')
        );

        return redirect()
            ->to(lms_route('instructor.courses.edit', $course))
            ->with('success', __('lms_catalog.instructor.courses.notices.updated'));
    }

    public function destroy(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeOwner($course, $request);

        $deletable = [
            Course::STATUS_DRAFT,
            Course::STATUS_CHANGES_REQUESTED,
            Course::STATUS_REJECTED,
            Course::STATUS_ARCHIVED,
        ];

        if (! in_array($course->status, $deletable, true)) {
            return redirect()
                ->to(lms_route('instructor.courses.index'))
                ->with('error', __('lms_catalog.instructor.courses.errors.delete_forbidden'));
        }

        $course->delete();

        return redirect()
            ->to(lms_route('instructor.courses.index'))
            ->with('success', __('lms_catalog.instructor.courses.notices.deleted'));
    }

    public function submit(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeOwner($course, $request);

        $this->submitCourse->handle($course, $request->user());

        return redirect()
            ->to(lms_route('instructor.courses.edit', $course))
            ->with('success', __('lms_catalog.instructor.courses.notices.submitted'));
    }

    public function preview(Request $request, Course $course): View
    {
        $this->authorizeOwner($course, $request);

        $course->load([
            'translations',
            'category.translations',
            'tags',
            'chapters.translations',
            'chapters.lessons.translations',
        ]);

        return view('frontend.instructor.courses.preview', [
            'title' => __('lms_catalog.instructor.courses.preview_title'),
            'course' => $course,
        ]);
    }

    protected function form(Course $course): View
    {
        $locales = Language::formLocales();
        $defaultLocale = $locales[0] ?? 'en';
        $tagString = $course->exists ? $course->tags->pluck('name')->implode(', ') : '';

        return view('frontend.instructor.courses.form', [
            'title' => $course->exists
                ? __('lms_catalog.instructor.courses.edit_title')
                : __('lms_catalog.instructor.courses.create_title'),
            'course' => $course,
            'categories' => Category::query()->with('translations')->active()->ordered()->get(),
            'locales' => $locales,
            'defaultLocale' => $defaultLocale,
            'baseCurrency' => Currency::base(),
            'tagString' => $tagString,
        ]);
    }

    protected function authorizeOwner(Course $course, Request $request): void
    {
        abort_if(
            (string) $course->instructor_id !== (string) $request->user()->getKey(),
            403,
            __('lms.errors.forbidden')
        );
    }
}
