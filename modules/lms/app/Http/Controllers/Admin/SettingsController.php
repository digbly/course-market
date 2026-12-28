<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\Currency;
use Modules\Lms\Services\Admin\CurrencySettings;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Support\Currency as CurrencySupport;
use Modules\Lms\Support\Money;

class SettingsController extends Controller
{
    use AuthorizesAdmin;

    public function edit(Request $request, CurrencySettings $currencySettings): View
    {
        abort_unless($this->allows($request, Permission::SettingsUpdate->value), 403);

        $base = CurrencySupport::base();
        $minorToMajor = fn (int $minor): string => Money::toDecimal($minor, $base);

        $values = [
            'lms_commission_rate' => (string) Setting::get('lms_commission_rate', '20'),
            'lms_commission_fixed' => $minorToMajor((int) Setting::get('lms_commission_fixed', 0)),
            'lms_payout_hold_days' => (string) (int) Setting::get('lms_payout_hold_days', 7),
            'lms_min_payout_amount' => $minorToMajor((int) Setting::get('lms_min_payout_amount', 5000)),
            'lms_refund_window_days' => (string) (int) Setting::get('lms_refund_window_days', 30),
            'lms_refund_policy_text' => (string) (Setting::get('lms_refund_policy_text', '') ?? ''),
            'lms_affiliate_commission_rate' => (string) Setting::get('lms_affiliate_commission_rate', '10'),
            'lms_affiliate_cookie_days' => (string) (int) Setting::get('lms_affiliate_cookie_days', 30),
            'lms_affiliate_auto_approve' => filter_var(Setting::get('lms_affiliate_auto_approve', '0'), FILTER_VALIDATE_BOOLEAN),
            'lms_instructor_auto_approve' => filter_var(Setting::get('lms_instructor_auto_approve', '0'), FILTER_VALIDATE_BOOLEAN),
            'lms_review_require_completion' => filter_var(Setting::get('lms_review_require_completion', '0'), FILTER_VALIDATE_BOOLEAN),
            'lms_subscription_grace_days' => (string) (int) Setting::get('lms_subscription_grace_days', 3),
        ];

        $supportedCurrencies = $currencySettings->supported();
        $configuredCurrencies = is_array(config('lms.currencies')) ? config('lms.currencies') : [];

        $baseOptions = $configuredCurrencies !== []
            ? array_intersect_key($supportedCurrencies, $configuredCurrencies)
            : $supportedCurrencies;

        return view('lms::admin.settings.index', [
            'title' => __('lms_admin.settings.title'),
            'settings' => $values,
            'baseCurrency' => $base,
            'supportedCurrencies' => $supportedCurrencies,
            'baseOptions' => $baseOptions,
            'currencyRows' => $currencySettings->rows(),
            'baseLocked' => $currencySettings->baseLocked(),
            'baseCurrencyLockedMessage' => __('lms_admin.settings.base_currency_locked'),
        ]);
    }

