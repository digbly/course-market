<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\Bookmark;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseProgress;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonProgress;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\Note;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Services\Learning\LearningAccess;
use Modules\Lms\Services\Learning\LearningLinks;
use Modules\Lms\Services\Learning\ProgressService;
use Modules\Lms\Support\LmsException;
use Throwable;

class LearnController extends Controller
{
    public function __construct(
        protected LearningAccess $access,
        protected ProgressService $progress,
    ) {}

    public function show(Request $request, Course $course, ?Lesson $lesson = null): View
    {
        $user = $request->user();

        if (! $this->access->canAccess($user, $course)) {
            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        $ownsCourse = $this->access->ownsCourse($user, $course);

        $chapters = $course->chapters()
            ->where('is_published', true)
            ->orderBy('position')
            ->with([
                'translations',
                'lessons' => fn ($query) => $query->where('is_published', true)
                    ->orderBy('position')
                    ->with('translations'),
            ])
            ->get();

        $looseLessons = Lesson::query()
            ->where('course_id', $course->getKey())
            ->where('is_published', true)
            ->whereNull('chapter_id')
            ->with('translations')
            ->orderBy('position')
            ->get();

        $allLessons = $chapters
            ->flatMap(fn ($chapter) => $chapter->lessons)
            ->concat($looseLessons)
            ->values();

        $lessonIds = $allLessons->pluck('id')->map(fn ($id): string => (string) $id)->all();

        $courseProgress = CourseProgress::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->getKey())
            ->first();

        $current = null;

        if ($lesson !== null) {
            if ((string) $lesson->course_id !== (string) $course->getKey() || ! $lesson->is_published) {
                abort(404);
            }

            if ($lesson->chapter_id !== null) {
                $chapter = $lesson->chapter;

                if ($chapter === null || ! $chapter->is_published) {
                    abort(404);
                }
            }

            $current = $allLessons->first(fn (Lesson $item): bool => (string) $item->getKey() === (string) $lesson->getKey());

            if ($current === null) {
                abort(404);
            }
        } else {
            $preferredId = $courseProgress?->last_lesson_id;

            if ($preferredId !== null && in_array((string) $preferredId, $lessonIds, true)) {
                $current = $allLessons->first(fn (Lesson $item): bool => (string) $item->getKey() === (string) $preferredId);
            }

            $current ??= $allLessons->first();
        }

        if ($current !== null && ! $current->isAvailableFor($user) && ! $ownsCourse) {
            abort(403, __('lms_learning.errors.lesson_locked'));
        }

        if ($current !== null) {
            $this->progress->touchLastLesson($user, $course, $current);
        }

        $state = $this->progress->completionState($user, $course);

        $lessonProgressMap = LessonProgress::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->getKey())
            ->get()
            ->keyBy(fn (LessonProgress $item): string => (string) $item->lesson_id);

        $completedMap = [];

        foreach ($allLessons as $item) {
            $id = (string) $item->getKey();
            $completedMap[$id] = ($state['lessons'][$id] ?? false)
                || ($lessonProgressMap->get($id)?->isCompleted() ?? false);
        }

        $lessonProgress = null;
        $bookmark = false;
        $notes = collect();
        $questions = collect();

        if ($current !== null) {
            $lessonProgress = $lessonProgressMap->get((string) $current->getKey());
            $bookmark = Bookmark::query()
                ->where('user_id', $user->getKey())
                ->where('lesson_id', $current->getKey())
                ->exists();

            try {
                $notes = Note::query()
                    ->where('user_id', $user->getKey())
                    ->where('lesson_id', $current->getKey())
                    ->orderByRaw('CASE WHEN timestamp_seconds IS NULL THEN 1 ELSE 0 END, timestamp_seconds ASC')
                    ->orderBy('created_at')
                    ->get();
            } catch (Throwable) {
                $notes = collect();
            }

            try {
                $questions = LessonQuestion::query()
                    ->where('course_id', $course->getKey())
                    ->where('lesson_id', $current->getKey())
                    ->where('status', LessonQuestion::STATUS_PUBLISHED)
                    ->with(['user', 'answers' => fn ($query) => $query->where('status', LessonAnswer::STATUS_PUBLISHED)->with('user')])
                    ->latest()
                    ->limit(10)
                    ->get();
            } catch (Throwable) {
                $questions = collect();
            }
        }

        $currentIndex = $current !== null
            ? $allLessons->search(fn (Lesson $item): bool => (string) $item->getKey() === (string) $current->getKey())
            : false;

        $previous = $currentIndex !== false && $currentIndex > 0 ? $allLessons->get($currentIndex - 1) : null;
        $next = $currentIndex !== false ? $allLessons->get($currentIndex + 1) : null;

