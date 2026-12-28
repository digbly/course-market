<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\PayoutService;

class PayoutController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        $filters = [
            'status' => in_array($request->query('status'), PayoutRequest::STATUSES, true) ? (string) $request->query('status') : null,
            'search' => trim((string) $request->query('search')),
        ];

        $payouts = PayoutRequest::query()
            ->with(['user', 'wallet'])
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user
                ->where('name', 'like', "%{$filters['search']}%")
                ->orWhere('email', 'like', "%{$filters['search']}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $totals = PayoutRequest::query()
            ->whereIn('status', [PayoutRequest::STATUS_REQUESTED, PayoutRequest::STATUS_UNDER_REVIEW, PayoutRequest::STATUS_APPROVED, PayoutRequest::STATUS_PROCESSING])
            ->selectRaw('COALESCE(SUM(amount), 0) as pending')
            ->first();

        return view('lms::admin.payouts.index', [
            'title' => __('lms_commerce.admin.payouts.title'),
            'payouts' => $payouts,
            'filters' => $filters,
            'pendingTotal' => (int) ($totals->pending ?? 0),
        ]);
    }

    public function show(Request $request, PayoutRequest $payout): View
    {
        $payout->load(['user', 'wallet', 'histories.actor']);

        return view('lms::admin.payouts.show', [
            'title' => __('lms_commerce.admin.payouts.heading', ['number' => $payout->reference()]),
            'payout' => $payout,
            'canUpdate' => $this->allows($request, Permission::PayoutsUpdate->value),
            'transitions' => PayoutService::TRANSITIONS[$payout->status] ?? [],
        ]);
    }

    public function update(Request $request, PayoutRequest $payout, PayoutService $payouts): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', 'max:50'],
            'action' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:2000'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $raw = (string) ($data['status'] ?? $data['action'] ?? '');
        $map = [
            'review' => PayoutRequest::STATUS_UNDER_REVIEW,
            'under_review' => PayoutRequest::STATUS_UNDER_REVIEW,
            'approve' => PayoutRequest::STATUS_APPROVED,
            'approved' => PayoutRequest::STATUS_APPROVED,
            'processing' => PayoutRequest::STATUS_PROCESSING,
            'process' => PayoutRequest::STATUS_PROCESSING,
            'paid' => PayoutRequest::STATUS_PAID,
            'pay' => PayoutRequest::STATUS_PAID,
            'reject' => PayoutRequest::STATUS_REJECTED,
            'rejected' => PayoutRequest::STATUS_REJECTED,
            'fail' => PayoutRequest::STATUS_FAILED,
            'failed' => PayoutRequest::STATUS_FAILED,
            'cancel' => PayoutRequest::STATUS_CANCELLED,
            'cancelled' => PayoutRequest::STATUS_CANCELLED,
        ];

        $target = $map[strtolower(trim($raw))] ?? null;

        if ($target === null) {
            return back()->with('error', __('lms_commerce.errors.status_transition'));
        }

        try {
            $payouts->transition(
                $payout,
                $target,
                (string) $request->user()?->getAuthIdentifier(),
                $data['note'] ?? $data['admin_note'] ?? null
            );
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('lms_commerce.notices.updated'));
    }
}
