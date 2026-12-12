<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fulfillment providers
    |--------------------------------------------------------------------------
    |
    | A provider delivers the product after payment (diamonds, pulsa, PLN
    | token, and so on). Products may pick a provider, otherwise the default
    | below is used. "demo" fakes a successful delivery so the store works
    | without any supplier account.
    |
    */

    'default' => env('FULFILLMENT_PROVIDER', 'demo'),

    'providers' => [

        'demo' => [
            'label' => 'Demo (instant success)',
            // Account numbers ending with this suffix fail on purpose, handy
            // for trying the refund and retry flow.
            'fail_suffix' => '0000',
        ],

        'omnisaku' => [
            'label' => 'Omnisaku',
            'base_url' => env('OMNISAKU_BASE_URL', 'https://omnisaku.com/api/v1'),
            // osk_test_ keys run in Omnisaku's Development mode (no real
            // orders), osk_live_ keys are real. The shared catalog key from
            // their docs can only read products.
            'api_key' => env('OMNISAKU_API_KEY'),
            'webhook_secret' => env('OMNISAKU_WEBHOOK_SECRET'),
        ],

        'digiflazz' => [
            'label' => 'Digiflazz',
            'username' => env('DIGIFLAZZ_USERNAME'),
            'api_key' => env('DIGIFLAZZ_API_KEY'),
            'webhook_secret' => env('DIGIFLAZZ_WEBHOOK_SECRET'),
            // Digiflazz sandbox flag: orders are simulated on their side.
            'testing' => (bool) env('DIGIFLAZZ_TESTING', true),
        ],

    ],

    'timeout' => (int) env('FULFILLMENT_HTTP_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Catalog sync (php artisan omnisaku:sync)
    |--------------------------------------------------------------------------
    |
    | Selling price = supplier price plus markup, rounded up. Social media
    | services are left out, they are priced per 1000 and need a quantity.
    |
    */

    'sync' => [
        'types' => ['game', 'ppob', 'digital'],
        // "hourly", "daily" or "off". With an Omnisaku key the scheduler runs
        // "omnisaku:sync --existing", so prices follow the supplier without
        // adding products on its own. Needs the schedule:run cron entry.
        'schedule' => env('CATALOG_SYNC_SCHEDULE', 'daily'),
        'markup_percent' => (float) env('CATALOG_MARKUP_PERCENT', 5),
        'round_to' => (int) env('CATALOG_ROUND_TO', 100),
        'popular' => [
            'Mobile Legends (Indonesia)', 'Free Fire', 'PUBG Mobile (ID)', 'Genshin Impact (Indonesia)',
            'Valorant', 'Honkai Star Rail', 'Pulsa Telkomsel', 'Token PLN', 'Netflix Premium',
        ],
    ],

];
