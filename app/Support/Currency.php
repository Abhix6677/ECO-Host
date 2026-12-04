<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Display-currency helper. All EcoHost prices are stored and billed in
 * INR; this helper only converts them for display.
 *
 * The USD rate is INDICATIVE (never a billing rate). It is fetched live
 * from a no-key public FX endpoint (open.er-api.com, falling back to
 * frankfurter.app), cached for 6 hours, and falls back to the static
 * config('currency.usd_inr_rate') rate (default 88, set
 * ECOHOST_USD_INR_RATE in .env) whenever the live fetch fails or
 * returns an implausible value. A failed fetch never breaks a page:
 * usdInrRate() always returns a usable rate.
 */
class Currency
{
    /**
     * Live USD->INR rates below 50 or above 150 are implausible for
     * this display and are rejected in favour of the static rate.
     */
    protected const RATE_MIN = 50.0;

    protected const RATE_MAX = 150.0;

    protected const CACHE_KEY = 'ecohost:usd-inr-rate';

    protected const CACHE_TTL_HOURS = 6;

    /**
     * Per-request memo of the resolved rate, so a page that formats
     * many prices only resolves the rate once. Reset in tests with
     * forgetResolvedRate().
     */
    protected static ?float $resolvedRate = null;

    public static function supported(): array
    {
        return (array) config('currency.supported', ['INR', 'USD']);
    }

    public static function current(): string
    {
        $currency = (string) session('currency', config('currency.default', 'INR'));

        return in_array($currency, self::supported(), true) ? $currency : 'INR';
    }

    public static function forgetResolvedRate(): void
    {
        self::$resolvedRate = null;
    }

    public static function usdInrRate(): float
    {
        if (self::$resolvedRate !== null) {
            return self::$resolvedRate;
        }

        $fallback = (float) config('currency.usd_inr_rate', 88);
        $fallback = ($fallback > 0 && $fallback >= self::RATE_MIN && $fallback <= self::RATE_MAX)
            ? $fallback
            : 88.0;

        $rate = $fallback;

        try {
            $cached = Cache::get(self::CACHE_KEY);
            if (is_numeric($cached) && $cached >= self::RATE_MIN && $cached <= self::RATE_MAX) {
                $rate = (float) $cached;
            } else {
                $live = self::fetchLiveUsdInrRate();
                if ($live !== null) {
                    Cache::put(self::CACHE_KEY, $live, now()->addHours(self::CACHE_TTL_HOURS));
                    $rate = $live;
                }
            }
        } catch (\Throwable) {
            // Any cache or HTTP failure: keep the static fallback rate.
            $rate = $fallback;
        }

        self::$resolvedRate = $rate;

        return $rate;
    }

    /**
     * Fetch the live USD->INR rate from a no-key public endpoint.
     * Returns null when every endpoint fails or answers implausibly.
     */
    protected static function fetchLiveUsdInrRate(): ?float
    {
        $endpoints = [
            'https://open.er-api.com/v6/latest/USD',
            'https://api.frankfurter.app/latest?from=USD&to=INR',
        ];

        foreach ($endpoints as $url) {
            try {
                $response = Http::timeout(2)->acceptJson()->get($url);

                if (! $response->successful()) {
                    continue;
                }

                $rate = (float) ($response->json('rates.INR') ?? 0);

                if ($rate >= self::RATE_MIN && $rate <= self::RATE_MAX) {
                    return $rate;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * Convert an INR amount to the display currency.
     */
    public static function convertFromInr(float $inrAmount, ?string $currency = null): float
    {
        $currency ??= self::current();

        if ($currency === 'USD') {
            return $inrAmount / self::usdInrRate();
        }

        return $inrAmount;
    }

    /**
     * Format an INR amount in the display currency, e.g. "₹39" or "$0.44".
     */
    public static function format(float $inrAmount, ?string $currency = null): string
    {
        $currency ??= self::current();

        if ($currency === 'USD') {
            return '$' . number_format($inrAmount / self::usdInrRate(), 2);
        }

        return '₹' . number_format($inrAmount, 0);
    }

    /**
     * Format an INR amount with an explicit per-period suffix,
     * e.g. format(39, 'INR') . '/mo' is done by the caller.
     */
    public static function formatMonthly(float $inrAmount, ?string $currency = null): string
    {
        return self::format($inrAmount, $currency) . '/mo';
    }
}
