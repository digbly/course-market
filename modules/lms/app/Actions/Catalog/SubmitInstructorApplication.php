<?php

namespace Modules\Lms\Actions\Catalog;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Lms\Actions\Catalog\Concerns\ResolvesPortalUrls;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\InstructorProfileHistory;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\NotificationService;

/**
 * Creates or resubmits an instructor application and records the history.
 */
class SubmitInstructorApplication
{
    use ResolvesPortalUrls;

    public function __construct(
        protected NotificationService $notifications,
        protected AuditLogger $audit
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data): InstructorProfile
    {
        return DB::transaction(function () use ($user, $data): InstructorProfile {
            $profile = InstructorProfile::query()->where('user_id', $user->getKey())->first();

            if ($profile !== null && $profile->isApproved()) {
                return $profile;
            }

            $isNew = $profile === null;

            if ($isNew) {
                $profile = new InstructorProfile([
                    'user_id' => $user->getKey(),
                    'status' => InstructorProfile::STATUS_DRAFT,
                ]);
            }

            $fromStatus = (string) ($profile->status ?: InstructorProfile::STATUS_DRAFT);

            $social = $this->normalizeSocialLinks((array) ($data['social_links'] ?? []));
            $payment = $this->normalizePaymentDetails((array) ($data['payment'] ?? []), $profile->payment_details);
            $slug = $this->resolveSlug($data['slug'] ?? null, (string) ($data['display_name'] ?? ''), $profile->getKey());

            $profile->fill([
                'slug' => $slug,
                'display_name' => trim((string) $data['display_name']),
                'headline' => filled($data['headline'] ?? null) ? trim((string) $data['headline']) : null,
                'bio' => filled($data['bio'] ?? null) ? (string) $data['bio'] : null,
                'expertise' => filled($data['expertise'] ?? null) ? (string) $data['expertise'] : null,
                'social_links' => $social !== [] ? $social : null,
                'payment_details' => $payment,
                'is_organization' => (bool) ($data['is_organization'] ?? false),
                'organization_name' => (bool) ($data['is_organization'] ?? false)
                    ? (filled($data['organization_name'] ?? null) ? trim((string) $data['organization_name']) : null)
                    : null,
            ]);

            $autoApprove = filter_var(setting('lms_instructor_auto_approve', '0'), FILTER_VALIDATE_BOOLEAN);

            $profile->status = $autoApprove
                ? InstructorProfile::STATUS_APPROVED
                : InstructorProfile::STATUS_SUBMITTED;
            $profile->submitted_at = now();
            $profile->review_notes = null;
            $profile->reviewed_at = $autoApprove ? now() : null;
            $profile->approved_at = $autoApprove ? now() : null;
            $profile->save();

            $action = $isNew ? 'submitted' : 'resubmitted';

            InstructorProfileHistory::query()->create([
                'instructor_profile_id' => $profile->getKey(),
                'actor_id' => $user->getKey(),
                'changes' => [
                    'action' => $autoApprove ? 'auto_approved' : $action,
                    'status' => ['from' => $fromStatus, 'to' => $profile->status],
                    'fields' => array_keys($profile->getChanges()),
                ],
                'note' => $autoApprove ? __('lms_catalog.admin.instructors.history.auto_approved') : null,
            ]);

            $this->audit->log(
                $autoApprove ? 'instructor.application.auto_approved' : 'instructor.application.'.$action,
                $profile,
                null,
                ['from' => $fromStatus, 'to' => $profile->status],
                (string) $user->getKey()
            );

            $this->notifications->send(
                (string) $user->getKey(),
                'instructor.submitted',
                ['site' => $this->siteName()],
                $this->portalUrl('instructor.apply')
            );

            if ($autoApprove) {
                $this->notifications->send(
                    (string) $user->getKey(),
                    'instructor.approved',
                    ['site' => $this->siteName()],
                    $this->portalUrl('instructor.dashboard')
                );
            }

            return $profile->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    protected function normalizeSocialLinks(array $input): array
    {
        $allowed = ['website', 'linkedin', 'youtube', 'twitter', 'facebook'];
        $links = [];

        foreach ($allowed as $key) {
            $value = trim((string) ($input[$key] ?? ''));

            if ($value !== '') {
                $links[$key] = $value;
            }
        }

        return $links;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>|null
     */
    protected function normalizePaymentDetails(array $input, mixed $existing): ?array
    {
        $existingArray = is_array($existing) ? $existing : [];

        $payment = [
            'bank_name' => trim((string) ($input['bank_name'] ?? '')) ?: trim((string) ($existingArray['bank_name'] ?? '')),
            'account_name' => trim((string) ($input['account_name'] ?? '')) ?: trim((string) ($existingArray['account_name'] ?? '')),
            'account_number' => trim((string) ($input['account_number'] ?? '')) ?: trim((string) ($existingArray['account_number'] ?? '')),
            'notes' => trim((string) ($input['notes'] ?? ($existingArray['notes'] ?? ''))),
        ];

        if ($payment['bank_name'] === '' && $payment['account_name'] === '' && $payment['account_number'] === '') {
            return $existingArray !== [] ? $existingArray : null;
        }

        return $payment;
    }

    public function resolveSlug(mixed $inputSlug, string $displayName, ?string $ignoreId = null): string
    {
        $base = Str::slug((string) $inputSlug);

        if ($base === '') {
            $base = Str::slug($displayName) ?: 'instructor';
        }

        $base = Str::limit($base, 170, '');
        $slug = $base;
        $counter = 2;

        while (InstructorProfile::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
