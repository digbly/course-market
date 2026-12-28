<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\AuditLog;
use Throwable;

class AuditLogController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        abort_unless($this->allows($request, Permission::AuditLogsView->value), 403);

        $action = trim((string) $request->query('action', ''));
        $user = trim((string) $request->query('user', ''));
        $from = $this->parseDate($request->query('from'));
        $to = $this->parseDate($request->query('to'));

        $query = AuditLog::query()->with('user')->latest('created_at')->latest('id');

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($user !== '') {
            $query->where(function ($query) use ($user): void {
                $query->where('user_id', $user)
                    ->orWhereHas('user', function ($userQuery) use ($user): void {
                        $userQuery->where('name', 'like', '%'.$user.'%')
                            ->orWhere('email', 'like', '%'.$user.'%');
                    });
            });
        }

        if ($from) {
            $query->where('created_at', '>=', $from->copy()->startOfDay());
        }

        if ($to) {
            $query->where('created_at', '<=', $to->copy()->endOfDay());
        }

        $logs = $query->paginate(25)->withQueryString();

        $actions = AuditLog::query()
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->all();

        return view('lms::admin.audit-logs.index', [
            'title' => __('lms_admin.audit.title'),
            'logs' => $logs,
            'actions' => $actions,
            'filters' => [
                'action' => $action,
                'user' => $user,
                'from' => $from?->format('Y-m-d') ?? '',
                'to' => $to?->format('Y-m-d') ?? '',
            ],
        ]);
    }

    protected function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value));
        } catch (Throwable) {
            return null;
        }
    }
}
