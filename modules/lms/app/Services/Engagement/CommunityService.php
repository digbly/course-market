<?php

namespace Modules\Lms\Services\Engagement;

use Digbly\Core\Auth\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Discussion;
use Modules\Lms\Models\DiscussionReply;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Follow;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\ModerationReport;
use Modules\Lms\Models\Reaction;
use Modules\Lms\Models\Review;
use Modules\Lms\Services\Engagement\Concerns\ResolvesFrontendUrls;
use Modules\Lms\Services\NotificationService;
use Throwable;

/**
 * Community, Q&A, discussion, reaction, follow and moderation operations.
 */
class CommunityService
{
    use ResolvesFrontendUrls;

    /** @var list<string> */
    public const REACTABLE_CLASSES = [
        Discussion::class,
        DiscussionReply::class,
        LessonQuestion::class,
        LessonAnswer::class,
    ];

    /** @var list<string> */
    public const FOLLOWABLE_CLASSES = [
        Discussion::class,
        LessonQuestion::class,
    ];

    /** @var list<string> */
    public const REPORTABLE_CLASSES = [
        Discussion::class,
        DiscussionReply::class,
        LessonQuestion::class,
        LessonAnswer::class,
        Review::class,
    ];

    /** @var array<string, string> */
    public const TYPE_ALIASES = [
        'discussion' => Discussion::class,
        'reply' => DiscussionReply::class,
        'discussion_reply' => DiscussionReply::class,
        'moderation_report' => ModerationReport::class,
        'question' => LessonQuestion::class,
        'lesson_question' => LessonQuestion::class,
        'answer' => LessonAnswer::class,
        'lesson_answer' => LessonAnswer::class,
        'report' => ModerationReport::class,
        'review' => Review::class,
    ];

    public function __construct(
        protected NotificationService $notifications,
        protected ?EnrollmentAccess $enrollmentAccess = null
    ) {
        $this->enrollmentAccess ??= app(EnrollmentAccess::class);
    }

    public function isInstructorForCourse(string $userId, ?string $courseId): bool
    {
        if ($courseId === null || $courseId === '') {
            return false;
        }

        $course = Course::query()->find($courseId);

        if ($course === null) {
            return false;
        }

        if ((string) $course->instructor_id === $userId) {
            return true;
        }

        $isCoInstructor = DB::table('lms_course_instructors')
            ->where('course_id', $courseId)
            ->where('user_id', $userId)
            ->exists();

        if ($isCoInstructor) {
            return true;
        }

        $user = User::query()->find($userId);

        return (bool) ($user?->isSuperAdmin() ?? false);
    }

    public function hasCourseAccess(string $userId, string $courseId): bool
    {
        if ($this->isInstructorForCourse($userId, $courseId)) {
            return true;
        }

        $enrollmentExists = Enrollment::query()
            ->forUserCourse($userId, $courseId)
            ->where(function ($query): void {
                $query->where('status', Enrollment::STATUS_COMPLETED)
                    ->orWhere(function ($query): void {
                        $query->where('status', Enrollment::STATUS_ACTIVE)
                            ->where(function ($query): void {
                                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                            });
                    });
            })
            ->exists();

        if ($enrollmentExists) {
            return true;
        }

        try {
            return $this->enrollmentAccess->hasAccess($userId, $courseId);
        } catch (Throwable) {
            return false;
        }
    }

    public function ensureCourseAccess(string $userId, ?string $courseId): void
    {
        if ($courseId === null || $courseId === '') {
            return;
        }

        if (! $this->hasCourseAccess($userId, $courseId)) {
            throw new AuthorizationException(__('lms_engagement.community.no_access'));
        }
    }

    /**
     * @return list<string>
     */
    public function courseIdsForInstructor(string $userId): array
    {
        $owned = Course::query()
            ->where('instructor_id', $userId)
            ->pluck('id')
            ->all();

        $coInstructed = DB::table('lms_course_instructors')
            ->where('user_id', $userId)
            ->pluck('course_id')
            ->all();

        return array_values(array_unique(array_map('strval', array_merge($owned, $coInstructed))));
    }

