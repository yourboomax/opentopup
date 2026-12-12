<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp notifications to buyers
    |--------------------------------------------------------------------------
    |
    | Off by default: order updates go out by email (see store.order_updates).
    | Unofficial WhatsApp gateways can get a number banned, so turning this
    | on is the store owner's call. "fonnte" sends through https://fonnte.com,
    | "log" writes the messages to the log, "none" sends nothing. Buyers only
    | get a message when they left a WhatsApp number at checkout.
    |
    */

    'driver' => env('WHATSAPP_DRIVER', 'none'),

    'drivers' => [

        'fonnte' => [
            'base_url' => env('FONNTE_BASE_URL', 'https://api.fonnte.com'),
            'token' => env('FONNTE_TOKEN'),
        ],

    ],

    'timeout' => (int) env('WHATSAPP_HTTP_TIMEOUT', 10),

];
