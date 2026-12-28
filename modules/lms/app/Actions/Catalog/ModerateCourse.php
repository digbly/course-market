<?php

namespace Modules\Lms\Actions\Catalog;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Actions\Catalog\Concerns\ResolvesPortalUrls;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\CourseRevision;
use Modules\Lms\Models\CourseStatusHistory;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\NotificationService;

/**
 * Applies admin moderation actions to a course with validated transitions,
 * status history, revision snapshots, notifications and audit logging.
 */
class ModerateCourse
{
    use ResolvesPortalUrls;

    public const ACTION_APPROVE = 'approve';

    public const ACTION_PUBLISH = 'publish';

    public const ACTION_REQUEST_CHANGES = 'request_changes';

    public const ACTION_REJECT = 'reject';

    public const ACTION_SUSPEND = 'suspend';

    public const ACTION_ARCHIVE = 'archive';

    public const ACTION_RESTORE = 'restore';

    public const ACTION_UNDER_REVIEW = 'under_review';

    public const ACTION_NOTE = 'note';

    public const ACTION_FEATURE = 'feature';

    /** @var list<string> */
    public const ACTIONS = [
        self::ACTION_APPROVE,
        self::ACTION_PUBLISH,
        self::ACTION_REQUEST_CHANGES,
        self::ACTION_REJECT,
        self::ACTION_SUSPEND,
        self::ACTION_ARCHIVE,
        self::ACTION_RESTORE,
        self::ACTION_UNDER_REVIEW,
        self::ACTION_NOTE,
        self::ACTION_FEATURE,
    ];

    public function __construct(
        protected NotificationService $notifications,
        protected AuditLogger $audit
    ) {}

    /**
     * @return list<string>
     */
    public function allowedActions(Course $course): array
    {
        $actions = match ($course->status) {
            Course::STATUS_DRAFT => [self::ACTION_ARCHIVE],
            Course::STATUS_SUBMITTED => [
                self::ACTION_APPROVE,
                self::ACTION_UNDER_REVIEW,
                self::ACTION_REQUEST_CHANGES,
                self::ACTION_REJECT,
                self::ACTION_ARCHIVE,
            ],
            Course::STATUS_UNDER_REVIEW => [
                self::ACTION_APPROVE,
                self::ACTION_REQUEST_CHANGES,
                self::ACTION_REJECT,
                self::ACTION_ARCHIVE,
            ],
            Course::STATUS_APPROVED => [
                self::ACTION_PUBLISH,
                self::ACTION_SUSPEND,
                self::ACTION_ARCHIVE,
            ],
            Course::STATUS_PUBLISHED => [
                self::ACTION_SUSPEND,
                self::ACTION_ARCHIVE,
            ],
            Course::STATUS_SUSPENDED => [
                self::ACTION_ARCHIVE,
                self::ACTION_PUBLISH,
            ],
            Course::STATUS_CHANGES_REQUESTED, Course::STATUS_REJECTED => [
                self::ACTION_ARCHIVE,
            ],
            Course::STATUS_ARCHIVED => [
                self::ACTION_RESTORE,
            ],
            default => [],
        };

        $actions[] = self::ACTION_NOTE;
        $actions[] = self::ACTION_FEATURE;

        return array_values(array_unique($actions));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Course $course, string $action, array $data, ?User $actor = null): Course
    {
        $reason = trim((string) ($data['reason'] ?? ''));
        $note = trim((string) ($data['note'] ?? ''));

        if (! in_array($action, $this->allowedActions($course), true)) {
            throw ValidationException::withMessages([
                'action' => __('lms_catalog.admin.courses.errors.invalid_transition'),
            ]);
        }

        if ($action === self::ACTION_REJECT && $reason === '' && $note === '') {
            throw ValidationException::withMessages([
                'reason' => __('lms_catalog.admin.courses.errors.reason_required'),
            ]);
        }

        if ($action === self::ACTION_REQUEST_CHANGES) {
            $message = $note !== '' ? $note : $reason;

            if ($message === '') {
                throw ValidationException::withMessages([
                    'note' => __('lms_catalog.admin.courses.errors.note_required'),
                ]);
            }
        }

        if ($action === self::ACTION_NOTE && $note === '' && $reason === '') {
            throw ValidationException::withMessages([
                'note' => __('lms_catalog.admin.courses.errors.note_required'),
            ]);
        }

        return DB::transaction(function () use ($course, $action, $reason, $note, $actor): Course {
            $from = (string) $course->status;
            $decisionText = $reason !== '' ? $reason : ($note !== '' ? $note : null);

            if ($action === self::ACTION_NOTE) {
                $course->review_notes = $note !== '' ? $note : $reason;
                $course->save();

                $this->audit->log(
                    'course.note',
                    $course,
                    $course->review_notes,
                    ['status' => $from],
                    $actor ? (string) $actor->getKey() : null
                );

                return $course->refresh();
            }

            if ($action === self::ACTION_FEATURE) {
                $course->is_featured = array_key_exists('featured', $data)
                    ? filter_var($data['featured'], FILTER_VALIDATE_BOOLEAN)
                    : ! $course->is_featured;
                $course->save();

                $this->audit->log(
                    'course.feature',
                    $course,
                    null,
                    ['featured' => $course->is_featured],
                    $actor ? (string) $actor->getKey() : null
                );

                return $course->refresh();
            }

            $revisionSummary = null;

            switch ($action) {
                case self::ACTION_APPROVE:
                    $course->status = Course::STATUS_APPROVED;
                    $course->approved_at = now();

                    if ($decisionText !== null) {
                        $course->review_notes = $decisionText;
                    }
                    $revisionSummary = 'Approved';
                    break;

                case self::ACTION_PUBLISH:
                    $course->status = Course::STATUS_PUBLISHED;
                    $course->published_at = $course->published_at ?? now();
                    $revisionSummary = 'Published';
                    break;

                case self::ACTION_REQUEST_CHANGES:
                    $course->status = Course::STATUS_CHANGES_REQUESTED;
                    $course->review_notes = $note !== '' ? $note : $reason;
                    break;

                case self::ACTION_REJECT:
                    $course->status = Course::STATUS_REJECTED;
                    $course->review_notes = $decisionText ?? '';
                    break;

                case self::ACTION_SUSPEND:
                    $course->status = Course::STATUS_SUSPENDED;

                    if ($decisionText !== null) {
                        $course->review_notes = $decisionText;
                    }
                    break;

                case self::ACTION_ARCHIVE:
                    $course->status = Course::STATUS_ARCHIVED;
                    break;

                case self::ACTION_RESTORE:
                    $course->status = Course::STATUS_DRAFT;
                    break;

                case self::ACTION_UNDER_REVIEW:
                    $course->status = Course::STATUS_UNDER_REVIEW;

                    if ($decisionText !== null) {
                        $course->review_notes = $decisionText;
                    }
                    break;
            }

            $course->save();

            CourseStatusHistory::query()->create([
                'course_id' => $course->getKey(),
                'from_status' => $from,
                'to_status' => $course->status,
                'actor_id' => $actor?->getKey(),
                'note' => $action === self::ACTION_REQUEST_CHANGES
                    ? ($note !== '' ? $note : $reason)
                    : $decisionText,
            ]);

            if ($revisionSummary !== null) {
                $this->recordRevision($course, $actor, $revisionSummary);
            }

            $this->audit->log(
                'course.'.$action,
                $course,
                $decisionText,
                ['from' => $from, 'to' => $course->status],
                $actor ? (string) $actor->getKey() : null
            );

            $this->notifyForAction($course, $action, $decisionText);

            return $course->refresh();
        });
    }

