<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\CommerceException;
use Modules\Lms\Services\PayoutService;
use Modules\Lms\Services\WalletService;

class PayoutController extends Controller
{
    public function index(Request $request, WalletService $wallets, PayoutService $payouts): View
    {
        $userId = (string) $request->user()->getAuthIdentifier();
        $wallet = $wallets->walletFor($userId, Wallet::KIND_INSTRUCTOR);

        $requests = PayoutRequest::query()
            ->with('histories')
            ->where('user_id', $userId)
            ->latest()
            ->paginate(15);

        return view('frontend.instructor.payouts.index', [
            'title' => __('lms_commerce.instructor.payouts.title'),
            'wallet' => $wallet,
            'payouts' => $requests,
            'minPayout' => $payouts->minimumMinor(),
        ]);
    }

    public function store(Request $request, PayoutService $payouts): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required'],
            'details' => ['nullable'],
        ]);

        $details = null;

        if (is_array($data['details'] ?? null)) {
            $details = $data['details'];
        } elseif (is_string($data['details'] ?? null) && trim($data['details']) !== '') {
            $details = ['details' => trim($data['details'])];
        }

        try {
            $payouts->request($request->user(), (string) $data['amount'], $details);
        } catch (CommerceException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('lms_commerce.notices.payout_requested'));
    }

    public function show(Request $request, PayoutRequest $payout): View
    {
        abort_unless((string) $payout->user_id === (string) $request->user()->getAuthIdentifier(), 403);

        $payout->load(['histories.actor', 'wallet']);

        return view('frontend.instructor.payouts.show', [
            'title' => __('lms_commerce.instructor.payouts.show_title', ['number' => $payout->reference()]),
            'payout' => $payout,
        ]);
    }
}
