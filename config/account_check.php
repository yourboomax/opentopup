<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Account checker ("Cek ID")
    |--------------------------------------------------------------------------
    |
    | Looks up the in-game nickname for a user ID before the buyer pays, so a
    | typo is caught before the money moves. "demo" returns a sample nickname,
    | "none" hides the Check ID button. Plug in a real lookup service by
    | adding a checker, see README.md, "Adding an account checker".
    |
    */

    'default' => env('ACCOUNT_CHECKER', 'demo'),

    'checkers' => [
        'none' => [],
        // Uses the Omnisaku API key from config/fulfillment.php.
        'omnisaku' => [],
        'demo' => [
            // IDs ending with this suffix are reported as "not found".
            'missing_suffix' => '0000',
        ],
    ],

];
