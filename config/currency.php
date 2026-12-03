<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Display currency
    |--------------------------------------------------------------------------
    |
    | Prices on EcoHost are stored and billed in INR. This setting only
    | controls how prices are DISPLAYED to visitors who pick USD.
    |
    | 'usd_inr_rate' is an INDICATIVE conversion rate, not a live rate
    | and not a billing rate. Set ECOHOST_USD_INR_RATE in .env to the
    | rate you want displayed, and update it when it drifts. The
    | selector partial labels the USD price as indicative.
    |
    */

    'default' => env('ECOHOST_CURRENCY', 'INR'),

    'supported' => ['INR', 'USD'],

    'usd_inr_rate' => (float) env('ECOHOST_USD_INR_RATE', 88),
];
