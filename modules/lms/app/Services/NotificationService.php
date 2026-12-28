<?php

namespace Modules\Lms\Services;

use Digbly\Core\Auth\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Lms\Models\NotificationPreference;
use Modules\Lms\Models\UserNotification;
use Throwable;

/**
 * Creates in-app notifications and sends transactional emails according to the
 * recipient's per-group preferences. Transactional events are always delivered
 * in-app regardless of preferences.
 */
class NotificationService
{
    /** Events that must not be switched off by a user preference. */
    public const MANDATORY_EVENTS = [
        'account.verify_email',
        'account.reset_password',
        'order.paid',
        'refund.status_changed',
        'payout.status_changed',
        'certificate.issued',
        'subscription.renewal_failed',
        'security.login_alert',
    ];

    /** Map an event name to its notification group. */
    public function groupFor(string $event): string
    {
        $prefix = explode('.', $event)[0];

        return match ($prefix) {
            'account', 'security' => UserNotification::GROUP_ACCOUNT,
            'instructor', 'course', 'payout' => UserNotification::GROUP_INSTRUCTOR,
            'order', 'refund', 'payment', 'subscription' => UserNotification::GROUP_COMMERCE,
            'qa', 'discussion', 'review' => UserNotification::GROUP_COMMUNITY,
            'marketing', 'newsletter', 'affiliate' => UserNotification::GROUP_MARKETING,
            'live', 'assignment', 'quiz', 'lesson', 'enrollment', 'certificate' => UserNotification::GROUP_LEARNING,
            default => UserNotification::GROUP_SYSTEM,
        };
    }

    /**
     * Notify a user. Missing translation keys gracefully fall back to the
     * provided title/body or the raw event name.
     *
     * @param  array<string, string|int|float>  $replace
     */
    public function send(
        string $userId,
        string $event,
        array $replace = [],
        ?string $url = null,
        ?string $title = null,
        ?string $body = null,
        bool $sendEmail = true
    ): UserNotification {
        $group = $this->groupFor($event);
        $mandatory = in_array($event, self::MANDATORY_EVENTS, true);

        $user = User::query()->find($userId);

        $locale = $this->recipientLocale($userId);
        $titleKey = 'lms.notifications.events.'.$event.'.title';
        $bodyKey = 'lms.notifications.events.'.$event.'.body';

        $translatedTitle = __($titleKey, $replace, $locale);
        $translatedBody = __($bodyKey, $replace, $locale);

        $resolvedTitle = $title ?: (is_string($translatedTitle) && $translatedTitle !== $titleKey
            ? $translatedTitle
            : __('lms.notifications.fallback_title', ['event' => $event], $locale));

        $resolvedBody = $body ?: (is_string($translatedBody) && $translatedBody !== $bodyKey
            ? $translatedBody
            : null);

        $preferences = $this->preferences($userId, $group);

        $notification = UserNotification::query()->create([
            'user_id' => $userId,
            'group' => $group,
            'event' => $event,
            'title' => $resolvedTitle,
            'body' => $resolvedBody,
            'url' => $url,
        ]);

        if ($sendEmail && $user?->email && ($mandatory || $preferences['email'])) {
            try {
                Mail::raw($resolvedBody ?: $resolvedTitle, function ($message) use ($user, $resolvedTitle): void {
                    $message->to($user->email)->subject($resolvedTitle);
                });
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $notification;
    }

    /**
     * @return array{in_app: bool, email: bool}
     */
    public function preferences(string $userId, string $group): array
    {
        $row = NotificationPreference::query()->where('user_id', $userId)->where('group', $group)->first();

        return [
            'in_app' => $row?->in_app ?? true,
            'email' => $row?->email ?? true,
        ];
    }

    public function recipientLocale(string $userId): string
    {
        $locale = DB::table('lms_user_preferences')
            ->where('user_id', $userId)
            ->value('locale');

        if (is_string($locale) && $locale !== '') {
            return $locale;
        }

        return (string) setting('language', config('app.locale', 'en'));
    }
}
