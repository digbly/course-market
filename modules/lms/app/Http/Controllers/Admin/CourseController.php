<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Actions\Catalog\ModerateCourse;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\Admin\ModerateCourseRequest;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\MediaAsset;
use Modules\Lms\Services\AuditLogger;

class CourseController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(protected ModerateCourse $moderate) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $categoryId = trim((string) $request->query('category', ''));
        $instructorId = trim((string) $request->query('instructor', ''));

        $courses = Course::query()
            ->with(['translations', 'instructor', 'category.translations'])
            ->withCount(['chapters', 'lessons'])
            ->when($status !== '' && $status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query) => $query->whereHas(
                'translations',
                fn (Builder $translations) => $translations->where('name', 'like', "%{$search}%")
            ))
            ->when($categoryId !== '', fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($instructorId !== '', fn (Builder $query) => $query->where('instructor_id', $instructorId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('lms::admin.courses.index', [
            'title' => __('lms_catalog.admin.courses.title'),
            'courses' => $courses,
            'categories' => Category::query()->with('translations')->ordered()->get(),
            'instructors' => InstructorProfile::query()->with('user')->orderBy('display_name')->get(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'category' => $categoryId,
                'instructor' => $instructorId,
            ],
            'statuses' => [
                Course::STATUS_DRAFT,
                Course::STATUS_SUBMITTED,
                Course::STATUS_UNDER_REVIEW,
                Course::STATUS_CHANGES_REQUESTED,
                Course::STATUS_APPROVED,
                Course::STATUS_PUBLISHED,
                Course::STATUS_REJECTED,
                Course::STATUS_SUSPENDED,
                Course::STATUS_ARCHIVED,
            ],
            'abilities' => [
                'update' => $this->allows($request, Permission::CoursesUpdate->value),
                'delete' => $this->allows($request, Permission::CoursesDelete->value),
            ],
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        $course->load([
            'translations',
            'instructor',
            'category.translations',
            'tags',
            'chapters.translations',
            'chapters.lessons.translations',
            'chapters.lessons.media',
            'statusHistories.actor',
            'revisions.actor',
        ]);

        $lessons = $course->chapters->flatMap->lessons;
        $mediaIds = $lessons
            ->pluck('media_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $mediaAssets = MediaAsset::query()
            ->whereIn('id', $mediaIds)
            ->get();

        $looseLessons = $course->lessons()
            ->with('translations')
            ->whereNull('chapter_id')
            ->orderBy('position')
            ->get();

        return view('lms::admin.courses.show', [
            'title' => __('lms_catalog.admin.courses.detail_title'),
            'course' => $course,
            'mediaAssets' => $mediaAssets,
            'looseLessons' => $looseLessons,
            'allowedActions' => $this->moderate->allowedActions($course),
            'abilities' => [
                'update' => $this->allows($request, Permission::CoursesUpdate->value),
                'delete' => $this->allows($request, Permission::CoursesDelete->value),
            ],
        ]);
    }

    public function update(ModerateCourseRequest $request, Course $course): RedirectResponse
    {
        $data = $request->validated();
        $action = (string) $data['action'];

        $this->moderate->handle($course, $action, $data, $request->user());

        $notice = match ($action) {
            ModerateCourse::ACTION_APPROVE => 'approved',
            ModerateCourse::ACTION_PUBLISH => 'published',
            ModerateCourse::ACTION_REQUEST_CHANGES => 'changes_requested',
            ModerateCourse::ACTION_REJECT => 'rejected',
            ModerateCourse::ACTION_SUSPEND => 'suspended',
            ModerateCourse::ACTION_ARCHIVE => 'archived',
            ModerateCourse::ACTION_RESTORE => 'restored',
            ModerateCourse::ACTION_UNDER_REVIEW => 'under_review',
            ModerateCourse::ACTION_FEATURE => 'feature_toggled',
            default => 'note_saved',
        };

        return redirect()
            ->route('admin.lms.courses.show', $course)
            ->with('success', __('lms_catalog.admin.courses.notices.'.$notice));
    }

    public function destroy(Request $request, Course $course): RedirectResponse
    {
        $deletable = [
            Course::STATUS_DRAFT,
            Course::STATUS_REJECTED,
            Course::STATUS_ARCHIVED,
        ];

        if (! in_array($course->status, $deletable, true)) {
            return back()->with('error', __('lms_catalog.admin.courses.errors.delete_forbidden'));
        }

        app(AuditLogger::class)->log(
            'course.deleted',
            $course,
            null,
            ['course_id' => (string) $course->getKey()],
            (string) ($request->user()?->getKey() ?? '')
        );

        $course->delete();

        return redirect()
            ->route('admin.lms.courses.index')
            ->with('success', __('lms_catalog.admin.courses.notices.deleted'));
    }
}
