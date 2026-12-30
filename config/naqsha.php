<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Brand
    |--------------------------------------------------------------------------
    */

    'brand' => [
        'name_ar' => env('NAQSHA_BRAND_AR', 'سافيورا'),
        'name_en' => env('NAQSHA_BRAND_EN', 'Saffiora'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Locales
    |--------------------------------------------------------------------------
    |
    | Arabic is the primary language and the default direction is RTL. English
    | is fully supported and switches the whole UI to LTR.
    |
    */

    'default_content_locale' => 'ar',

    'locales' => [
        'ar' => [
            'name' => 'العربية',
            'native' => 'العربية',
            'direction' => 'rtl',
            'flag' => '🇸🇾',
        ],
        'en' => [
            'name' => 'English',
            'native' => 'English',
            'direction' => 'ltr',
            'flag' => '🇬🇧',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    */

    'currency' => [
        'code' => env('NAQSHA_CURRENCY', 'SYP'),
        'symbol_ar' => 'ل.س',
        'symbol_en' => 'SYP',
    ],

    /*
    |--------------------------------------------------------------------------
    | Inventory
    |--------------------------------------------------------------------------
    |
    | Stock is reserved when the order is placed, not when payment is verified,
    | because both payment methods leave a gap between the two. Unverified
    | reservations are released automatically after this many hours.
    |
    */

    'inventory' => [
        'reservation_hours' => (int) env('NAQSHA_RESERVATION_HOURS', 48),
        'block_out_of_stock_sets' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Checkout
    |--------------------------------------------------------------------------
    */

    'checkout' => [
        'max_cans_per_order' => (int) env('NAQSHA_MAX_CANS_PER_ORDER', 20),
        'rate_limit_per_hour' => (int) env('NAQSHA_CHECKOUT_RATE_LIMIT', 5),
        'whatsapp_number' => env('NAQSHA_WHATSAPP_NUMBER'),
        'sham_cash_account' => env('NAQSHA_SHAM_CASH_ACCOUNT'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics
    |--------------------------------------------------------------------------
    */

    'analytics' => [
        'enabled' => (bool) env('NAQSHA_ANALYTICS_ENABLED', true),
        'cache_ttl_minutes' => (int) env('NAQSHA_ANALYTICS_CACHE_TTL', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Legal Pages
    |--------------------------------------------------------------------------
    |
    | Facts printed on the public privacy policy and account deletion pages.
    | Both pages return 404 outside local development until every value here is
    | set, so an unfinished policy can never be published by accident.
    |
    */

    'legal' => [
        'owner_ar' => 'عبد القادر شراباتي',
        'owner_en' => 'Abdulkader Sharabati',
        'address_ar' => 'حلب، سوريا',
        'address_en' => 'Aleppo, Syria',
        'contact_email' => 'info@saffiora.com',
        'order_retention_years' => 5,
        'usage_retention_months' => 12,
        'reply_days' => 30,
        'minimum_age' => 13,
        'updated_on' => '2026-12-30', // YYYY-MM-DD
    ],

    /*
    |--------------------------------------------------------------------------
    | Coming Soon Gate
    |--------------------------------------------------------------------------
    |
    | Enabled automatically in production so visitors see the launch teaser
    | while local development and tests access the full storefront freely.
    | Set NAQSHA_COMING_SOON=false in production when ready to launch.
    |
    */

    'coming_soon' => filter_var(
        env('NAQSHA_COMING_SOON', env('APP_ENV') === 'production'),
        FILTER_VALIDATE_BOOLEAN,
    ),

];
