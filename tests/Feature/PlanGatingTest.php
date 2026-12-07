<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlanGatingTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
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
        ], $overrides));
    }

    private function makeWebsite(User $user): Website
    {
        return Website::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'name' => 'Test Site',
            'slug' => 'test-site-' . Str::random(6),
            'original_filename' => 'test.zip',
            'storage_path' => 'websites/test.zip',
        ]);
    }

    private function assertRedirectsToPricing($response): void
    {
        $response->assertStatus(302);
        $this->assertStringContainsString('/#pricing', $response->headers->get('Location'));
    }

    public function test_plan_less_user_sees_locked_terminal_page(): void
    {
        // Terminal page UX fix (2026-12-07): a plan-less user now lands ON
        // the Terminal page (locked panel + upgrade options) instead of
        // being redirected to the homepage pricing anchor. The terminal
        // itself stays blocked -- see TerminalPageTest.
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/terminal');

        $response->assertStatus(200);
        $response->assertSee('Terminal is locked');
    }

    public function test_plan_less_user_cannot_create_website(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/websites', ['name' => 'x']);

        $this->assertRedirectsToPricing($response);
    }

    public function test_plan_less_user_cannot_deploy(): void
    {
        $user = User::factory()->create();
        $website = $this->makeWebsite($user);

        $response = $this->actingAs($user)->post("/websites/{$website->id}/deploy");

        $this->assertRedirectsToPricing($response);
    }

    public function test_admin_can_open_terminal(): void
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        $response = $this->actingAs($admin)->get('/terminal');

        $response->assertStatus(200);
    }

    public function test_paid_user_can_open_terminal(): void
    {
        $user = User::factory()->create();
        $this->makeOrder($user);

        $response = $this->actingAs($user)->get('/terminal');

        $response->assertStatus(200);
    }

    public function test_expired_order_user_sees_locked_terminal_page(): void
    {
        $user = User::factory()->create();
        $this->makeOrder($user, ['ends_at' => now()->subDay()]);

        $response = $this->actingAs($user)->get('/terminal');

        $response->assertStatus(200);
        $response->assertSee('Terminal is locked');
    }

    public function test_guest_is_redirected_to_login_from_terminal(): void
    {
        $response = $this->get('/terminal');

        $response->assertRedirect('/login');
    }
}
