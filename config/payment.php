<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment gateways
    |--------------------------------------------------------------------------
    |
    | Every payment method in the admin panel points to one of these drivers.
    | "manual" works out of the box (bank transfer, static QRIS, e-wallet
    | transfer confirmed by an admin). The others talk to real gateways and
    | need credentials from your merchant dashboard.
    |
    | Add your own driver: see docs in README.md, "Adding a payment gateway".
    |
    */

    'gateways' => [

        'manual' => [
            'label' => 'Manual transfer',
        ],

        'tripay' => [
            'label' => 'Tripay',
            'sandbox' => (bool) env('TRIPAY_SANDBOX', true),
            'merchant_code' => env('TRIPAY_MERCHANT_CODE'),
            'api_key' => env('TRIPAY_API_KEY'),
            'private_key' => env('TRIPAY_PRIVATE_KEY'),
        ],

        'midtrans' => [
            'label' => 'Midtrans',
            'sandbox' => (bool) env('MIDTRANS_SANDBOX', true),
            'server_key' => env('MIDTRANS_SERVER_KEY'),
        ],

        'duitku' => [
            'label' => 'Duitku',
            'sandbox' => (bool) env('DUITKU_SANDBOX', true),
            'merchant_code' => env('DUITKU_MERCHANT_CODE'),
            'api_key' => env('DUITKU_API_KEY'),
        ],

    ],

    // Seconds to wait for a gateway API before giving up.
    'timeout' => (int) env('PAYMENT_HTTP_TIMEOUT', 15),

];
