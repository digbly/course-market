<?php

namespace Modules\Lms\Actions\Catalog;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Blog\Http\Controllers\Concerns\SyncsTranslations;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\Chapter;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\MediaAsset;
use Modules\Lms\Models\Quiz;
use RuntimeException;

/**
 * Saves chapters and lessons of a course, validates ownership of every
 * referenced asset and reorders curriculum items.
 */
class SaveCurriculumItem
{
    use SyncsTranslations;

    public function __construct(protected HandleMediaUpload $media) {}

    public function assertCourseOwner(Course $course, User $actor): void
    {
        if ((string) $course->instructor_id !== (string) $actor->getKey()) {
            throw new AuthorizationException(__('lms.errors.forbidden'));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveChapter(Course $course, ?Chapter $chapter, array $data, User $actor): Chapter
    {
        $this->assertCourseOwner($course, $actor);

        if ($chapter !== null && (string) $chapter->course_id !== (string) $course->getKey()) {
            throw ValidationException::withMessages([
                'chapter' => __('lms_catalog.instructor.curriculum.errors.chapter_invalid'),
            ]);
        }

        return DB::transaction(function () use ($course, $chapter, $data): Chapter {
            if ($chapter === null) {
                $max = Chapter::query()->where('course_id', $course->getKey())->max('position');
                $chapter = new Chapter([
                    'course_id' => $course->getKey(),
                    'position' => $max === null ? 0 : ((int) $max + 1),
                ]);
            }

            $chapter->is_published = array_key_exists('is_published', $data)
                ? filter_var($data['is_published'], FILTER_VALIDATE_BOOLEAN)
                : ($chapter->is_published ?? true);
            $chapter->save();

            $rows = [];

            foreach ((array) ($data['translations'] ?? []) as $row) {
                if (! is_array($row) || blank($row['locale'] ?? null) || blank($row['title'] ?? null)) {
                    continue;
                }

                $rows[] = [
                    'locale' => (string) $row['locale'],
                    'title' => trim((string) $row['title']),
                    'description' => filled($row['description'] ?? null) ? (string) $row['description'] : null,
                ];
            }

            if ($rows !== []) {
                $this->syncTranslations($chapter, $rows);
            }

            return $chapter->refresh()->load('translations');
        });
    }

    public function deleteChapter(Chapter $chapter, User $actor): void
    {
        $course = $chapter->course;

        if ($course !== null) {
            $this->assertCourseOwner($course, $actor);
        }

        DB::transaction(function () use ($chapter): void {
            // Detach lessons so they are kept in the course without a chapter.
            Lesson::query()->where('chapter_id', $chapter->getKey())->update(['chapter_id' => null]);
            $chapter->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveLesson(Course $course, ?Lesson $lesson, array $data, User $actor): Lesson
    {
        $this->assertCourseOwner($course, $actor);

        if ($lesson !== null && (string) $lesson->course_id !== (string) $course->getKey()) {
            throw ValidationException::withMessages([
                'lesson' => __('lms_catalog.instructor.curriculum.errors.lesson_invalid'),
            ]);
        }

        $type = (string) ($data['type'] ?? Lesson::TYPE_TEXT);
        $types = [
            Lesson::TYPE_VIDEO, Lesson::TYPE_TEXT, Lesson::TYPE_PDF, Lesson::TYPE_AUDIO,
            Lesson::TYPE_LIVE, Lesson::TYPE_QUIZ, Lesson::TYPE_ASSIGNMENT, Lesson::TYPE_EXTERNAL_LINK,
        ];

        if (! in_array($type, $types, true)) {
            throw ValidationException::withMessages([
                'type' => __('lms.errors.invalid_state'),
            ]);
        }

        $chapterId = filled($data['chapter_id'] ?? null) ? (string) $data['chapter_id'] : null;

        if ($chapterId !== null && ! Chapter::query()->whereKey($chapterId)->where('course_id', $course->getKey())->exists()) {
            throw ValidationException::withMessages([
                'chapter_id' => __('lms_catalog.instructor.curriculum.errors.chapter_invalid'),
            ]);
        }

        $rows = $this->normalizeLessonTranslations((array) ($data['translations'] ?? []));
        $title = $rows[0]['title'] ?? 'Lesson';

        $mediaId = $this->resolveLessonMedia($course, $lesson, $data, $type, $title, $actor);
        $videoUrl = filled($data['video_url'] ?? null) ? trim((string) $data['video_url']) : null;
        $externalUrl = filled($data['external_url'] ?? null) ? trim((string) $data['external_url']) : null;
        $liveSessionId = filled($data['live_session_id'] ?? null) ? (string) $data['live_session_id'] : null;
        $quizId = filled($data['quiz_id'] ?? null) ? (string) $data['quiz_id'] : null;
        $assignmentId = filled($data['assignment_id'] ?? null) ? (string) $data['assignment_id'] : null;

        $errors = [];

        if ($type === Lesson::TYPE_VIDEO && $mediaId === null && blank($videoUrl)) {
            $errors['video_url'] = __('lms_catalog.instructor.curriculum.errors.missing_video');
        }

        if ($type === Lesson::TYPE_AUDIO && $mediaId === null) {
            $errors['media_file'] = __('lms_catalog.instructor.curriculum.errors.missing_audio');
        }

        if ($type === Lesson::TYPE_PDF && $mediaId === null) {
            $errors['media_file'] = __('lms_catalog.instructor.curriculum.errors.missing_pdf');
        }

        if ($type === Lesson::TYPE_EXTERNAL_LINK && blank($externalUrl)) {
            $errors['external_url'] = __('lms_catalog.instructor.curriculum.errors.missing_external_url');
        }

        if ($type === Lesson::TYPE_TEXT) {
            $hasContent = false;

            foreach ($rows as $row) {
                if (filled($row['content'] ?? null)) {
                    $hasContent = true;
                    break;
                }
            }

            if (! $hasContent) {
                $errors['translations'] = __('lms_catalog.instructor.curriculum.errors.missing_content');
            }
        }

        if ($type === Lesson::TYPE_LIVE && $liveSessionId !== null) {
            $valid = class_exists(LiveSession::class)
                && LiveSession::query()
                    ->whereKey($liveSessionId)
                    ->where('course_id', $course->getKey())
                    ->exists();

            if (! $valid) {
                $errors['live_session_id'] = __('lms_catalog.instructor.curriculum.errors.live_session_invalid');
            }
        }

        if ($type === Lesson::TYPE_QUIZ && $quizId !== null) {
            $valid = class_exists(Quiz::class)
                && Quiz::query()
                    ->whereKey($quizId)
                    ->where('course_id', $course->getKey())
                    ->exists();

            if (! $valid) {
                $errors['quiz_id'] = __('lms_catalog.instructor.curriculum.errors.quiz_invalid');
            }
        }

        if ($type === Lesson::TYPE_ASSIGNMENT && $assignmentId !== null) {
            $valid = class_exists(Assignment::class)
                && Assignment::query()
                    ->whereKey($assignmentId)
                    ->where('course_id', $course->getKey())
                    ->exists();

            if (! $valid) {
                $errors['assignment_id'] = __('lms_catalog.instructor.curriculum.errors.assignment_invalid');
            }
        }

        $unlockAfterId = filled($data['unlock_after_lesson_id'] ?? null) ? (string) $data['unlock_after_lesson_id'] : null;

        if ($unlockAfterId !== null && ! Lesson::query()->whereKey($unlockAfterId)->where('course_id', $course->getKey())->exists()) {
            $errors['unlock_after_lesson_id'] = __('lms_catalog.instructor.curriculum.errors.lesson_invalid');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use (
            $course, $lesson, $data, $type, $chapterId, $rows, $mediaId,
            $videoUrl, $externalUrl, $liveSessionId, $quizId, $assignmentId, $unlockAfterId
        ): Lesson {
            if ($lesson === null) {
                $max = Lesson::query()
                    ->where('course_id', $course->getKey())
                    ->when($chapterId !== null, fn ($query) => $query->where('chapter_id', $chapterId))
                    ->when($chapterId === null, fn ($query) => $query->whereNull('chapter_id'))
                    ->max('position');

                $lesson = new Lesson([
                    'course_id' => $course->getKey(),
                    'position' => $max === null ? 0 : ((int) $max + 1),
                ]);
            }

            $unlockType = (string) ($data['unlock_type'] ?? Lesson::UNLOCK_IMMEDIATE);
            $unlockTypes = [
                Lesson::UNLOCK_IMMEDIATE, Lesson::UNLOCK_DAYS_AFTER, Lesson::UNLOCK_DATE,
                Lesson::UNLOCK_AFTER_PREVIOUS, Lesson::UNLOCK_COMBINED,
            ];

            if (! in_array($unlockType, $unlockTypes, true)) {
                $unlockType = Lesson::UNLOCK_IMMEDIATE;
            }

            $usesDays = in_array($unlockType, [Lesson::UNLOCK_DAYS_AFTER, Lesson::UNLOCK_COMBINED], true);
            $usesDate = in_array($unlockType, [Lesson::UNLOCK_DATE, Lesson::UNLOCK_COMBINED], true);
            $usesAfter = in_array($unlockType, [Lesson::UNLOCK_AFTER_PREVIOUS, Lesson::UNLOCK_COMBINED], true);

            $attachments = array_values(array_filter(
                (array) ($data['attachment_media_ids'] ?? []),
                fn ($value) => is_string($value) && $value !== ''
            ));

            $hasMediaType = in_array($type, [Lesson::TYPE_VIDEO, Lesson::TYPE_AUDIO, Lesson::TYPE_PDF], true);

            $lesson->fill([
                'chapter_id' => $chapterId,
                'type' => $type,
                'is_published' => array_key_exists('is_published', $data)
                    ? filter_var($data['is_published'], FILTER_VALIDATE_BOOLEAN)
                    : ($lesson->is_published ?? true),
                'is_free_preview' => array_key_exists('is_free_preview', $data)
                    ? filter_var($data['is_free_preview'], FILTER_VALIDATE_BOOLEAN)
                    : ($lesson->is_free_preview ?? false),
                'is_required' => array_key_exists('is_required', $data)
                    ? filter_var($data['is_required'], FILTER_VALIDATE_BOOLEAN)
                    : ($lesson->is_required ?? true),
                'unlock_type' => $unlockType,
                'unlock_days' => $usesDays ? max(0, (int) ($data['unlock_days'] ?? 0)) : null,
                'unlock_at' => $usesDate && filled($data['unlock_at'] ?? null) ? Carbon::parse((string) $data['unlock_at']) : null,
                'unlock_after_lesson_id' => $usesAfter ? $unlockAfterId : null,
                'duration_seconds' => max(0, (int) ($data['duration_seconds'] ?? 0)),
                'media_id' => $hasMediaType ? $mediaId : null,
                'thumbnail_media_id' => filled($data['thumbnail_media_id'] ?? null)
                    ? (string) $data['thumbnail_media_id']
                    : ($lesson->thumbnail_media_id ?? null),
                'video_url' => $type === Lesson::TYPE_VIDEO ? $videoUrl : null,
                'external_url' => $type === Lesson::TYPE_EXTERNAL_LINK ? $externalUrl : null,
                'attachment_media_ids' => $attachments !== [] ? $attachments : null,
                'downloadable' => (bool) ($data['downloadable'] ?? $data['is_downloadable'] ?? $lesson->downloadable ?? false),
                'quiz_id' => $type === Lesson::TYPE_QUIZ ? $quizId : null,
                'assignment_id' => $type === Lesson::TYPE_ASSIGNMENT ? $assignmentId : null,
                'live_session_id' => $type === Lesson::TYPE_LIVE ? $liveSessionId : null,
                'settings' => is_array($data['settings'] ?? null) ? $data['settings'] : null,
            ]);

            $lesson->save();

            if ($rows !== []) {
                $this->syncTranslations($lesson, $rows);
            }

            return $lesson->refresh()->load('translations');
        });
    }

    public function deleteLesson(Lesson $lesson, User $actor): void
    {
        $course = $lesson->course;

        if ($course !== null) {
            $this->assertCourseOwner($course, $actor);
        }

        $lesson->delete();
    }

    /**
     * @param  list<string>  $ids
     */
    public function reorderChapters(Course $course, array $ids, User $actor): void
    {
        $this->assertCourseOwner($course, $actor);

        $chapters = Chapter::query()
            ->where('course_id', $course->getKey())
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($ids, $chapters): void {
            foreach (array_values($ids) as $position => $id) {
                $chapter = $chapters->get($id);

                if ($chapter !== null) {
                    $chapter->position = $position;
                    $chapter->save();
                }
            }
        });
    }

    /**
     * @param  list<string>  $ids
     */
    public function reorderLessons(
        Course $course,
        array $ids,
        ?string $chapterId,
        bool $assignChapter,
        User $actor
    ): void {
        $this->assertCourseOwner($course, $actor);

        $lessons = Lesson::query()
            ->where('course_id', $course->getKey())
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        if ($assignChapter) {
            if ($chapterId !== null && ! Chapter::query()->whereKey($chapterId)->where('course_id', $course->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'chapter_id' => __('lms_catalog.instructor.curriculum.errors.chapter_invalid'),
                ]);
            }

            foreach ($ids as $id) {
                $lesson = $lessons->get($id);

                if ($lesson === null) {
                    throw ValidationException::withMessages([
                        'ids' => __('lms_catalog.instructor.curriculum.errors.lesson_invalid'),
                    ]);
                }
            }
        }

        DB::transaction(function () use ($ids, $lessons, $chapterId, $assignChapter): void {
            foreach (array_values($ids) as $position => $id) {
                $lesson = $lessons->get($id);

                if ($lesson === null) {
                    continue;
                }

                $lesson->position = $position;

                if ($assignChapter) {
                    $lesson->chapter_id = $chapterId;
                }

                $lesson->save();
            }
        });
    }

    /**
     * @param  array<int, mixed>  $input
     * @return list<array{locale: string, title: string, description: ?string, content: ?string}>
     */
    protected function normalizeLessonTranslations(array $input): array
    {
        $rows = [];

        foreach ($input as $row) {
            if (! is_array($row) || blank($row['locale'] ?? null) || blank($row['title'] ?? null)) {
                continue;
            }

            $rows[] = [
                'locale' => (string) $row['locale'],
                'title' => trim((string) $row['title']),
                'description' => filled($row['description'] ?? null) ? (string) $row['description'] : null,
                'content' => filled($row['content'] ?? null) ? (string) $row['content'] : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveLessonMedia(
        Course $course,
        ?Lesson $lesson,
        array $data,
        string $type,
        string $title,
        User $actor
    ): ?string {
        $file = $data['media_file'] ?? null;
        $expected = match ($type) {
            Lesson::TYPE_VIDEO => MediaAsset::TYPE_VIDEO,
            Lesson::TYPE_AUDIO => MediaAsset::TYPE_AUDIO,
            Lesson::TYPE_PDF => MediaAsset::TYPE_PDF,
            default => null,
        };

        if ($file instanceof UploadedFile) {
            if ($expected === null) {
                throw ValidationException::withMessages([
                    'media_file' => __('lms_catalog.instructor.curriculum.errors.upload_unsupported'),
                ]);
            }

            $detected = $this->media->detectType($file);

            if ($detected !== $expected) {
                throw ValidationException::withMessages([
                    'media_file' => __('lms_catalog.instructor.curriculum.errors.upload_unsupported'),
                ]);
            }

            if ((int) $file->getSize() > $this->media->maxSizeBytes($expected)) {
                throw ValidationException::withMessages([
                    'media_file' => __('lms_catalog.instructor.curriculum.errors.upload_too_large'),
                ]);
            }

            try {
                $asset = $this->media->storeLms($file, (string) $actor->getKey(), $title, $expected);

                return (string) $asset->getKey();
            } catch (RuntimeException $exception) {
                throw ValidationException::withMessages([
                    'media_file' => $exception->getMessage() === 'too_large'
                        ? __('lms_catalog.instructor.curriculum.errors.upload_too_large')
                        : __('lms_catalog.instructor.curriculum.errors.upload_unsupported'),
                ]);
            }
        }

        $provided = filled($data['media_id'] ?? null) ? (string) $data['media_id'] : null;

        if ($provided !== null) {
            $asset = MediaAsset::query()
                ->whereKey($provided)
                ->where('status', '!=', MediaAsset::STATUS_DELETED)
                ->first();

            if ($asset === null || (string) $asset->owner_id !== (string) $actor->getKey()) {
                throw ValidationException::withMessages([
                    'media_id' => __('lms_catalog.instructor.curriculum.errors.media_not_owned'),
                ]);
            }

            if ($expected !== null && $asset->type !== $expected) {
                throw ValidationException::withMessages([
                    'media_id' => __('lms_catalog.instructor.curriculum.errors.upload_unsupported'),
                ]);
            }

            return (string) $asset->getKey();
        }

        if ($lesson !== null && $lesson->type === $type && filled($lesson->media_id)) {
            return (string) $lesson->media_id;
        }

        return null;
    }
}
