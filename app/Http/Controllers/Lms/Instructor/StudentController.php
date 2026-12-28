<?php

namespace App\Http\Controllers\Lms\Instructor;

use App\Http\Controllers\Lms\Instructor\Concerns\OwnedCourseHelpers;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\LessonProgress;

class StudentController extends Controller
{
    use OwnedCourseHelpers;

    public function index(Request $request): View
    {
        $user = $request->user();
        $ownedIds = $this->ownedCourseIds($user);
        $courseId = (string) $request->query('course_id', '');
        $search = trim((string) $request->query('search', ''));

        $enrollments = Enrollment::query()
            ->whereIn('course_id', $ownedIds)
            ->when($courseId !== '' && in_array($courseId, $ownedIds, true), fn ($query) => $query->where('course_id', $courseId))
            ->when($search !== '', function ($query) use ($search): void {
                $query->whereHas('user', function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->with(['user', 'course.translations'])
            ->orderByDesc('granted_at')
            ->paginate(20)
            ->withQueryString();

        $collection = $enrollments->getCollection();

        $courseIds = $collection->pluck('course_id')->map(fn ($id): string => (string) $id)->unique()->values()->all();
        $userIds = $collection->pluck('user_id')->map(fn ($id): string => (string) $id)->unique()->values()->all();

        $progressMap = CourseProgress::query()
            ->whereIn('course_id', $courseIds)
            ->whereIn('user_id', $userIds)
            ->get()
            ->keyBy(fn (CourseProgress $item): string => $item->user_id.'|'.$item->course_id);

        $activity = LessonProgress::query()
            ->whereIn('course_id', $courseIds)
            ->whereIn('user_id', $userIds)
            ->selectRaw('user_id, course_id, max(last_viewed_at) as last_activity')
            ->groupBy('user_id', 'course_id')
            ->get()
            ->keyBy(fn ($row): string => (string) $row->user_id.'|'.(string) $row->course_id);

        return view('frontend.instructor.students.index', [
            'title' => __('lms_learning.instructor.students.title'),
            'enrollments' => $enrollments,
            'courses' => $this->ownedCourses($user),
            'filters' => ['course_id' => $courseId, 'search' => $search],
            'progressMap' => $progressMap,
            'activity' => $activity,
        ]);
    }
}
