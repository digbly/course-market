<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Services\Engagement\AccountService;

class NotificationController extends Controller
{
    public function index(Request $request, AccountService $accounts): View
    {
        $user = $request->user();
        $userId = (string) $user->getKey();

        $unreadOnly = $request->boolean('unread')
            || $request->query('filter') === 'unread'
            || $request->query('status') === 'unread';

        $notifications = UserNotification::query()
            ->where('user_id', $userId)
            ->when($unreadOnly, fn ($query) => $query->whereNull('read_at'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $unreadCount = UserNotification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();

        $preferences = $accounts->notificationPreferences($userId);

        return view('frontend.student.notifications.index', [
            'title' => __('lms_engagement.notifications.title'),
            'notifications' => $notifications,
            'unreadOnly' => $unreadOnly,
            'unreadCount' => $unreadCount,
            'groups' => $preferences['groups'],
            'groupLabels' => $preferences['labels'],
        ]);
    }

    public function markRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $userId = (string) $user->getKey();

        if ($request->boolean('all')) {
            UserNotification::query()
                ->where('user_id', $userId)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        } else {
            $id = $request->input('id', $request->input('notification_id', $request->input('notification')));

            if (! is_string($id) || $id === '') {
                throw ValidationException::withMessages([
                    'id' => __('lms_engagement.notifications.select_notification'),
                ]);
            }

            $notification = UserNotification::query()
                ->where('user_id', $userId)
                ->whereKey($id)
                ->firstOrFail();

            if ($notification->read_at === null) {
                $notification->forceFill(['read_at' => now()])->save();
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => UserNotification::query()->where('user_id', $userId)->whereNull('read_at')->count(),
            ]);
        }

        return back()->with('success', __('lms_engagement.notifications.marked_read'));
    }

    public function markSingle(Request $request, UserNotification $notification): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if ((string) $notification->user_id !== (string) $user->getKey()) {
            abort(404);
        }

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', __('lms_engagement.notifications.marked_read'));
    }

    public function updatePreferences(Request $request, AccountService $accounts): RedirectResponse|JsonResponse
    {
        $request->validate([
            'groups' => ['nullable', 'array'],
        ]);

        $user = $request->user();
        $userId = (string) $user->getKey();

        /** @var array<string, array<string, mixed>> $groups */
        $groups = (array) $request->input('groups', []);

        $accounts->updateNotificationPreferences($userId, $groups);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'preferences' => $accounts->notificationPreferences($userId)['groups'],
            ]);
        }

        return back()->with('success', __('lms_engagement.notifications.preferences_updated'));
    }
}
