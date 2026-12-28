<?php

namespace Modules\Lms\Services\Admin;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Lms\Models\Currency;
use Modules\Lms\Support\Currency as CurrencySupport;
use Throwable;

/**
 * Helpers for the LMS currency administration section: supported metadata,
 * custom rows, base-currency locking and reference checks.
 */
class CurrencySettings
{
    /**
     * Tables that hold base-currency amounts and therefore lock the base
     * currency once they contain any row.
     *
     * @var list<string>
     */
    public const BASE_LOCK_TABLES = [
        'lms_courses',
        'lms_orders',
        'lms_subscription_plans',
        'lms_bundles',
        'lms_coupons',
    ];

    /**
     * Tables whose currency column references a currency code and prevents
     * deleting that currency row.
     *
     * @var list<string>
     */
    public const CURRENCY_REFERENCE_TABLES = [
        'lms_orders',
        'lms_payments',
        'lms_refunds',
    ];

    public function baseLocked(): bool
    {
        foreach (self::BASE_LOCK_TABLES as $table) {
            try {
                if (Schema::hasTable($table) && DB::table($table)->exists()) {
                    return true;
                }
            } catch (Throwable) {
                // Treat an unavailable table as empty.
            }
        }

        return false;
    }

    /**
     * @return Collection<string, Currency>
     */
    public function rows(): Collection
    {
        try {
            return Currency::query()->get()->keyBy(fn (Currency $currency): string => strtoupper((string) $currency->code));
        } catch (Throwable) {
            return collect();
        }
    }

    /**
     * @return array<string, array{name: string, symbol: string, decimals: int}>
     */
    public function supported(): array
    {
        return CurrencySupport::supported();
    }

    public function isReferenced(string $code): bool
    {
        $code = strtoupper(trim($code));

        if ($code === '') {
            return false;
        }

        foreach (self::CURRENCY_REFERENCE_TABLES as $table) {
            try {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                $column = $table === 'lms_payments' || $table === 'lms_refunds' || $table === 'lms_orders'
                    ? 'currency'
                    : null;

                if ($column !== null && DB::table($table)->where($column, $code)->exists()) {
                    return true;
                }
            } catch (Throwable) {
                // Ignore tables that are not present yet.
            }
        }

        return false;
    }

    public function formatRate(?string $rate): string
    {
        if ($rate === null) {
            return '';
        }

        $rate = trim($rate);

        if ($rate === '') {
            return '';
        }

        if (str_contains($rate, '.')) {
            $rate = rtrim(rtrim($rate, '0'), '.');
        }

        return $rate;
    }
}
