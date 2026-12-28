<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\UserNotification;
use Modules\Lms\Models\UserPreference;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\NotificationService;

class NotificationController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(
        protected NotificationService $notifications,
        protected AuditLogger $audit
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->allows($request, Permission::NotificationsView->value), 403);

        $search = trim((string) $request->query('q', ''));
        $group = (string) $request->query('group', '');
        $group = in_array($group, UserNotification::groups(), true) ? $group : '';
        $event = trim((string) $request->query('event', ''));
        $read = (string) $request->query('read', '');
        $read = in_array($read, ['read', 'unread'], true) ? $read : '';

        $notifications = UserNotification::query()
            ->with('user')
            ->when($group !== '', fn ($query) => $query->where('group', $group))
            ->when($event !== '', fn ($query) => $query->where('event', $event))
            ->when($read === 'read', fn ($query) => $query->whereNotNull('read_at'))
            ->when($read === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%")
                        ->orWhere('event', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $events = UserNotification::query()
            ->select('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event')
            ->merge(array_keys((array) trans('lms.notifications.events')))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $generatedGroups = [];
        foreach (UserNotification::groups() as $key) {
            $generatedGroups[$key] = __('lms.notifications.groups.'.$key);
        }

        return view('lms::admin.notifications.index', [
            'title' => __('lms_engagement.admin.notifications_title'),
            'notifications' => $notifications,
            'events' => $events,
            'groups' => $generatedGroups,
            'filters' => [
                'q' => $search,
                'group' => $group,
                'event' => $event,
                'read' => $read,
            ],
            'abilities' => [
                'view' => true,
                'create' => $this->allows($request, Permission::NotificationsCreate->value),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless($this->allows($request, Permission::NotificationsCreate->value), 403);

        if (! $request->filled('title') && $request->filled('subject')) {
            $request->merge(['title' => $request->input('subject')]);
        }

        if (! $request->filled('target') && $request->filled('send_to')) {
            $request->merge(['target' => $request->input('send_to')]);
        }

        if (! $request->filled('target') && $request->filled('recipient')) {
            $request->merge(['target' => $request->input('recipient')]);
        }

        if (! $request->filled('user_email') && $request->filled('email')) {
            $request->merge(['user_email' => $request->input('email')]);
        }

        if (! $request->filled('user_email') && $request->filled('recipient_email')) {
            $request->merge(['user_email' => $request->input('recipient_email')]);
        }

        if (! $request->filled('body') && $request->filled('message')) {
            $request->merge(['body' => $request->input('message')]);
        }

        $data = $request->validate([
            'target' => ['nullable', Rule::in(['all', 'user'])],
            'send_to' => ['nullable', Rule::in(['all', 'user'])],
            'user_email' => ['nullable', 'email', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'url' => ['nullable', 'string', 'max:2048'],
        ]);

        $target = (string) ($data['target'] ?? $data['send_to'] ?? (! empty($data['user_email']) ? 'user' : 'all'));
        $title = trim((string) $data['title']);
        $body = filled($data['body'] ?? null) ? trim((string) $data['body']) : $title;
        $url = filled($data['url'] ?? null) ? trim((string) $data['url']) : null;

        $recipients = [];

        if ($target === 'user') {
            $email = mb_strtolower(trim((string) ($data['user_email'] ?? '')));

            if ($email === '') {
                throw ValidationException::withMessages([
                    'user_email' => __('lms_engagement.admin.email_required'),
                ]);
            }

            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user === null) {
                throw ValidationException::withMessages([
                    'user_email' => __('lms_engagement.admin.email_not_found'),
                ]);
            }

            $recipients[] = $user;
        } else {
            User::query()
                ->whereNull('deleted_at')
                ->chunkById(100, function ($users) use (&$recipients): void {
                    foreach ($users as $user) {
                        $recipients[] = $user;
                    }
                });
        }

        $sent = 0;

        foreach ($recipients as $user) {
            $sendEmail = true;

            $preference = UserPreference::query()->where('user_id', $user->getKey())->first();

            if ($preference !== null && $preference->marketing_opt_out) {
                $sendEmail = false;
            }

            $this->notifications->send(
                (string) $user->getKey(),
                'admin.broadcast',
                [],
                $url,
                $title,
                $body,
                $sendEmail
            );

            $sent++;
        }

        $this->audit->log('notification.broadcast', null, __('lms_engagement.admin.broadcast_sent'), [
            'target' => $target,
            'user_email' => $data['user_email'] ?? null,
            'title' => $title,
            'url' => $url,
            'count' => $sent,
        ]);

        $message = __('lms_engagement.admin.broadcast_sent_count', ['count' => $sent]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'sent' => $sent, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}
