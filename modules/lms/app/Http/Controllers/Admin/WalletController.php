<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\LedgerEntry;
use Modules\Lms\Models\Wallet;

class WalletController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search')),
            'kind' => in_array($request->query('kind'), Wallet::KINDS, true) ? (string) $request->query('kind') : null,
        ];

        $wallets = Wallet::query()
            ->with('user')
            ->when($filters['search'] !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user
                ->where('name', 'like', "%{$filters['search']}%")
                ->orWhere('email', 'like', "%{$filters['search']}%")))
            ->when($filters['kind'], fn ($query, $kind) => $query->where('kind', $kind))
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        $totals = Wallet::query()
            ->selectRaw('COALESCE(SUM(pending_balance), 0) as pending, COALESCE(SUM(available_balance), 0) as available, COALESCE(SUM(reserved_balance), 0) as reserved, COALESCE(SUM(paid_balance), 0) as paid')
            ->first();

        return view('lms::admin.wallets.index', [
            'title' => __('lms_commerce.admin.wallets.title'),
            'wallets' => $wallets,
            'filters' => $filters,
            'totals' => [
                'pending' => (int) ($totals->pending ?? 0),
                'available' => (int) ($totals->available ?? 0),
                'reserved' => (int) ($totals->reserved ?? 0),
                'paid' => (int) ($totals->paid ?? 0),
            ],
        ]);
    }

    public function show(Wallet $wallet): View
    {
        $wallet->load('user');

        $entries = LedgerEntry::query()
            ->with('actor')
            ->where('wallet_id', $wallet->id)
            ->latest()
            ->paginate(50);

        return view('lms::admin.wallets.show', [
            'title' => __('lms_commerce.admin.wallets.heading', ['name' => $wallet->user?->name ?? $wallet->user_id]),
            'wallet' => $wallet,
            'entries' => $entries,
        ]);
    }
}
