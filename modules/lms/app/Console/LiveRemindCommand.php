<?php

namespace Modules\Lms\Console;

use Illuminate\Console\Command;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\Learning\LearningLinks;
use Modules\Lms\Services\NotificationService;
use Throwable;

/**
 * Sends a live.upcoming notification to students enrolled in sessions that
 * start within the configured reminder window.
 *
 * Register this command in LmsServiceProvider::$commands and schedule it
 * (for example every five minutes) from configureSchedules().
 */
class LiveRemindCommand extends Command
{
    protected $signature = 'lms:live-remind {--minutes=30 : Reminder window in minutes}';

    protected $description = 'Notify enrolled students about live sessions starting soon';

    public function handle(NotificationService $notifications): int
    {
        $window = max(1, (int) $this->option('minutes'));
        $now = now();
        $until = $now->copy()->addMinutes($window);
        $sent = 0;

        $sessions = LiveSession::query()
            ->whereIn('status', [LiveSession::STATUS_SCHEDULED, LiveSession::STATUS_LIVE])
            ->whereBetween('starts_at', [$now, $until])
            ->with(['course.translations'])
            ->orderBy('starts_at')
            ->get();

        foreach ($sessions as $session) {
            $url = LearningLinks::route('student.live.show', ['session' => $session->getKey()]);
            $courseName = $session->course?->displayName() ?? '';

            $userIds = Enrollment::query()
                ->where('course_id', $session->course_id)
                ->whereIn('status', [Enrollment::STATUS_ACTIVE, Enrollment::STATUS_COMPLETED])
                ->whereNull('revoked_at')
                ->orderBy('granted_at')
                ->pluck('user_id')
                ->map(fn ($id): string => (string) $id)
                ->unique()
                ->values();

            foreach ($userIds as $userId) {
                $alreadySent = $url !== null && UserNotification::query()
                    ->where('user_id', $userId)
                    ->where('event', 'live.upcoming')
                    ->where('url', $url)
                    ->exists();

                if ($alreadySent) {
                    continue;
                }

                try {
                    $notifications->send(
                        $userId,
                        'live.upcoming',
                        [
                            'title' => (string) $session->title,
                            'time' => $session->starts_at?->format('Y-m-d H:i') ?? '',
                            'course' => $courseName,
                        ],
                        $url,
                        null,
                        null,
                        true
                    );
                    $sent++;
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        }

        $this->info("Sent {$sent} live session reminder(s).");

        return self::SUCCESS;
    }
}
