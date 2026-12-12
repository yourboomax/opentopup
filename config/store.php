<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Brand
    |--------------------------------------------------------------------------
    |
    | The one place to rename the store. These values seed the "settings"
    | table on install. After that the admin panel (Settings page) wins, so
    | a store owner can rebrand without touching code or redeploying.
    |
    */

    'brand' => [
        'name' => env('APP_NAME', 'OpenTopup'),
        'tagline' => env('STORE_TAGLINE', 'Top up games, pulsa and e-wallets in seconds'),
        'primary_color' => env('STORE_PRIMARY_COLOR', '#2563eb'),
        'accent_color' => env('STORE_ACCENT_COLOR', '#f97316'),
        'support_email' => env('STORE_SUPPORT_EMAIL', 'support@example.com'),
        'support_whatsapp' => env('STORE_SUPPORT_WHATSAPP', '6281234567890'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Orders
    |--------------------------------------------------------------------------
    */

    'invoice_prefix' => env('STORE_INVOICE_PREFIX', 'OT'),

    // Unpaid orders are expired after this many minutes so stock and
    // gateway references do not pile up.
    'order_expiry_minutes' => (int) env('STORE_ORDER_EXPIRY_MINUTES', 60),

    // Manual transfers get Rp 1 up to this much on top, so every unpaid
    // order waits for a different amount. 0 turns it off. Each payment
    // method can opt out in the admin.
    'unique_code_max' => (int) env('STORE_UNIQUE_CODE_MAX', 999),

    'currency' => 'IDR',

    'locales' => ['id', 'en'],

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | Shows a "Simulate payment" button on invoices paid with the manual
    | driver, so the whole flow can be tried without a real gateway. Anyone
    | can press that button, so this must stay off in production.
    |
    */

    'demo_mode' => (bool) env('STORE_DEMO_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Order updates to the buyer
    |--------------------------------------------------------------------------
    |
    | Sent by email (MAIL_* in .env, any SMTP server works) and, when turned
    | on in config/whatsapp.php, by WhatsApp. "expired" is left out on
    | purpose: most abandoned checkouts do not want a follow up.
    |
    */

    'order_updates' => [
        'statuses' => ['pending', 'paid', 'completed', 'failed', 'refunded'],
        'mail' => (bool) env('ORDER_MAIL', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | First admin
    |--------------------------------------------------------------------------
    |
    | The account "php artisan db:seed" creates. Without a password a local
    | install gets the well known "password" and production gets a random
    | one that the seeder prints once, so a live server never keeps the
    | login that is written in the README.
    |
    */

    'admin' => [
        'email' => env('STORE_ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('STORE_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Showcase
    |--------------------------------------------------------------------------
    |
    | Extra home page sections for the public demo: "clone this repo" and
    | the partner who supplies the demo catalog. Leave off on your own store.
    |
    */

    'showcase' => [
        'enabled' => (bool) env('STORE_SHOWCASE', false),
        'repository_url' => env('STORE_REPOSITORY_URL'),
        'partner' => [
            'name' => 'Omnisaku',
            'url' => 'https://omnisaku.com',
            'api_url' => 'https://omnisaku.com/api-top-up',
            'docs_url' => 'https://omnisaku.com/dokumentasi-api',
            'payment_url' => 'https://omnisaku.com/jasa-website',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate limits (requests per minute, per IP)
    |--------------------------------------------------------------------------
    */

    'rate_limits' => [
        'checkout' => (int) env('STORE_RATE_LIMIT_CHECKOUT', 6),
        'lookup' => (int) env('STORE_RATE_LIMIT_LOOKUP', 10),
        'account_check' => (int) env('STORE_RATE_LIMIT_ACCOUNT_CHECK', 15),
        // Low on purpose, guessing promo codes should be slow.
        'promo' => (int) env('STORE_RATE_LIMIT_PROMO', 10),
        'invoice' => (int) env('STORE_RATE_LIMIT_INVOICE', 60),
        'search' => (int) env('STORE_RATE_LIMIT_SEARCH', 60),
        'webhook' => (int) env('STORE_RATE_LIMIT_WEBHOOK', 120),
    ],

];
