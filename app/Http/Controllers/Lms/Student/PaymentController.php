<?php

namespace App\Http\Controllers\Lms\Student;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Models\Payment;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = Payment::query()
            ->with(['order', 'paymentMethod.translations'])
            ->where('user_id', (string) $request->user()->getAuthIdentifier())
            ->latest()
            ->paginate(20);

        return view('frontend.student.payments.index', [
            'title' => __('lms_commerce.payments.title'),
            'payments' => $payments,
        ]);
    }
}
