<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\Note;
use Modules\Lms\Services\Learning\LearningAccess;

class NoteController extends Controller
{
    public function __construct(
        protected LearningAccess $access,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $courseId = (string) $request->query('course_id', '');

        $notes = Note::query()
            ->where('user_id', $user->getKey())
            ->when($courseId !== '', fn ($query) => $query->where('course_id', $courseId))
            ->with(['course.translations', 'lesson.translations'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $courses = Course::query()
            ->whereIn('id', $this->access->enrolledCourseIds($user))
            ->with('translations')
            ->orderBy('id')
            ->get();

        $lessons = Lesson::query()
            ->whereIn('course_id', $this->access->enrolledCourseIds($user))
            ->where('is_published', true)
            ->with(['translations', 'course.translations'])
            ->orderBy('course_id')
            ->orderBy('position')
            ->orderBy('created_at')
            ->limit(200)
            ->get();

        return view('frontend.student.notes.index', [
            'title' => __('lms_learning.student.notes.title'),
            'notes' => $notes,
            'courses' => $courses,
            'lessons' => $lessons,
            'courseId' => $courseId,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'lesson_id' => ['required', 'uuid', 'exists:lms_lessons,id'],
            'content' => ['required', 'string', 'max:5000'],
            'timestamp_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $lesson = Lesson::query()->findOrFail($data['lesson_id']);

        if (! $this->access->canAccess($user, $lesson->course_id)) {
            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        $note = Note::query()->create([
            'user_id' => (string) $user->getKey(),
            'course_id' => (string) $lesson->course_id,
            'lesson_id' => (string) $lesson->getKey(),
            'content' => (string) $data['content'],
            'timestamp_seconds' => isset($data['timestamp_seconds']) ? (int) $data['timestamp_seconds'] : null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'note' => [
                    'id' => (string) $note->getKey(),
                    'lesson_id' => (string) $note->lesson_id,
                    'content' => $note->content,
                    'timestamp_seconds' => $note->timestamp_seconds,
                ],
            ], 201);
        }

        return back()->with('success', __('lms_learning.messages.note_added'));
    }

    public function update(Request $request, Note $note): JsonResponse|RedirectResponse
    {
        if ((string) $note->user_id !== (string) $request->user()->getKey()) {
            abort(403, __('lms.errors.forbidden'));
        }

        $data = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
            'timestamp_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $note->content = (string) $data['content'];

        if (array_key_exists('timestamp_seconds', $data)) {
            $note->timestamp_seconds = $data['timestamp_seconds'] !== null ? (int) $data['timestamp_seconds'] : null;
        }

        $note->save();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'note' => [
                    'id' => (string) $note->getKey(),
                    'content' => $note->content,
                    'timestamp_seconds' => $note->timestamp_seconds,
                ],
            ]);
        }

        return back()->with('success', __('lms_learning.messages.note_updated'));
    }

    public function destroy(Request $request, Note $note): JsonResponse|RedirectResponse
    {
        if ((string) $note->user_id !== (string) $request->user()->getKey()) {
            abort(403, __('lms.errors.forbidden'));
        }

        $note->delete();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back()->with('success', __('lms_learning.messages.note_deleted'));
    }
}
