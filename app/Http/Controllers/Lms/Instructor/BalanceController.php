<?php

namespace App\Http\Controllers\Lms\Instructor;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Wallet;
use Modules\Lms\Services\PayoutService;
use Modules\Lms\Services\WalletService;

class BalanceController extends Controller
{
    public function index(Request $request, WalletService $wallets, PayoutService $payouts): View
    {
        $userId = (string) $request->user()->getAuthIdentifier();
        $wallet = $wallets->walletFor($userId, Wallet::KIND_INSTRUCTOR);

        $entries = $wallet->ledgerEntries()->latest()->paginate(20);

        return view('frontend.instructor.balance.index', [
            'title' => __('lms_commerce.instructor.balance.title'),
            'wallet' => $wallet,
            'entries' => $entries,
            'minPayout' => $payouts->minimumMinor(),
        ]);
    }
}