    public function ensureInstructorForCourse(string $userId, string $courseId): void
    {
        if (! $this->isInstructorForCourse($userId, $courseId)) {
            throw new AuthorizationException(__('lms_engagement.community.no_access'));
        }
    }

    /**
     * @param  array{title?: string, body?: string}  $data
     */
    public function createDiscussion(string $userId, ?string $courseId, array $data): Discussion
    {
        $title = trim((string) ($data['title'] ?? ''));
        $body = trim((string) ($data['body'] ?? ''));

        if ($title === '') {
            throw ValidationException::withMessages(['title' => __('lms_engagement.community.title_required')]);
        }

        if ($body === '') {
            throw ValidationException::withMessages(['body' => __('lms_engagement.community.body_required')]);
        }

        if ($courseId !== null && $courseId !== '') {
            Course::query()->findOrFail($courseId);
            $this->ensureCourseAccess($userId, $courseId);
        } else {
            $courseId = null;
        }

        return Discussion::query()->create([
            'course_id' => $courseId,
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'is_pinned' => false,
            'is_locked' => false,
            'status' => Discussion::STATUS_PUBLISHED,
        ])->refresh();
    }

    public function replyToDiscussion(
        string $userId,
        Discussion $discussion,
        string $body,
        ?string $parentId = null
    ): DiscussionReply {
        if (! $discussion->isVisible()) {
            abort(404);
        }

        if ($discussion->course_id !== null) {
            $this->ensureCourseAccess($userId, (string) $discussion->course_id);
        }

        if ($discussion->is_locked) {
            throw ValidationException::withMessages([
                'body' => __('lms_engagement.community.discussion_locked'),
            ]);
        }

        $body = trim($body);

        if ($body === '') {
            throw ValidationException::withMessages(['body' => __('lms_engagement.community.body_required')]);
        }

        $parent = null;

        if ($parentId !== null && $parentId !== '') {
            $parent = DiscussionReply::query()
                ->whereKey($parentId)
                ->where('discussion_id', $discussion->getKey())
                ->where('status', DiscussionReply::STATUS_PUBLISHED)
                ->first();

            if ($parent === null) {
                throw ValidationException::withMessages([
                    'parent_id' => __('lms_engagement.community.invalid_parent'),
                ]);
            }
        }

        $reply = DiscussionReply::query()->create([
            'discussion_id' => $discussion->getKey(),
            'parent_id' => $parent?->getKey(),
            'user_id' => $userId,
            'body' => $body,
            'status' => DiscussionReply::STATUS_PUBLISHED,
            'is_instructor' => $this->isInstructorForCourse($userId, $discussion->course_id),
        ])->refresh();

        $author = User::query()->find($userId);
        $authorName = (string) ($author?->name ?? '');
        $url = $this->frontendUrl('student.discussions.show', ['discussion' => $discussion->getKey()]);

        $notified = [$userId => true];

        if ((string) $discussion->user_id !== $userId && ! isset($notified[(string) $discussion->user_id])) {
            $this->notifications->send(
                (string) $discussion->user_id,
                'discussion.reply',
                ['author' => $authorName, 'title' => $discussion->title],
                $url
            );
            $notified[(string) $discussion->user_id] = true;
        }

        if ($parent !== null && (string) $parent->user_id !== $userId && ! isset($notified[(string) $parent->user_id])) {
            $this->notifications->send(
                (string) $parent->user_id,
                'discussion.reply',
                ['author' => $authorName, 'title' => $discussion->title],
                $url
            );
        }

        return $reply;
    }

