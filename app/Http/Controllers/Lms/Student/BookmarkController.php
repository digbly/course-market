<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Bookmark;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Services\Learning\LearningAccess;

class BookmarkController extends Controller
{
    public function __construct(
        protected LearningAccess $access,
    ) {}

    public function index(Request $request): View
    {
        $bookmarks = Bookmark::query()
            ->where('user_id', $request->user()->getKey())
            ->with(['course.translations', 'lesson.translations'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('frontend.student.bookmarks.index', [
            'title' => __('lms_learning.student.bookmarks.title'),
            'bookmarks' => $bookmarks,
        ]);
    }

    public function toggle(Request $request, Lesson $lesson): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $this->access->canAccess($user, $lesson->course_id)) {
            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        $bookmark = Bookmark::query()
            ->where('user_id', $user->getKey())
            ->where('lesson_id', $lesson->getKey())
            ->first();

        $bookmarked = $bookmark === null;

        if ($bookmarked) {
            Bookmark::query()->create([
                'user_id' => (string) $user->getKey(),
                'course_id' => (string) $lesson->course_id,
                'lesson_id' => (string) $lesson->getKey(),
            ]);
        } else {
            $bookmark->delete();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'bookmarked' => $bookmarked,
            ]);
        }

        return back()->with('success', $bookmarked
            ? __('lms_learning.messages.bookmark_added')
            : __('lms_learning.messages.bookmark_removed'));
    }
}