    public function update(Request $request, CurrencySettings $currencySettings, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::SettingsUpdate->value), 403);

        $currentBase = CurrencySupport::base();
        $requestedBase = $request->filled('lms_base_currency')
            ? strtoupper(trim((string) $request->input('lms_base_currency')))
            : $currentBase;

        $request->merge(['lms_base_currency' => $requestedBase]);

        $moneyPattern = Money::pattern($currentBase);

        $validated = $request->validate([
            'lms_base_currency' => ['required', 'string', 'size:3'],
            'lms_commission_rate' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'lms_commission_fixed' => ['required', 'string', 'regex:'.$moneyPattern],
            'lms_payout_hold_days' => ['required', 'integer', 'min:0', 'max:365'],
            'lms_min_payout_amount' => ['required', 'string', 'regex:'.$moneyPattern],
            'lms_refund_window_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'lms_refund_policy_text' => ['nullable', 'string', 'max:20000'],
            'lms_affiliate_commission_rate' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'lms_affiliate_cookie_days' => ['required', 'integer', 'min:1', 'max:365'],
            'lms_subscription_grace_days' => ['required', 'integer', 'min:0', 'max:365'],
            'lms_affiliate_auto_approve' => ['nullable'],
            'lms_instructor_auto_approve' => ['nullable'],
            'lms_review_require_completion' => ['nullable'],
        ], [
            'lms_commission_rate.regex' => __('lms_admin.errors.commission_rate_invalid'),
            'lms_affiliate_commission_rate.regex' => __('lms_admin.errors.commission_rate_invalid'),
            'lms_commission_fixed.regex' => __('lms_admin.errors.amount_invalid'),
            'lms_min_payout_amount.regex' => __('lms_admin.errors.amount_invalid'),
        ]);

        $base = strtoupper(trim((string) $validated['lms_base_currency']));
        $configuredCurrencies = is_array(config('lms.currencies')) ? config('lms.currencies') : [];
        $baseIsConfigured = $configuredCurrencies === []
            || array_key_exists($base, $configuredCurrencies);

        if (! CurrencySupport::isSupported($base) || ! $baseIsConfigured) {
            throw ValidationException::withMessages([
                'lms_base_currency' => __('lms_admin.errors.currency_invalid'),
            ]);
        }

        $baseChanged = $base !== $currentBase;

        if ($baseChanged && $currencySettings->baseLocked()) {
            throw ValidationException::withMessages([
                'lms_base_currency' => __('lms_admin.settings.base_currency_locked'),
            ]);
        }

        $values = [
            'lms_commission_rate' => trim((string) $validated['lms_commission_rate']),
            'lms_commission_fixed' => (string) Money::toMinor((string) $validated['lms_commission_fixed'], $currentBase),
            'lms_payout_hold_days' => (string) (int) $validated['lms_payout_hold_days'],
            'lms_min_payout_amount' => (string) Money::toMinor((string) $validated['lms_min_payout_amount'], $currentBase),
            'lms_refund_window_days' => (string) (int) $validated['lms_refund_window_days'],
            'lms_refund_policy_text' => (string) ($validated['lms_refund_policy_text'] ?? ''),
            'lms_affiliate_commission_rate' => trim((string) $validated['lms_affiliate_commission_rate']),
            'lms_affiliate_cookie_days' => (string) (int) $validated['lms_affiliate_cookie_days'],
            'lms_affiliate_auto_approve' => $request->boolean('lms_affiliate_auto_approve') ? '1' : '0',
            'lms_instructor_auto_approve' => $request->boolean('lms_instructor_auto_approve') ? '1' : '0',
            'lms_review_require_completion' => $request->boolean('lms_review_require_completion') ? '1' : '0',
            'lms_subscription_grace_days' => (string) (int) $validated['lms_subscription_grace_days'],
        ];

        $changed = [];

        foreach ($values as $key => $newValue) {
            $oldValue = Setting::get($key, '');
            $oldString = is_bool($oldValue) ? ($oldValue ? '1' : '0') : (string) ($oldValue ?? '');

            if ($oldString !== $newValue) {
                $changed[] = $key;
            }
        }

        if ($baseChanged) {
            $changed[] = 'lms_base_currency';
        }

        DB::transaction(function () use ($values, $base, $baseChanged, $changed, $audit): void {
            foreach ($values as $key => $value) {
                Setting::set($key, $value);
            }

            Setting::set('lms_base_currency', $base);

            if ($baseChanged) {
                // Existing rates were relative to the previous base currency.
                Currency::query()->delete();
            }

            // The base currency is implicit with a rate of 1.
            Currency::query()->where('code', $base)->delete();

            $audit->log('settings.update', null, 'LMS settings updated', [
                'changed' => $changed,
                'base_currency' => $base,
            ]);
        });

        return redirect()
            ->route('admin.lms.settings.edit')
            ->with('success', __('lms_admin.notices.settings_updated'));
    }

    public function storeCurrency(Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::SettingsUpdate->value), 403);

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'rate' => trim((string) $request->input('rate', '')),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'regex:/^[A-Z]{3}$/', 'unique:lms_currencies,code'],
            'name' => ['required', 'string', 'max:100'],
            'symbol' => ['required', 'string', 'max:16'],
            'decimals' => ['required', 'integer', 'min:0', 'max:4'],
            'rate' => ['nullable', 'string'],
            'is_active' => ['nullable'],
        ], [
            'code.regex' => __('lms_admin.errors.currency_code_invalid'),
            'code.unique' => __('lms_admin.errors.currency_code_exists'),
        ]);

        $code = (string) $validated['code'];

        if ($code === CurrencySupport::base()) {
            throw ValidationException::withMessages([
                'code' => __('lms_admin.errors.currency_is_base'),
            ]);
        }

        $active = $request->boolean('is_active');
        $rate = trim((string) ($validated['rate'] ?? ''));

        if ($active && $rate === '') {
            throw ValidationException::withMessages([
                'rate' => __('lms_admin.errors.rate_required'),
            ]);
        }

        if ($rate !== '' && ! CurrencySupport::isValidRate($rate)) {
            throw ValidationException::withMessages([
                'rate' => __('lms_admin.errors.rate_invalid'),
            ]);
        }

        $currency = Currency::query()->create([
            'code' => $code,
            'name' => (string) $validated['name'],
            'symbol' => (string) $validated['symbol'],
            'decimals' => (int) $validated['decimals'],
            'rate' => $rate === '' ? null : $rate,
            'is_active' => $active,
        ]);

        $audit->log('currency.create', $currency, 'Currency created', [
            'code' => $currency->code,
            'name' => $currency->name,
            'symbol' => $currency->symbol,
            'decimals' => $currency->decimals,
            'rate' => $currency->rate,
            'is_active' => $currency->is_active,
        ]);

        return redirect()
            ->route('admin.lms.settings.edit')
            ->with('success', __('lms_admin.notices.currency_created'));
    }

    public function updateCurrency(Request $request, string $code, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::SettingsUpdate->value), 403);

        $code = strtoupper(trim($code));

        if ($code === CurrencySupport::base()) {
            throw ValidationException::withMessages([
                'code' => __('lms_admin.errors.currency_is_base'),
            ]);
        }

        $currency = Currency::query()->find($code);

        if (! $currency) {
            return redirect()
                ->route('admin.lms.settings.edit')
                ->with('error', __('lms_admin.errors.currency_not_found'));
        }

        $request->merge(['rate' => trim((string) $request->input('rate', ''))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'symbol' => ['required', 'string', 'max:16'],
            'decimals' => ['required', 'integer', 'min:0', 'max:4'],
            'rate' => ['nullable', 'string'],
            'is_active' => ['nullable'],
        ]);

        $active = $request->boolean('is_active');
        $rate = trim((string) ($validated['rate'] ?? ''));

        if ($active && $rate === '') {
            throw ValidationException::withMessages([
                'rate' => __('lms_admin.errors.rate_required'),
            ]);
        }

        if ($rate !== '' && ! CurrencySupport::isValidRate($rate)) {
            throw ValidationException::withMessages([
                'rate' => __('lms_admin.errors.rate_invalid'),
            ]);
        }

        $currency->update([
            'name' => (string) $validated['name'],
            'symbol' => (string) $validated['symbol'],
            'decimals' => (int) $validated['decimals'],
            'rate' => $rate === '' ? null : $rate,
            'is_active' => $active,
        ]);

        $audit->log('currency.update', $currency, 'Currency updated', [
            'code' => $currency->code,
            'name' => $currency->name,
            'symbol' => $currency->symbol,
            'decimals' => $currency->decimals,
            'rate' => $currency->rate,
            'is_active' => $currency->is_active,
        ]);

        return redirect()
            ->route('admin.lms.settings.edit')
            ->with('success', __('lms_admin.notices.currency_updated'));
    }

    public function destroyCurrency(string $code, Request $request, CurrencySettings $currencySettings, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::SettingsUpdate->value), 403);

        $code = strtoupper(trim($code));

        if ($code === CurrencySupport::base()) {
            return redirect()
                ->route('admin.lms.settings.edit')
                ->with('error', __('lms_admin.errors.currency_is_base'));
        }

        $currency = Currency::query()->find($code);

        if (! $currency) {
            return redirect()
                ->route('admin.lms.settings.edit')
                ->with('error', __('lms_admin.errors.currency_not_found'));
        }

        if ($currencySettings->isReferenced($code)) {
            return redirect()
                ->route('admin.lms.settings.edit')
                ->with('error', __('lms_admin.errors.currency_in_use'));
        }

        $currency->delete();

        $audit->log('currency.delete', $code, 'Currency deleted', [
            'code' => $code,
        ]);

        return redirect()
            ->route('admin.lms.settings.edit')
            ->with('success', __('lms_admin.notices.currency_deleted'));
    }
}
