<?php

namespace App\Http\Controllers;

class HostingController extends Controller
{
    /**
     * Resolve one product from config/plans.php and render its page.
     */
    protected function showProduct(string $slug, string $view)
    {
        $product = config("plans.products.{$slug}");

        if (! $product) {
            abort(404);
        }

        $plans = collect($product['plans'] ?? [])
            ->map(fn ($planSlug) => config("plans.plans.{$planSlug}"))
            ->filter()
            ->values()
            ->all();

        return view("hosting.{$view}", compact('product', 'plans'));
    }

    public function shared()
    {
        return $this->showProduct('shared', 'shared');
    }

    public function business()
    {
        return $this->showProduct('business', 'business');
    }

    public function cloud()
    {
        return $this->showProduct('cloud', 'cloud');
    }

    public function vps()
    {
        return $this->showProduct('vps', 'vps');
    }

    public function enterprise()
    {
        return $this->showProduct('enterprise', 'enterprise');
    }

    public function reseller()
    {
        return $this->showProduct('reseller', 'reseller');
    }

    public function dedicated()
    {
        return $this->showProduct('dedicated', 'dedicated');
    }
}
