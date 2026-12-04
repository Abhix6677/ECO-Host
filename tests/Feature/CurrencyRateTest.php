<?php

namespace Tests\Feature;

use App\Support\Currency;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The USD display rate is fetched live (no-key public FX endpoints,
 * 6-hour cache) with the static config rate as fallback. These tests
 * fake the HTTP layer — no live network is ever used.
 */
class CurrencyRateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Currency::forgetResolvedRate();
        Cache::forget('ecohost:usd-inr-rate');
    }

    public function test_live_rate_from_first_endpoint_is_used(): void
    {
        Http::fake([
            'https://open.er-api.com/*' => Http::response(['rates' => ['INR' => 91.5]], 200),
        ]);

        $this->assertSame(91.5, Currency::usdInrRate());
    }

    public function test_first_endpoint_failing_falls_back_to_second_endpoint(): void
    {
        Http::fake([
            'https://open.er-api.com/*' => Http::response(null, 500),
            'https://api.frankfurter.app/*' => Http::response(['rates' => ['INR' => 90.25]], 200),
        ]);

        $this->assertSame(90.25, Currency::usdInrRate());
    }

    public function test_both_endpoints_failing_uses_static_fallback_rate(): void
    {
        Http::fake(['*' => Http::response(null, 500)]);

        $this->assertSame(88.0, Currency::usdInrRate());
    }

    public function test_implausible_live_rate_is_rejected_in_favour_of_fallback(): void
    {
        Http::fake([
            'https://open.er-api.com/*' => Http::response(['rates' => ['INR' => 999]], 200),
            'https://api.frankfurter.app/*' => Http::response(['rates' => ['INR' => 0.5]], 200),
        ]);

        $this->assertSame(88.0, Currency::usdInrRate());
    }

    public function test_rate_never_throws_and_always_returns_a_usable_value(): void
    {
        Http::fake(['*' => fn () => throw new \RuntimeException('network down')]);

        $rate = Currency::usdInrRate();

        $this->assertIsFloat($rate);
        $this->assertGreaterThan(0, $rate);
    }
}