    public function askQuestion(
        string $userId,
        Course $course,
        Lesson $lesson,
        ?string $title,
        string $body
    ): LessonQuestion {
        if ((string) $lesson->course_id !== (string) $course->getKey()) {
            throw ValidationException::withMessages([
                'lesson_id' => __('lms_engagement.community.lesson_not_in_course'),
            ]);
        }

        $this->ensureCourseAccess($userId, (string) $course->getKey());

        $body = trim($body);

        if ($body === '') {
            throw ValidationException::withMessages(['body' => __('lms_engagement.community.body_required')]);
        }

        $question = LessonQuestion::query()->create([
            'course_id' => $course->getKey(),
            'lesson_id' => $lesson->getKey(),
            'user_id' => $userId,
            'title' => filled($title) ? trim((string) $title) : null,
            'body' => $body,
            'status' => LessonQuestion::STATUS_PUBLISHED,
        ])->refresh();

        $instructorId = $course->instructor_id;

        if ($instructorId && (string) $instructorId !== $userId) {
            $asker = User::query()->find($userId);
            $locale = $this->notifications->recipientLocale((string) $instructorId);
            $titleText = __('lms_engagement.notifications.new_question.title', [
                'course' => $course->displayName(),
            ], $locale);
            $bodyText = __('lms_engagement.notifications.new_question.body', [
                'course' => $course->displayName(),
                'lesson' => $lesson->displayTitle(),
                'author' => (string) ($asker?->name ?? ''),
            ], $locale);

            $url = $this->frontendUrl('student.qa.index', [
                'course' => $course->getKey(),
                'lesson' => $lesson->getKey(),
            ]);

            $this->notifications->send(
                (string) $instructorId,
                'qa.answered',
                [],
                $url,
                $titleText,
                $bodyText
            );
        }

        return $question;
    }

    public function answerQuestion(
        string $userId,
        LessonQuestion $question,
        string $body,
        string $event = 'qa.new_answer'
    ): LessonAnswer {
        if (! $question->isVisible()) {
            abort(404);
        }

        $this->ensureCourseAccess($userId, (string) $question->course_id);

        $body = trim($body);

        if ($body === '') {
            throw ValidationException::withMessages(['body' => __('lms_engagement.community.body_required')]);
        }

        if (! in_array($event, ['qa.new_answer', 'qa.answered'], true)) {
            $event = 'qa.new_answer';
        }

        $answer = LessonAnswer::query()->create([
            'question_id' => $question->getKey(),
            'user_id' => $userId,
            'body' => $body,
            'is_accepted' => false,
            'status' => LessonAnswer::STATUS_PUBLISHED,
        ])->refresh();

        if ((string) $question->user_id !== $userId) {
            $answerer = User::query()->find($userId);
            $courseName = (string) ($question->course?->displayName() ?? '');
            $url = $this->frontendUrl('student.qa.index', [
                'course' => $question->course_id,
                'lesson' => $question->lesson_id,
            ]);

            $this->notifications->send(
                (string) $question->user_id,
                $event,
                [
                    'answerer' => (string) ($answerer?->name ?? ''),
                    'course' => $courseName,
                ],
                $url
            );
        }

        return $answer;
    }

    public function acceptAnswer(string $userId, LessonQuestion $question, LessonAnswer $answer): LessonAnswer
    {
        if ((string) $answer->question_id !== (string) $question->getKey()) {
            throw ValidationException::withMessages([
                'answer' => __('lms_engagement.community.invalid_answer'),
            ]);
        }

        $isQuestionAuthor = (string) $question->user_id === $userId;
        $isInstructor = $this->isInstructorForCourse($userId, (string) $question->course_id);

        if (! $isQuestionAuthor && ! $isInstructor) {
            throw new AuthorizationException(__('lms_engagement.community.cannot_accept'));
        }

        DB::transaction(function () use ($question, $answer): void {
            LessonAnswer::query()
                ->where('question_id', $question->getKey())
                ->whereKeyNot($answer->getKey())
                ->update(['is_accepted' => false]);

            $answer->forceFill(['is_accepted' => true])->save();
            $question->forceFill(['accepted_answer_id' => $answer->getKey()])->save();
        });

        if ((string) $answer->user_id !== $userId) {
            $actor = User::query()->find($userId);
            $courseName = (string) ($question->course?->displayName() ?? '');
            $locale = $this->notifications->recipientLocale((string) $answer->user_id);
            $url = $this->frontendUrl('student.qa.index', [
                'course' => $question->course_id,
                'lesson' => $question->lesson_id,
            ]);

            $this->notifications->send(
                (string) $answer->user_id,
                'qa.answered',
                [],
                $url,
                __('lms_engagement.notifications.answer_accepted.title', ['course' => $courseName], $locale),
                __('lms_engagement.notifications.answer_accepted.body', [
                    'course' => $courseName,
                    'author' => (string) ($actor?->name ?? ''),
                ], $locale)
            );
        }

        return $answer->refresh();
    }

