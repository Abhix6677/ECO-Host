<?php

namespace Tests;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Paid user: creates a user with an active plan order.
     * P3 gating (2026-12-07) - terminal/website/deploy/cluster
     * routes need an active order or admin.
     */
    protected function createPaidUser(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);

        Order::create([
            'user_id' => $user->id,
            'plan_slug' => 'shared-starter',
            'plan_name' => 'Shared Starter',
            'product' => 'shared',
            'billing_cycle' => 'monthly',
            'amount' => 39,
            'renewal_amount' => 49,
            'status' => Order::STATUS_ACTIVE,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        return $user;
    }
}
