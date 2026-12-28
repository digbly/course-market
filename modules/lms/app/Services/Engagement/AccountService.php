<?php

namespace Modules\Lms\Services\Engagement;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Models\Language;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Models\LoginHistory;
use Modules\Lms\Models\NotificationPreference;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Models\UserPreference;
use Throwable;

/**
 * Account, profile, security and notification preference helpers for the
 * student portal.
 */
class AccountService
{
    public function preferenceFor(User|string $user): UserPreference
    {
        $userId = $user instanceof User ? (string) $user->getKey() : $user;

        return UserPreference::query()->firstOrCreate(
            ['user_id' => $userId],
            [
                'timezone' => 'UTC',
                'locale' => app()->getLocale(),
                'marketing_opt_out' => false,
            ]
        );
    }

    /**
     * Update the core user identity and portal preferences.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null): User
    {
        $user->fill([
            'name' => trim((string) ($data['name'] ?? $user->name)),
        ]);

        if (array_key_exists('email', $data) && filled($data['email'])) {
            $user->email = trim((string) $data['email']);
        }

        $user->save();

        $preference = $this->preferenceFor($user);
        $preference->fill([
            'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
            'locale' => filled($data['locale'] ?? null) ? (string) $data['locale'] : null,
            'timezone' => filled($data['timezone'] ?? null) ? (string) $data['timezone'] : 'UTC',
            'marketing_opt_out' => (bool) ($data['marketing_opt_out'] ?? false),
        ])->save();

        if ($avatar !== null) {
            $user->addMedia($avatar)->toMediaCollection('avatar');
        }

        return $user->refresh();
    }

    /**
     * Change the account password after verifying the current one.
     */
    public function updatePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('lms_engagement.security.current_password_invalid'),
            ]);
        }

        $user->forceFill(['password' => $newPassword]);
        $user->save();
    }

    /**
     * @return list<string>
     */
    public function availableLocales(): array
    {
        $locales = [];

        try {
            if (Schema::hasTable('languages')) {
                $locales = Language::query()->pluck('code')->filter()->values()->all();
            }
        } catch (Throwable) {
            $locales = [];
        }

        $locales = array_values(array_unique(array_filter(array_map('strval', $locales))));

        if ($locales === []) {
            $locales = ['en', 'vi'];
        }

        return $locales;
    }

    /**
     * @return list<string>
     */
    public function timezones(): array
    {
        $identifiers = \DateTimeZone::listIdentifiers();

        if (! in_array('UTC', $identifiers, true)) {
            array_unshift($identifiers, 'UTC');
        }

        return $identifiers;
    }

    /**
     * @return array{groups: array<string, array{in_app: bool, email: bool}>, labels: array<string, string>}
     */
    public function notificationPreferences(string $userId): array
    {
        $rows = NotificationPreference::query()
            ->where('user_id', $userId)
            ->get()
            ->keyBy('group');

        $groups = [];
        $labels = [];

        foreach (UserNotification::groups() as $group) {
            $row = $rows->get($group);
            $groups[$group] = [
                'in_app' => (bool) ($row?->in_app ?? true),
                'email' => (bool) ($row?->email ?? true),
            ];
            $labels[$group] = __('lms_engagement.notifications.groups.'.$group);
        }

        return ['groups' => $groups, 'labels' => $labels];
    }

    /**
     * @param  array<string, array{in_app?: mixed, email?: mixed}>  $groups
     */
    public function updateNotificationPreferences(string $userId, array $groups): void
    {
        foreach (UserNotification::groups() as $group) {
            if (! array_key_exists($group, $groups)) {
                continue;
            }

            $input = is_array($groups[$group]) ? $groups[$group] : [];

            NotificationPreference::query()->updateOrCreate(
                ['user_id' => $userId, 'group' => $group],
                [
                    'in_app' => $this->toBoolean($input['in_app'] ?? false),
                    'email' => $this->toBoolean($input['email'] ?? false),
                ]
            );
        }
    }

    /**
     * @return Collection<int, LoginHistory>
     */
    public function loginHistory(string $userId, int $limit = 20)
    {
        return LoginHistory::query()
            ->where('user_id', $userId)
            ->orderByDesc('logged_in_at')
            ->limit($limit)
            ->get();
    }

    protected function toBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