    /**
     * @return array{active: bool, count: int}
     */
    public function toggleReaction(string $userId, string $reactableType, string $reactableId, string $type = 'like'): array
    {
        $class = $this->resolveType($reactableType, self::REACTABLE_CLASSES);

        /** @var Model|null $reactable */
        $reactable = $class::query()->find($reactableId);

        if ($reactable === null) {
            abort(404);
        }

        $this->assertReactableAccess($userId, $reactable);

        if ($type !== Reaction::TYPE_LIKE) {
            throw ValidationException::withMessages(['type' => __('lms_engagement.community.invalid_reaction')]);
        }

        $existing = Reaction::query()
            ->where('user_id', $userId)
            ->where('reactable_type', $class)
            ->where('reactable_id', $reactableId)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $active = false;
        } else {
            Reaction::query()->create([
                'user_id' => $userId,
                'reactable_type' => $class,
                'reactable_id' => $reactableId,
                'type' => $type,
            ]);
            $active = true;
        }

        $count = Reaction::query()
            ->where('reactable_type', $class)
            ->where('reactable_id', $reactableId)
            ->count();

        return ['active' => $active, 'count' => $count];
    }

    /**
     * @return array{following: bool, count: int}
     */
    public function toggleFollow(string $userId, string $followableType, string $followableId): array
    {
        $class = $this->resolveType($followableType, self::FOLLOWABLE_CLASSES);

        /** @var Model|null $followable */
        $followable = $class::query()->find($followableId);

        if ($followable === null) {
            abort(404);
        }

        $this->assertReactableAccess($userId, $followable);

        $existing = Follow::query()
            ->where('user_id', $userId)
            ->where('followable_type', $class)
            ->where('followable_id', $followableId)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $following = false;
        } else {
            Follow::query()->create([
                'user_id' => $userId,
                'followable_type' => $class,
                'followable_id' => $followableId,
            ]);
            $following = true;
        }

        $count = Follow::query()
            ->where('followable_type', $class)
            ->where('followable_id', $followableId)
            ->count();

        return ['following' => $following, 'count' => $count];
    }

    public function report(string $userId, string $reportableType, string $reportableId, string $reason): ModerationReport
    {
        $class = $this->resolveType($reportableType, self::REPORTABLE_CLASSES);

        /** @var Model|null $reportable */
        $reportable = $class::query()->find($reportableId);

        if ($reportable === null) {
            abort(404);
        }

        $this->assertReactableAccess($userId, $reportable);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('lms_engagement.community.reason_required')]);
        }

        $existing = ModerationReport::query()
            ->where('reporter_id', $userId)
            ->where('reportable_type', $class)
            ->where('reportable_id', $reportableId)
            ->where('status', ModerationReport::STATUS_OPEN)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return ModerationReport::query()->create([
            'reporter_id' => $userId,
            'reportable_type' => $class,
            'reportable_id' => $reportableId,
            'reason' => $reason,
            'status' => ModerationReport::STATUS_OPEN,
        ])->refresh();
    }

    /**
     * Apply a moderation action to any moderated engagement target.
     */
    public function moderate(
        string $targetType,
        string $targetId,
        string $action,
        ?string $actorId = null,
        ?string $note = null
    ): Model {
        $class = $this->resolveType($targetType, [
            Discussion::class,
            DiscussionReply::class,
            LessonQuestion::class,
            LessonAnswer::class,
            ModerationReport::class,
        ]);

        /** @var Model|null $target */
        $target = $class::query()->find($targetId);

        if ($target === null) {
            abort(404);
        }

        $action = strtolower(trim($action));

        if ($target instanceof Discussion) {
            match ($action) {
                'hide' => $target->status = Discussion::STATUS_HIDDEN,
                'publish' => $target->status = Discussion::STATUS_PUBLISHED,
                'remove' => $target->status = Discussion::STATUS_REMOVED,
                'pin' => $target->is_pinned = true,
                'unpin' => $target->is_pinned = false,
                'lock' => $target->is_locked = true,
                'unlock' => $target->is_locked = false,
                default => throw ValidationException::withMessages([
                    'action' => __('lms_engagement.community.invalid_action'),
                ]),
            };

            $target->save();

            return $target->refresh();
        }

        if ($target instanceof DiscussionReply || $target instanceof LessonQuestion || $target instanceof LessonAnswer) {
            match ($action) {
                'hide' => $target->status = $target::STATUS_HIDDEN,
                'publish' => $target->status = $target::STATUS_PUBLISHED,
                'remove' => $target->status = $target::STATUS_REMOVED,
                default => throw ValidationException::withMessages([
                    'action' => __('lms_engagement.community.invalid_action'),
                ]),
            };

            $target->save();

            return $target->refresh();
        }

        if ($target instanceof ModerationReport) {
            if ($action === 'resolve' || $action === 'dismiss') {
                $target->status = $action === 'resolve'
                    ? ModerationReport::STATUS_RESOLVED
                    : ModerationReport::STATUS_DISMISSED;
                $target->resolved_by = $actorId;
            } elseif ($action === 'reopen') {
                $target->status = ModerationReport::STATUS_OPEN;
                $target->resolved_by = null;
            } else {
                throw ValidationException::withMessages([
                    'action' => __('lms_engagement.community.invalid_action'),
                ]);
            }

            if ($note !== null) {
                $target->note = trim($note) !== '' ? trim($note) : null;
            }

            $target->save();

            return $target->refresh();
        }

        throw ValidationException::withMessages(['target_type' => __('lms_engagement.community.invalid_type')]);
    }

    protected function assertReactableAccess(string $userId, Model $model): void
    {
        if ($model instanceof Discussion) {
            if (! $model->isVisible()) {
                abort(404);
            }

            if ($model->course_id !== null) {
                $this->ensureCourseAccess($userId, (string) $model->course_id);
            }

            return;
        }

        if ($model instanceof DiscussionReply) {
            $discussion = $model->discussion;

            if ($discussion === null || ! $discussion->isVisible()) {
                abort(404);
            }

            if ($discussion->course_id !== null) {
                $this->ensureCourseAccess($userId, (string) $discussion->course_id);
            }

            return;
        }

        if ($model instanceof LessonQuestion) {
            if (! $model->isVisible()) {
                abort(404);
            }

            $this->ensureCourseAccess($userId, (string) $model->course_id);

            return;
        }

        if ($model instanceof LessonAnswer) {
            $question = $model->question;

            if ($question === null || ! $question->isVisible()) {
                abort(404);
            }

            $this->ensureCourseAccess($userId, (string) $question->course_id);

            return;
        }

        if ($model instanceof Review) {
            return;
        }

        throw ValidationException::withMessages(['type' => __('lms_engagement.community.invalid_type')]);
    }

    /**
     * @param  list<class-string>  $classes
     * @return class-string
     */
    protected function resolveType(string $type, array $classes): string
    {
        $needle = ltrim(trim($type), '\\');
        $lower = strtolower($needle);

        foreach ($classes as $class) {
            if ($class === $needle || strtolower($class) === $lower) {
                return $class;
            }
        }

        if (isset(self::TYPE_ALIASES[$lower]) && in_array(self::TYPE_ALIASES[$lower], $classes, true)) {
            return self::TYPE_ALIASES[$lower];
        }

        throw ValidationException::withMessages(['type' => __('lms_engagement.community.invalid_type')]);
    }
}
