<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp notifications to buyers
    |--------------------------------------------------------------------------
    |
    | "log" writes every message to the log instead of sending it, so a fresh
    | install shows what buyers would get without any account. "none" turns
    | notifications off, "fonnte" sends them through https://fonnte.com.
    |
    */

    'driver' => env('WHATSAPP_DRIVER', 'log'),

    // Order statuses that send the buyer a message. "expired" is left out
    // on purpose: most abandoned checkouts do not want a follow up.
    'notify' => ['pending', 'paid', 'completed', 'failed', 'refunded'],

    'drivers' => [

        'fonnte' => [
            'base_url' => env('FONNTE_BASE_URL', 'https://api.fonnte.com'),
            'token' => env('FONNTE_TOKEN'),
        ],

    ],

    'timeout' => (int) env('WHATSAPP_HTTP_TIMEOUT', 10),

];