        $content = null;

        if ($current !== null) {
            $current->loadMissing(['media', 'chapter.translations', 'quiz', 'assignment', 'liveSession']);
        }

        if ($current !== null && $current->type === Lesson::TYPE_TEXT) {
            $raw = $current->displayContent() ?? '';

            if (class_exists(HtmlSanitizer::class)) {
                try {
                    $content = app(HtmlSanitizer::class)->sanitize($raw);
                } catch (Throwable) {
                    $content = $raw;
                }
            } else {
                $content = strip_tags($raw, '<p><br><strong><em><ul><ol><li><a><h1><h2><h3><h4><blockquote><code><pre>');
            }
        }

        $mediaUrl = $current?->media
            ? lms_route('media.stream', ['media' => $current->media->getKey()])
            : null;

        $videoUrl = $current?->type === Lesson::TYPE_VIDEO
            ? ($mediaUrl ?: $current->video_url)
            : null;

        $audioUrl = $current?->type === Lesson::TYPE_AUDIO
            ? ($mediaUrl ?: $current->video_url)
            : null;

        $pdfUrl = $current?->type === Lesson::TYPE_PDF
            ? ($mediaUrl ?: $current->external_url)
            : null;

        $quiz = null;
        $assignment = null;
        $liveSession = null;

        if ($current !== null) {
            if ($current->type === Lesson::TYPE_QUIZ) {
                $quiz = $current->quiz ?? Quiz::query()->where('lesson_id', $current->getKey())->first();
            } elseif ($current->type === Lesson::TYPE_ASSIGNMENT) {
                $assignment = $current->assignment ?? Assignment::query()->where('lesson_id', $current->getKey())->first();
            } elseif ($current->type === Lesson::TYPE_LIVE) {
                $liveSession = $current->liveSession ?? LiveSession::query()->where('lesson_id', $current->getKey())->first();
            }
        }

        $qaIndexUrl = LearningLinks::route('student.qa.index', array_filter([
            'course' => (string) $course->getKey(),
            'lesson' => $current !== null ? (string) $current->getKey() : null,
        ]));

        return view('frontend.student.learn.show', [
            'title' => $current !== null ? $current->displayTitle() : $course->displayName(),
            'course' => $course,
            'current' => $current,
            'chapters' => $chapters,
            'looseLessons' => $looseLessons,
            'allLessons' => $allLessons,
            'completedMap' => $completedMap,
            'state' => $state,
            'lessonProgress' => $lessonProgress,
            'bookmark' => $bookmark,
            'notes' => $notes,
            'questions' => $questions,
            'previous' => $previous,
            'next' => $next,
            'content' => $content,
            'videoUrl' => $videoUrl,
            'audioUrl' => $audioUrl,
            'pdfUrl' => $pdfUrl,
            'quiz' => $quiz,
            'assignment' => $assignment,
            'liveSession' => $liveSession,
            'resumeSeconds' => (int) ($lessonProgress?->progress_seconds ?? 0),
            'durationSeconds' => (int) ($current?->duration_seconds ?? $current?->media?->duration_seconds ?? 0),
            'threshold' => $current !== null ? $this->progress->thresholdFor($current) : 90,
            'qaIndexUrl' => $qaIndexUrl,
            'ownsCourse' => $ownsCourse,
            'singleCourse' => true,
        ]);
    }

    public function progress(Request $request, Lesson $lesson): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $this->access->isEnrolled($user, $lesson->course_id)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('lms_learning.errors.not_enrolled')], 403);
            }

            abort(403, __('lms_learning.errors.not_enrolled'));
        }

        $data = $request->validate([
            'current_time' => ['nullable', 'numeric', 'min:0'],
            'progress_seconds' => ['nullable', 'numeric', 'min:0'],
            'duration' => ['nullable', 'numeric', 'min:0'],
            'duration_seconds' => ['nullable', 'numeric', 'min:0'],
            'percent' => ['nullable', 'numeric', 'between:0,100'],
            'completed' => ['nullable', 'boolean'],
        ]);

        try {
            $record = $this->progress->record($user, $lesson, $data);
        } catch (LmsException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        $courseProgress = CourseProgress::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $lesson->course_id)
            ->first();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'lesson' => [
                    'id' => (string) $record->lesson_id,
                    'status' => $record->status,
                    'progress_seconds' => (int) $record->progress_seconds,
                    'percent' => (float) $record->percent,
                    'completed' => $record->isCompleted(),
                ],
                'course' => [
                    'percent' => (float) ($courseProgress?->progress_percent ?? 0),
                    'completed' => $courseProgress?->completed_at !== null,
                ],
            ]);
        }

        return back()->with('success', __('lms_learning.messages.progress_saved'));
    }
}
