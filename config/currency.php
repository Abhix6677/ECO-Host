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
    | The USD rate is fetched LIVE (App\Support\Currency::usdInrRate)
    | from a no-key public FX endpoint, cached for 6 hours. The
    | 'usd_inr_rate' value below is only the FALLBACK used when the
    | live fetch fails or returns an implausible value. Set
    | ECOHOST_USD_INR_RATE in .env to the fallback you want displayed,
    | and update it when it drifts. The selector partial labels the
    | USD price as indicative either way: it is a display conversion,
    | never a billing rate.
    |
    */

    'default' => env('ECOHOST_CURRENCY', 'INR'),

    'supported' => ['INR', 'USD'],

    'usd_inr_rate' => (float) env('ECOHOST_USD_INR_RATE', 88),
];
