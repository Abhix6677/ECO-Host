<?php

namespace App\Support;

/**
 * Display-currency helper. All EcoHost prices are stored and billed in
 * INR; this helper only converts them for display.
 *
 * The USD rate is INDICATIVE (config('currency.usd_inr_rate'), default
 * 88, set ECOHOST_USD_INR_RATE in .env). It is not a live exchange
 * rate and must never be presented as a billing rate.
 */
class Currency
{
    public static function supported(): array
    {
        return (array) config('currency.supported', ['INR', 'USD']);
    }

    public static function current(): string
    {
        $currency = (string) session('currency', config('currency.default', 'INR'));

        return in_array($currency, self::supported(), true) ? $currency : 'INR';
    }

    public static function usdInrRate(): float
    {
        $rate = (float) config('currency.usd_inr_rate', 88);

        return $rate > 0 ? $rate : 88.0;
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
