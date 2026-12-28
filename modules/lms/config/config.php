<?php

return [
    'name' => 'Lms',

    /*
    |--------------------------------------------------------------------------
    | Base currency & supported currencies
    |--------------------------------------------------------------------------
    |
    | Prices are stored in integer minor units of the base currency. Admins can
    | configure exchange rates and extra currencies from the admin settings
    | screen; these entries are used as defaults and metadata fallbacks.
    |
    */

    'currency' => 'USD',

    'currencies' => [
        'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'decimals' => 2],
        'EUR' => ['name' => 'Euro', 'symbol' => '€', 'decimals' => 2],
        'GBP' => ['name' => 'British Pound', 'symbol' => '£', 'decimals' => 2],
        'AUD' => ['name' => 'Australian Dollar', 'symbol' => 'A$', 'decimals' => 2],
        'CAD' => ['name' => 'Canadian Dollar', 'symbol' => 'C$', 'decimals' => 2],
        'CNY' => ['name' => 'Chinese Yuan', 'symbol' => '¥', 'decimals' => 2],
        'SGD' => ['name' => 'Singapore Dollar', 'symbol' => 'S$', 'decimals' => 2],
        'THB' => ['name' => 'Thai Baht', 'symbol' => '฿', 'decimals' => 2],
        'IDR' => ['name' => 'Indonesian Rupiah', 'symbol' => 'Rp', 'decimals' => 2],
        'MYR' => ['name' => 'Malaysian Ringgit', 'symbol' => 'RM', 'decimals' => 2],
        'PHP' => ['name' => 'Philippine Peso', 'symbol' => '₱', 'decimals' => 2],
        'INR' => ['name' => 'Indian Rupee', 'symbol' => '₹', 'decimals' => 2],
        'JPY' => ['name' => 'Japanese Yen', 'symbol' => '¥', 'decimals' => 0],
        'KRW' => ['name' => 'South Korean Won', 'symbol' => '₩', 'decimals' => 0],
        'VND' => ['name' => 'Vietnamese Dong', 'symbol' => '₫', 'decimals' => 0],
    ],

    'currency_symbols' => [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'AUD' => 'A$',
        'CAD' => 'C$',
        'CNY' => '¥',
        'SGD' => 'S$',
        'THB' => '฿',
        'IDR' => 'Rp',
        'MYR' => 'RM',
        'PHP' => '₱',
        'INR' => '₹',
        'JPY' => '¥',
        'KRW' => '₩',
        'VND' => '₫',
    ],

    /*
    |--------------------------------------------------------------------------
    | Marketplace defaults
    |--------------------------------------------------------------------------
    */

    'commission' => [
        'rate' => 20,
        'fixed' => 0,
        'affiliate_rate' => 10,
        'affiliate_cookie_days' => 30,
        'payout_hold_days' => 7,
        'min_payout' => 5000,
        'refund_window_days' => 30,
    ],

    'media' => [
        'max_video_mb' => 2048,
        'max_document_mb' => 100,
        'max_audio_mb' => 512,
        'max_image_mb' => 20,
    ],

    'pagination' => [
        'courses' => 12,
        'instructors' => 12,
        'blog' => 9,
    ],
];
