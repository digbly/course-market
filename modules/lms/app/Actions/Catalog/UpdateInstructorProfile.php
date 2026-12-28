<?php

namespace Modules\Lms\Actions\Catalog;

use Digbly\Core\Auth\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\InstructorProfileHistory;
use Modules\Lms\Services\AuditLogger;

/**
 * Updates an approved instructor's own profile, payout details and media.
 */
class UpdateInstructorProfile
{
    public function __construct(
        protected HandleMediaUpload $media,
        protected AuditLogger $audit
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(
        InstructorProfile $profile,
        User $actor,
        array $data,
        ?UploadedFile $avatar = null,
        ?UploadedFile $cover = null
    ): InstructorProfile {
        return DB::transaction(function () use ($profile, $actor, $data, $avatar, $cover): InstructorProfile {
            $displayName = trim((string) ($data['display_name'] ?? $profile->display_name));

            $attributes = [
                'slug' => $this->uniqueSlug($data['slug'] ?? null, $displayName, (string) $profile->getKey()),
                'display_name' => $displayName,
                'headline' => filled($data['headline'] ?? null) ? trim((string) $data['headline']) : null,
                'bio' => filled($data['bio'] ?? null) ? (string) $data['bio'] : null,
                'expertise' => filled($data['expertise'] ?? null) ? (string) $data['expertise'] : null,
                'is_organization' => (bool) ($data['is_organization'] ?? false),
                'organization_name' => (bool) ($data['is_organization'] ?? false)
                    ? (filled($data['organization_name'] ?? null) ? trim((string) $data['organization_name']) : null)
                    : null,
            ];

            if (array_key_exists('social_links', $data)) {
                $links = [];

                foreach (['website', 'linkedin', 'youtube', 'twitter', 'facebook'] as $key) {
                    $value = trim((string) (((array) $data['social_links'])[$key] ?? ''));

                    if ($value !== '') {
                        $links[$key] = $value;
                    }
                }

                $attributes['social_links'] = $links !== [] ? $links : null;
            }

            if (array_key_exists('payment', $data) && is_array($data['payment'])) {
                $payment = $data['payment'];
                $hasValue = filled($payment['bank_name'] ?? null)
                    || filled($payment['account_name'] ?? null)
                    || filled($payment['account_number'] ?? null);

                if ($hasValue) {
                    $attributes['payment_details'] = [
                        'bank_name' => trim((string) ($payment['bank_name'] ?? '')),
                        'account_name' => trim((string) ($payment['account_name'] ?? '')),
                        'account_number' => trim((string) ($payment['account_number'] ?? '')),
                        'notes' => trim((string) ($payment['notes'] ?? '')),
                    ];
                }
            }

            if (array_key_exists('avatar_media_id', $data) && ! $avatar) {
                $attributes['avatar_media_id'] = $data['avatar_media_id'] ?: null;
            }

            if (array_key_exists('cover_media_id', $data) && ! $cover) {
                $attributes['cover_media_id'] = $data['cover_media_id'] ?: null;
            }

            if ($avatar !== null) {
                $item = $this->media->storeCore($avatar, 'Avatar: '.$displayName, (string) $actor->getKey());
                $attributes['avatar_media_id'] = $item->getKey();
            }

            if ($cover !== null) {
                $item = $this->media->storeCore($cover, 'Cover: '.$displayName, (string) $actor->getKey());
                $attributes['cover_media_id'] = $item->getKey();
            }

            $profile->fill($attributes);
            $profile->save();

            $changed = array_keys($profile->getChanges());
            $sensitive = in_array('payment_details', $changed, true);

            InstructorProfileHistory::query()->create([
                'instructor_profile_id' => $profile->getKey(),
                'actor_id' => $actor->getKey(),
                'changes' => [
                    'action' => 'profile_updated',
                    'status' => ['from' => $profile->status, 'to' => $profile->status],
                    'fields' => $changed,
                ],
                'note' => null,
            ]);

            $this->audit->log(
                'instructor.profile.updated',
                $profile,
                null,
                [
                    'fields' => $changed,
                    'sensitive' => $sensitive,
                ],
                (string) $actor->getKey()
            );

            return $profile->refresh();
        });
    }

    protected function uniqueSlug(mixed $inputSlug, string $displayName, string $ignoreId): string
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
            ->whereKeyNot($ignoreId)
            ->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
