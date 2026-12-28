<?php

namespace Modules\Lms\Actions\Catalog;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Actions\Catalog\Concerns\ResolvesPortalUrls;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\InstructorProfileHistory;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\NotificationService;

/**
 * Applies an administrator moderation action to an instructor profile.
 */
class ModerateInstructor
{
    use ResolvesPortalUrls;

    public const ACTION_APPROVE = 'approve';

    public const ACTION_REJECT = 'reject';

    public const ACTION_SUSPEND = 'suspend';

    public const ACTION_RESUME = 'resume';

    public const ACTION_UNDER_REVIEW = 'under_review';

    public const ACTION_NOTE = 'note';

    /** @var list<string> */
    public const ACTIONS = [
        self::ACTION_APPROVE,
        self::ACTION_REJECT,
        self::ACTION_SUSPEND,
        self::ACTION_RESUME,
        self::ACTION_UNDER_REVIEW,
        self::ACTION_NOTE,
    ];

    public function __construct(
        protected NotificationService $notifications,
        protected AuditLogger $audit
    ) {}

    /**
     * @return list<string>
     */
    public function allowedActions(InstructorProfile $profile): array
    {
        $actions = match ($profile->status) {
            InstructorProfile::STATUS_SUBMITTED => [self::ACTION_APPROVE, self::ACTION_REJECT, self::ACTION_UNDER_REVIEW],
            InstructorProfile::STATUS_UNDER_REVIEW => [self::ACTION_APPROVE, self::ACTION_REJECT],
            InstructorProfile::STATUS_APPROVED => [self::ACTION_SUSPEND],
            InstructorProfile::STATUS_REJECTED => [self::ACTION_APPROVE],
            InstructorProfile::STATUS_SUSPENDED => [self::ACTION_RESUME],
            default => [],
        };

        $actions[] = self::ACTION_NOTE;

        return array_values(array_unique($actions));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(InstructorProfile $profile, string $action, array $data, ?User $actor = null): InstructorProfile
    {
        $reason = trim((string) ($data['reason'] ?? ''));
        $note = trim((string) ($data['note'] ?? ''));

        if (! in_array($action, $this->allowedActions($profile), true)) {
            throw ValidationException::withMessages([
                'action' => __('lms_catalog.admin.instructors.errors.invalid_transition'),
            ]);
        }

        if ($action === self::ACTION_REJECT && $reason === '' && $note === '') {
            throw ValidationException::withMessages([
                'reason' => __('lms_catalog.admin.instructors.errors.reason_required'),
            ]);
        }

        if ($action === self::ACTION_NOTE && $note === '' && $reason === '') {
            throw ValidationException::withMessages([
                'note' => __('lms_catalog.validation.note_required'),
            ]);
        }

        return DB::transaction(function () use ($profile, $action, $reason, $note, $actor): InstructorProfile {
            $from = (string) $profile->status;
            $decisionText = $reason !== '' ? $reason : ($note !== '' ? $note : null);

            switch ($action) {
                case self::ACTION_APPROVE:
                    $profile->status = InstructorProfile::STATUS_APPROVED;
                    $profile->reviewed_at = now();
                    $profile->approved_at = now();

                    if ($decisionText !== null) {
                        $profile->review_notes = $decisionText;
                    }
                    break;

                case self::ACTION_REJECT:
                    $profile->status = InstructorProfile::STATUS_REJECTED;
                    $profile->reviewed_at = now();
                    $profile->review_notes = $decisionText ?? '';
                    break;

                case self::ACTION_SUSPEND:
                    $profile->status = InstructorProfile::STATUS_SUSPENDED;
                    $profile->reviewed_at = now();

                    if ($decisionText !== null) {
                        $profile->review_notes = $decisionText;
                    }
                    break;

                case self::ACTION_RESUME:
                    $profile->status = InstructorProfile::STATUS_APPROVED;
                    $profile->reviewed_at = now();
                    $profile->approved_at = $profile->approved_at ?? now();

                    if ($decisionText !== null) {
                        $profile->review_notes = $decisionText;
                    }
                    break;

                case self::ACTION_UNDER_REVIEW:
                    $profile->status = InstructorProfile::STATUS_UNDER_REVIEW;

                    if ($decisionText !== null) {
                        $profile->review_notes = $decisionText;
                    }
                    break;

                case self::ACTION_NOTE:
                    $profile->review_notes = $note !== '' ? $note : $reason;
                    break;
            }

            $profile->save();

            $historyAction = match ($action) {
                self::ACTION_APPROVE => 'approved',
                self::ACTION_REJECT => 'rejected',
                self::ACTION_SUSPEND => 'suspended',
                self::ACTION_RESUME => 'resumed',
                self::ACTION_UNDER_REVIEW => 'under_review',
                default => 'note_added',
            };

            InstructorProfileHistory::query()->create([
                'instructor_profile_id' => $profile->getKey(),
                'actor_id' => $actor?->getKey(),
                'changes' => [
                    'action' => $historyAction,
                    'status' => ['from' => $from, 'to' => $profile->status],
                ],
                'note' => $decisionText,
            ]);

            $this->audit->log(
                'instructor.'.$action,
                $profile,
                $decisionText,
                ['from' => $from, 'to' => $profile->status],
                $actor ? (string) $actor->getKey() : null
            );

            $userId = (string) $profile->user_id;

            if ($action === self::ACTION_APPROVE || $action === self::ACTION_RESUME) {
                $this->notifications->send(
                    $userId,
                    'instructor.approved',
                    ['site' => $this->siteName()],
                    $this->portalUrl('instructor.dashboard')
                );
            }

            if ($action === self::ACTION_REJECT) {
                $this->notifications->send(
                    $userId,
                    'instructor.rejected',
                    [
                        'reason' => $decisionText ?? '',
                        'site' => $this->siteName(),
                    ],
                    $this->portalUrl('instructor.apply')
                );
            }

            return $profile->refresh();
        });
    }
}
