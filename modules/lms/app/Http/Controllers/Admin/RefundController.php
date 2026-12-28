<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\Refund;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\RefundService;

class RefundController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        $filters = [
            'status' => in_array($request->query('status'), Refund::STATUSES, true) ? (string) $request->query('status') : null,
            'search' => trim((string) $request->query('search')),
        ];

        $refunds = Refund::query()
            ->with(['order', 'user', 'items.orderItem'])
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('reason', 'like', "%{$filters['search']}%")
                ->orWhereHas('order', fn ($order) => $order->where('number', 'like', "%{$filters['search']}%"))
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$filters['search']}%")->orWhere('email', 'like', "%{$filters['search']}%"))))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('lms::admin.refunds.index', [
            'title' => __('lms_commerce.admin.refunds.title'),
            'refunds' => $refunds,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Refund $refund): View
    {
        $refund->load(['order.items', 'order.payments', 'user', 'items.orderItem', 'histories.actor']);

        return view('lms::admin.refunds.show', [
            'title' => __('lms_commerce.admin.refunds.heading', ['number' => $refund->reference()]),
            'refund' => $refund,
            'canUpdate' => $this->allows($request, Permission::RefundsUpdate->value),
            'actions' => $this->availableActions($refund),
        ]);
    }

    public function update(Request $request, Refund $refund, RefundService $refunds): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $raw = (string) ($data['action'] ?? $data['status'] ?? '');
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $note = $data['note'] ?? null;

        $map = [
            'review' => Refund::STATUS_UNDER_REVIEW,
            'under_review' => Refund::STATUS_UNDER_REVIEW,
            'approve' => Refund::STATUS_APPROVED,
            'approved' => Refund::STATUS_APPROVED,
            'reject' => Refund::STATUS_REJECTED,
            'rejected' => Refund::STATUS_REJECTED,
            'process' => Refund::STATUS_PROCESSING,
            'processing' => Refund::STATUS_PROCESSING,
            'retry' => Refund::STATUS_PROCESSING,
        ];

        $target = $map[$raw] ?? null;

        try {
            if ($target === null) {
                return back()->with('error', __('lms_commerce.errors.status_transition'));
            }

            if ($target === Refund::STATUS_PROCESSING) {
                $updated = $refunds->process($refund, $actorId, $note);

                if ($updated->status === Refund::STATUS_FAILED) {
                    return back()->with('error', __('lms_commerce.notices.refund_failed'));
                }

                return back()->with('success', __('lms_commerce.notices.updated'));
            }

            $refunds->transition($refund, $target, $actorId, $note);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('lms_commerce.notices.updated'));
    }

    /**
     * @return list<array{action: string, label: string, variant: string}>
     */
    protected function availableActions(Refund $refund): array
    {
        $actions = [];

        if (in_array($refund->status, [Refund::STATUS_REQUESTED], true)) {
            $actions[] = ['action' => 'review', 'label' => __('lms_commerce.refund_actions.review'), 'variant' => 'secondary'];
        }

        if (in_array($refund->status, [Refund::STATUS_REQUESTED, Refund::STATUS_UNDER_REVIEW], true)) {
            $actions[] = ['action' => 'approve', 'label' => __('lms_commerce.refund_actions.approve'), 'variant' => 'primary'];
        }

        if (in_array($refund->status, [Refund::STATUS_APPROVED, Refund::STATUS_FAILED, Refund::STATUS_PROCESSING], true)) {
            $actions[] = ['action' => 'process', 'label' => __('lms_commerce.refund_actions.process'), 'variant' => 'primary'];
        }

        if (in_array($refund->status, [Refund::STATUS_REQUESTED, Refund::STATUS_UNDER_REVIEW, Refund::STATUS_APPROVED], true)) {
            $actions[] = ['action' => 'reject', 'label' => __('lms_commerce.refund_actions.reject'), 'variant' => 'danger'];
        }

        return $actions;
    }
}
