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

];
