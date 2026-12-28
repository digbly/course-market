<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Blog\Http\Controllers\Concerns\SyncsTranslations;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\PaymentMethodRequest;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Payments\PaymentManager;
use Modules\Lms\Services\AuditLogger;

class PaymentMethodController extends Controller
{
    use AuthorizesAdmin, SyncsTranslations;

    public function __construct(
        protected PaymentManager $payments
    ) {}

    public function index(Request $request): View
    {
        return view('lms::admin.payment-methods.index', [
            'title' => __('lms_commerce.admin.payment_methods.title'),
            'methods' => PaymentMethod::query()->with('translations')->orderBy('position')->orderBy('created_at')->paginate(20),
            'payments' => $this->payments,
            'abilities' => [
                'create' => $this->allows($request, Permission::PaymentMethodsCreate->value),
                'update' => $this->allows($request, Permission::PaymentMethodsUpdate->value),
                'delete' => $this->allows($request, Permission::PaymentMethodsDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new PaymentMethod(['driver' => 'stripe', 'is_active' => true, 'position' => 0]));
    }

    public function edit(PaymentMethod $method): View
    {
        return $this->form($method->load('translations'));
    }

    public function store(PaymentMethodRequest $request, AuditLogger $audit): RedirectResponse
    {
        $method = new PaymentMethod;
        $this->persist($method, $request);
        $audit->log('payment_method.created', $method, 'Payment method created', ['driver' => $method->driver]);

        return redirect()
            ->route('admin.lms.payment-methods.edit', $method)
            ->with('success', __('lms_commerce.notices.created'));
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $method, AuditLogger $audit): RedirectResponse
    {
        $this->persist($method, $request);
        $audit->log('payment_method.updated', $method, 'Payment method updated', ['driver' => $method->driver]);

        return redirect()
            ->route('admin.lms.payment-methods.edit', $method)
            ->with('success', __('lms_commerce.notices.updated'));
    }

    public function destroy(PaymentMethod $method, AuditLogger $audit): RedirectResponse
    {
        // Its credentials are still needed to confirm or close these payments.
        $inUse = $method->orders()
            ->where(fn ($query) => $query
                ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_PROCESSING])
                ->orWhereHas('payments', fn ($query) => $query->where('status', Payment::STATUS_PENDING)->where('created_at', '>', now()->subDay())))
            ->exists();

        if ($inUse) {
            return back()->with('error', __('lms_commerce.errors.payment_method_in_use'));
        }

        $id = $method->id;
        $driver = $method->driver;
        $method->delete();

        $audit->log('payment_method.deleted', $id, 'Payment method deleted', ['driver' => $driver]);

        return redirect()
            ->route('admin.lms.payment-methods.index')
            ->with('success', __('lms_commerce.notices.deleted'));
    }

    protected function form(PaymentMethod $method): View
    {
        $gateways = $this->payments->all();

        return view('lms::admin.payment-methods.form', [
            'title' => __('lms_commerce.admin.payment_methods.'.($method->exists ? 'edit' : 'create')),
            'method' => $method,
            // Only a new method can still choose its type.
            'gateways' => $method->exists ? array_intersect_key($gateways, [$method->driver => true]) : $gateways,
            'locales' => Language::formLocales(),
        ]);
    }

    protected function persist(PaymentMethod $method, PaymentMethodRequest $request): void
    {
        DB::transaction(function () use ($method, $request): void {
            $method->fill($request->attributesForModel($method->exists ? $method : null))->save();
            $this->syncTranslations($method, $request->validated('translations'));
        });
    }
}
