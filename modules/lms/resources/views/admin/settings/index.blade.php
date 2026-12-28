@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    @php
        $base = $baseCurrency;
        $selectedBase = old('lms_base_currency', $base);
        $money = fn (int $minor): string => lms_money($minor, $base);
    @endphp

    <x-ui.card class="mb-6 p-5">
        <form method="POST" action="{{ route('admin.lms.settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.settings.general') }}</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.settings.general_hint') }}</p>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <x-ui.input
                    name="lms_commission_rate"
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                    :label="__('lms_admin.settings.commission_rate')"
                    :hint="__('lms_admin.settings.commission_rate_hint')"
                    :value="$settings['lms_commission_rate']"
                />
                <x-ui.input
                    name="lms_commission_fixed"
                    inputmode="decimal"
                    :label="__('lms_admin.settings.commission_fixed', ['currency' => $base])"
                    :hint="__('lms_admin.settings.commission_fixed_hint')"
                    :value="$settings['lms_commission_fixed']"
                />
                <x-ui.input
                    name="lms_payout_hold_days"
                    type="number"
                    min="0"
                    max="365"
                    :label="__('lms_admin.settings.payout_hold_days')"
                    :hint="__('lms_admin.settings.payout_hold_days_hint')"
                    :value="$settings['lms_payout_hold_days']"
                />
                <x-ui.input
                    name="lms_min_payout_amount"
                    inputmode="decimal"
                    :label="__('lms_admin.settings.min_payout_amount', ['currency' => $base])"
                    :hint="__('lms_admin.settings.min_payout_amount_hint')"
                    :value="$settings['lms_min_payout_amount']"
                />
                <x-ui.input
                    name="lms_refund_window_days"
                    type="number"
                    min="0"
                    max="3650"
                    :label="__('lms_admin.settings.refund_window_days')"
                    :hint="__('lms_admin.settings.refund_window_days_hint')"
                    :value="$settings['lms_refund_window_days']"
                />
                <x-ui.input
                    name="lms_affiliate_commission_rate"
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                    :label="__('lms_admin.settings.affiliate_commission_rate')"
                    :hint="__('lms_admin.settings.affiliate_commission_rate_hint')"
                    :value="$settings['lms_affiliate_commission_rate']"
                />
                <x-ui.input
                    name="lms_affiliate_cookie_days"
                    type="number"
                    min="1"
                    max="365"
                    :label="__('lms_admin.settings.affiliate_cookie_days')"
                    :hint="__('lms_admin.settings.affiliate_cookie_days_hint')"
                    :value="$settings['lms_affiliate_cookie_days']"
                />
                <x-ui.input
                    name="lms_subscription_grace_days"
                    type="number"
                    min="0"
                    max="365"
                    :label="__('lms_admin.settings.subscription_grace_days')"
                    :hint="__('lms_admin.settings.subscription_grace_days_hint')"
                    :value="$settings['lms_subscription_grace_days']"
                />
            </div>

            @include('lms::partials.textarea', [
                'name' => 'lms_refund_policy_text',
                'label' => __('lms_admin.settings.refund_policy_text'),
                'value' => old('lms_refund_policy_text', $settings['lms_refund_policy_text']),
                'rows' => 6,
            ])
            <p class="-mt-4 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.settings.refund_policy_text_hint') }}</p>

            <div class="grid gap-3 sm:grid-cols-3">
                <x-ui.checkbox
                    name="lms_affiliate_auto_approve"
                    :label="__('lms_admin.settings.affiliate_auto_approve')"
                    :checked="$settings['lms_affiliate_auto_approve']"
                />
                <x-ui.checkbox
                    name="lms_instructor_auto_approve"
                    :label="__('lms_admin.settings.instructor_auto_approve')"
                    :checked="$settings['lms_instructor_auto_approve']"
                />
                <x-ui.checkbox
                    name="lms_review_require_completion"
                    :label="__('lms_admin.settings.review_require_completion')"
                    :checked="$settings['lms_review_require_completion']"
                />
            </div>

            <div class="border-t border-slate-200 pt-6 dark:border-white/[0.08]">
                @if ($baseLocked)
                    <input type="hidden" name="lms_base_currency" value="{{ $base }}">
                @endif
                <x-ui.select
                    name="lms_base_currency"
                    :label="__('lms_admin.settings.base_currency')"
                    :hint="__('lms_admin.settings.base_currency_hint')"
                    :disabled="$baseLocked"
                >
                    @foreach ($baseOptions ?? $supportedCurrencies as $code => $meta)
                        @php $code = strtoupper((string) $code); @endphp
                        <option value="{{ $code }}" @selected($selectedBase === $code)>{{ $code }} — {{ $meta['name'] ?? $code }}</option>
                    @endforeach
                </x-ui.select>
                @if ($baseLocked)
                    <p class="mt-2 text-xs text-amber-600 dark:text-amber-400">{{ __('lms_admin.settings.base_currency_locked') }}</p>
                @endif
            </div>

            <div class="flex justify-end">
                <x-ui.button type="submit" icon="save">{{ __('lms_admin.settings.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.card class="mb-6 overflow-hidden">
        <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.settings.currencies') }}</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.settings.currencies_hint') }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.settings.rate_hint', ['base' => $base]) }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">{{ __('lms_admin.settings.currency_code') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.settings.currency_name') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.settings.currency_symbol') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('lms_admin.settings.currency_decimals') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.settings.currency_rate', ['base' => $base, 'currency' => '?']) }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.settings.currency_status') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('lms_admin.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @foreach ($supportedCurrencies as $code => $meta)
                        @php
                            $code = strtoupper((string) $code);
                            $isBase = $code === $base;
                            $row = $currencyRows[$code] ?? null;
                            $rateDisplay = $row ? trim((string) ($row->rate ?? '')) : '';
                            if (str_contains($rateDisplay, '.')) {
                                $rateDisplay = rtrim(rtrim($rateDisplay, '0'), '.');
                            }
                            $active = $isBase ? true : (bool) ($row?->is_active ?? false);
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="font-semibold text-slate-900 dark:text-white">{{ $code }}</span>
                                @if ($isBase)
                                    <x-ui.badge variant="indigo" size="sm" class="ml-2">{{ __('lms_admin.settings.base_locked_badge') }}</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $meta['name'] ?? $code }}</td>
                            <td class="px-5 py-3">{{ $meta['symbol'] ?? $code }}</td>
                            <td class="px-5 py-3 text-right">{{ (int) ($meta['decimals'] ?? 2) }}</td>
                            <td class="px-5 py-3">
                                @if ($isBase)
                                    <span class="font-medium">1</span>
                                    <span class="ml-1 text-xs text-slate-500">{{ __('lms_admin.settings.implicit_base') }}</span>
                                @elseif ($row)
                                    {{ $rateDisplay !== '' ? $rateDisplay : '—' }}
                                @else
                                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.settings.builtin_notice') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                @if ($active)
                                    <x-ui.badge variant="emerald" size="sm">{{ __('lms_admin.settings.active_badge') }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="slate" size="sm">{{ __('lms_admin.settings.inactive_badge') }}</x-ui.badge>
                                @endif
                                @if ($row)
                                    <x-ui.badge variant="violet" size="sm">{{ __('lms_admin.settings.custom_badge') }}</x-ui.badge>
                                @elseif (! $isBase)
                                    <x-ui.badge variant="slate" size="sm">{{ __('lms_admin.settings.builtin_badge') }}</x-ui.badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @if (! $isBase && $row)
                                    <div class="inline-flex items-center gap-2">
                                        <a href="#edit-{{ $code }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">{{ __('lms_admin.settings.edit_currency') }}</a>
                                        <form method="POST" action="{{ route('admin.lms.currencies.destroy', $code) }}" onsubmit="return confirm(@js(__('lms_admin.settings.delete_currency_confirm')))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500 dark:text-rose-400">{{ __('lms_admin.settings.delete_currency') }}</button>
                                        </form>
                                    </div>
                                @elseif (! $isBase)
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200/80 px-5 py-3 text-xs text-slate-500 dark:border-white/10 dark:text-slate-400">
            {{ __('lms_admin.settings.override_hint') }}
        </div>
    </x-ui.card>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card id="currency-create" class="p-5">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.settings.add_currency') }}</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.settings.add_currency_hint') }}</p>

            <form method="POST" action="{{ route('admin.lms.currencies.store') }}" class="mt-5 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.input name="code" maxlength="3" :label="__('lms_admin.settings.currency_code')" placeholder="VND" />
                    <x-ui.input name="name" maxlength="100" :label="__('lms_admin.settings.currency_name')" />
                    <x-ui.input name="symbol" maxlength="16" :label="__('lms_admin.settings.currency_symbol')" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="decimals" type="number" min="0" max="4" value="2" :label="__('lms_admin.settings.currency_decimals')" />
                    <x-ui.input name="rate" inputmode="decimal" :label="__('lms_admin.settings.currency_rate', ['base' => $base, 'currency' => '?'])" :hint="'1 '.$base.' = ?'" />
                </div>
                <x-ui.checkbox name="is_active" :label="__('lms_admin.settings.currency_active')" />
                <div class="flex justify-end">
                    <x-ui.button type="submit" size="sm" icon="plus">{{ __('lms_admin.settings.create_currency') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card class="p-5">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.settings.custom_badge') }}</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.settings.currencies_hint') }}</p>

            @if ($currencyRows->isEmpty())
                <div class="mt-5 flex h-28 items-center justify-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-500 dark:border-white/10 dark:text-slate-400">
                    {{ __('lms_admin.settings.no_custom_currencies') }}
                </div>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($currencyRows as $code => $row)
                        @php $isBaseRow = $code === $base; @endphp
                        @if (! $isBaseRow)
                            <details id="edit-{{ $code }}" class="rounded-xl border border-slate-200 dark:border-white/10">
                                <summary class="cursor-pointer px-4 py-3 text-sm font-medium text-slate-800 dark:text-slate-100">
                                    {{ $code }} — {{ $row->name }}
                                </summary>
                                <form method="POST" action="{{ route('admin.lms.currencies.update', $code) }}" class="space-y-4 border-t border-slate-200 p-4 dark:border-white/10">
                                    @csrf
                                    @method('PUT')
                                    <div class="grid gap-4 sm:grid-cols-3">
                                        <x-ui.input name="name" maxlength="100" :label="__('lms_admin.settings.currency_name')" :value="$row->name" />
                                        <x-ui.input name="symbol" maxlength="16" :label="__('lms_admin.settings.currency_symbol')" :value="$row->symbol" />
                                        <x-ui.input name="decimals" type="number" min="0" max="4" :label="__('lms_admin.settings.currency_decimals')" :value="$row->decimals" />
                                    </div>
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <x-ui.input
                                            name="rate"
                                            inputmode="decimal"
                                            :label="__('lms_admin.settings.currency_rate', ['base' => $base, 'currency' => $code])"
                                            :value="$row->rate"
                                        />
                                        <div class="flex items-end pb-3">
                                            <x-ui.checkbox name="is_active" :label="__('lms_admin.settings.currency_active')" :checked="(bool) $row->is_active" :use-old="false" />
                                        </div>
                                    </div>
                                    <div class="flex justify-end">
                                        <x-ui.button type="submit" size="sm" icon="save">{{ __('lms_admin.settings.save_currency') }}</x-ui.button>
                                    </div>
                                </form>
                            </details>
                        @endif
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>
@endsection
