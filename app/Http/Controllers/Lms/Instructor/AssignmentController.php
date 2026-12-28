<?php

namespace App\Http\Controllers\Lms\Instructor;

use App\Http\Controllers\Lms\Instructor\Concerns\OwnedCourseHelpers;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Services\Learning\LearningLinks;

class AssignmentController extends Controller
{
    use OwnedCourseHelpers;

    public function index(Request $request): View
    {
        $user = $request->user();
        $ownedIds = $this->ownedCourseIds($user);
        $courseId = (string) $request->query('course_id', '');
        $search = trim((string) $request->query('search', ''));

        $assignments = Assignment::query()
            ->whereIn('course_id', $ownedIds)
            ->when($courseId !== '' && in_array($courseId, $ownedIds, true), fn ($query) => $query->where('course_id', $courseId))
            ->when($search !== '', fn ($query) => $query->where('title', 'like', "%{$search}%"))
            ->with(['course.translations'])
            ->withCount('submissions')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('frontend.instructor.assignments.index', [
            'title' => __('lms_learning.instructor.assignments.title'),
            'assignments' => $assignments,
            'courses' => $this->ownedCourses($user),
            'filters' => ['course_id' => $courseId, 'search' => $search],
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request->user(), new Assignment([
            'allow_text' => true,
            'allow_file' => true,
            'allow_resubmit' => false,
            'max_score' => 100,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request, $user);
        $lesson = $this->validateLessonLink($data['lesson_id'] ?? null, $data['course_id'], Lesson::TYPE_ASSIGNMENT);

        $assignment = DB::transaction(function () use ($request, $data, $lesson): Assignment {
            $assignment = Assignment::query()->create([
                'course_id' => $data['course_id'],
                'lesson_id' => $lesson?->getKey(),
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'due_at' => filled($data['due_at'] ?? null) ? Carbon::parse($data['due_at']) : null,
                'allow_text' => $request->boolean('allow_text'),
                'allow_file' => $request->boolean('allow_file'),
                'max_score' => (int) $data['max_score'],
                'allow_resubmit' => $request->boolean('allow_resubmit'),
            ]);

            if ($lesson !== null) {
                $lesson->assignment_id = (string) $assignment->getKey();
                $lesson->save();
            }

            return $assignment;
        });

        return redirect()
            ->to(LearningLinks::route('instructor.assignments.edit', ['assignment' => $assignment->getKey()]) ?? url('/instructor/assignments'))
            ->with('success', __('lms_learning.messages.assignment_created'));
    }

    public function edit(Request $request, Assignment $assignment): View
    {
        $this->assertOwnsCourse($request->user(), $assignment->course_id);

        return $this->form($request->user(), $assignment);
    }

    public function update(Request $request, Assignment $assignment): RedirectResponse
    {
        $user = $request->user();
        $this->assertOwnsCourse($user, $assignment->course_id);

        $data = $this->validated($request, $user);
        $lesson = $this->validateLessonLink($data['lesson_id'] ?? null, $data['course_id'], Lesson::TYPE_ASSIGNMENT);
        $oldLessonId = $assignment->lesson_id;

        DB::transaction(function () use ($request, $assignment, $data, $lesson, $oldLessonId): void {
            $assignment->fill([
                'course_id' => $data['course_id'],
                'lesson_id' => $lesson?->getKey(),
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'due_at' => filled($data['due_at'] ?? null) ? Carbon::parse($data['due_at']) : null,
                'allow_text' => $request->boolean('allow_text'),
                'allow_file' => $request->boolean('allow_file'),
                'max_score' => (int) $data['max_score'],
                'allow_resubmit' => $request->boolean('allow_resubmit'),
            ]);
            $assignment->save();

            if ($oldLessonId !== null && $oldLessonId !== $assignment->lesson_id) {
                Lesson::query()
                    ->where('id', $oldLessonId)
                    ->where('assignment_id', $assignment->getKey())
                    ->update(['assignment_id' => null, 'updated_at' => now()]);
            }

            if ($lesson !== null) {
                $lesson->assignment_id = (string) $assignment->getKey();
                $lesson->save();
            }
        });

        return redirect()
            ->to(LearningLinks::route('instructor.assignments.edit', ['assignment' => $assignment->getKey()]) ?? url('/instructor/assignments'))
            ->with('success', __('lms_learning.messages.assignment_updated'));
    }

    public function destroy(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->assertOwnsCourse($request->user(), $assignment->course_id);

        DB::transaction(function () use ($assignment): void {
            Lesson::query()
                ->where('assignment_id', $assignment->getKey())
                ->update(['assignment_id' => null, 'updated_at' => now()]);

            $assignment->delete();
        });

        return redirect()
            ->to(LearningLinks::route('instructor.assignments.index') ?? url('/instructor/assignments'))
            ->with('success', __('lms_learning.messages.assignment_deleted'));
    }

    protected function form($user, Assignment $assignment): View
    {
        $ownedIds = $this->ownedCourseIds($user);

        $lessonOptions = Lesson::query()
            ->whereIn('course_id', $ownedIds)
            ->where('type', Lesson::TYPE_ASSIGNMENT)
            ->where(function ($query) use ($assignment): void {
                $query->whereNull('assignment_id');

                if ($assignment->exists) {
                    $query->orWhere('assignment_id', $assignment->getKey())
                        ->orWhere('id', $assignment->lesson_id);
                }
            })
            ->with(['course.translations', 'translations'])
            ->orderBy('position')
            ->get();

        return view('frontend.instructor.assignments.form', [
            'title' => __('lms_learning.instructor.assignments.'.($assignment->exists ? 'edit' : 'create')),
            'assignment' => $assignment,
            'courses' => $this->ownedCourses($user),
            'lessonOptions' => $lessonOptions,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, $user): array
    {
        $data = $request->validate([
            'course_id' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'due_at' => ['nullable', 'date'],
            'allow_text' => ['nullable', 'boolean'],
            'allow_file' => ['nullable', 'boolean'],
            'max_score' => ['required', 'integer', 'min:1', 'max:10000'],
            'allow_resubmit' => ['nullable', 'boolean'],
            'lesson_id' => ['nullable', 'uuid'],
        ]);

        $this->assertOwnsCourse($user, $data['course_id']);

        return $data;
    }
}