    protected function recordRevision(Course $course, ?User $actor, string $summary): void
    {
        $course->load(['translations', 'tags', 'chapters.translations', 'chapters.lessons.translations']);

        $snapshot = [
            'course' => $course->only([
                'id', 'instructor_id', 'category_id', 'status', 'level', 'language',
                'thumbnail_media_id', 'cover_media_id', 'intro_video_url',
                'price', 'compare_at_price', 'sale_price', 'sale_starts_at', 'sale_ends_at',
                'duration_minutes', 'requirements', 'audience', 'objectives',
                'completion_conditions', 'access_duration_days', 'is_featured',
                'submitted_at', 'approved_at', 'published_at', 'review_notes', 'commission_rate',
            ]),
            'translations' => $course->translations->map(fn ($translation) => $translation->only([
                'locale', 'name', 'slug', 'short_description', 'description', 'meta_title', 'meta_description',
            ]))->all(),
            'tags' => $course->tags->pluck('name')->all(),
            'chapters' => $course->chapters->map(fn ($chapter) => [
                'id' => $chapter->getKey(),
                'position' => $chapter->position,
                'is_published' => (bool) $chapter->is_published,
                'translations' => $chapter->translations->map->only(['locale', 'title', 'description'])->all(),
                'lessons' => $chapter->lessons->map(fn ($lesson) => [
                    'id' => $lesson->getKey(),
                    'type' => $lesson->type,
                    'position' => $lesson->position,
                    'is_published' => (bool) $lesson->is_published,
                    'translations' => $lesson->translations->map->only(['locale', 'title', 'description'])->all(),
                ])->all(),
            ])->all(),
        ];

        CourseRevision::query()->create([
            'course_id' => $course->getKey(),
            'actor_id' => $actor?->getKey(),
            'summary' => $summary,
            'snapshot' => $snapshot,
        ]);
    }

    protected function notifyForAction(Course $course, string $action, ?string $reason): void
    {
        $recipient = (string) $course->instructor_id;

        if ($recipient === '') {
            return;
        }

        $replace = [
            'course' => $course->displayName(),
            'reason' => (string) $reason,
            'site' => $this->siteName(),
        ];

        $url = $this->portalUrl('instructor.courses.edit', $course);

        match ($action) {
            self::ACTION_APPROVE => $this->notifications->send($recipient, 'course.approved', $replace, $url),
            self::ACTION_REJECT => $this->notifications->send($recipient, 'course.rejected', $replace, $url),
            self::ACTION_REQUEST_CHANGES => $this->notifications->send($recipient, 'course.changes_requested', $replace, $url),
            default => null,
        };
    }
}
