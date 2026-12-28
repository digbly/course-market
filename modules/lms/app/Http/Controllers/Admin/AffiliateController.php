<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\Growth\AffiliateUpdateRequest;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\AffiliateConversion;
use Modules\Lms\Services\Growth\AffiliateService;

class AffiliateController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
        ];

        $statuses = [
            Affiliate::STATUS_PENDING,
            Affiliate::STATUS_APPROVED,
            Affiliate::STATUS_REJECTED,
            Affiliate::STATUS_SUSPENDED,
        ];

        $query = Affiliate::query()
            ->with('user')
            ->withCount(['clicks', 'conversions'])
            ->withSum([
                'conversions as earnings_total' => fn (Builder $query) => $query->whereNotIn('status', [
                    AffiliateConversion::STATUS_REJECTED,
                    AffiliateConversion::STATUS_REVERSED,
                ]),
            ], 'commission_amount');

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function (Builder $query) use ($search): void {
                $query->where('referral_code', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $user) use ($search): void {
                        $user->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if (in_array($filters['status'], $statuses, true)) {
            $query->where('status', $filters['status']);
        }

        $affiliates = $query->latest()->paginate(20)->withQueryString();

        return view('lms::admin.affiliates.index', [
            'title' => __('lms_growth.affiliates.title'),
            'affiliates' => $affiliates,
            'filters' => $filters,
            'statuses' => $statuses,
            'abilities' => [
                'view' => $this->allows($request, Permission::AffiliatesView->value),
                'update' => $this->allows($request, Permission::AffiliatesUpdate->value),
            ],
        ]);
    }

    public function update(
        AffiliateUpdateRequest $request,
        Affiliate $affiliate,
        AffiliateService $affiliates
    ): RedirectResponse {
        $action = (string) ($request->validated('action') ?: match ((string) $request->validated('status')) {
            Affiliate::STATUS_APPROVED => $affiliate->status === Affiliate::STATUS_SUSPENDED ? 'resume' : 'approve',
            Affiliate::STATUS_SUSPENDED => 'suspend',
            default => 'reject',
        });

        $affiliates->transition(
            $affiliate,
            $action,
            $request->validated('reason'),
            $request->validated('notes')
        );

        return back()->with('success', __('lms_growth.affiliates.updated'));
    }
}
