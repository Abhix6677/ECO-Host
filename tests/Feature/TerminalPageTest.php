<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\TerminalSession;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TerminalPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'user_id' => $user->id,
            'plan_slug' => 'business-silver',
            'plan_name' => 'Business Silver',
            'product' => 'business',
            'billing_cycle' => 'monthly',
            'amount' => 99,
            'renewal_amount' => 199,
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

    public function test_plan_less_user_sees_terminal_page_not_homepage_redirect(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/terminal');

        $response->assertStatus(200);
        $response->assertSee('Terminal is locked');
        $response->assertSee('Choose a plan');
        $response->assertDontSee('id="terminal-container"', false);
        // No session is minted for a plan-less visit.
        $this->assertSame(0, TerminalSession::where('user_id', $user->id)->count());
    }

    public function test_plan_less_user_sees_upgrade_options_for_plans_not_owned(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/terminal');

        $response->assertStatus(200);
        $response->assertSee('Business Silver');
        $response->assertSee(route('checkout.show', 'business-silver'));
        $response->assertSee('Business Bronze');
        $response->assertSee('Shared Hosting');
        $response->assertSee('Compare upgrade plans');
    }

    public function test_plan_less_user_terminal_actions_still_blocked(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/terminal/sessions');

        $response->assertStatus(302);
        $this->assertStringContainsString('/#pricing', $response->headers->get('Location'));
    }

    public function test_paid_user_sees_terminal_and_no_upgrade_for_own_plan(): void
    {
        $user = User::factory()->create();
        $this->makeOrder($user); // business-silver

        $response = $this->actingAs($user)->get('/terminal');

        $response->assertStatus(200);
        $response->assertSee('id="terminal-container"', false);
        $response->assertSee('Business Silver'); // current-plan card
        $response->assertDontSee(route('checkout.show', 'business-silver'));
        $response->assertSee('Business Bronze'); // other plans still offered
    }

    public function test_admin_sees_terminal_without_upgrade_cards(): void
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        $response = $this->actingAs($admin)->get('/terminal');

        $response->assertStatus(200);
        $response->assertSee('id="terminal-container"', false);
        $response->assertDontSee('Upgrade your plan');
    }

    public function test_expired_order_user_sees_locked_terminal_page(): void
    {
        $user = User::factory()->create();
        $this->makeOrder($user, ['ends_at' => now()->subDay()]);

        $response = $this->actingAs($user)->get('/terminal');

        $response->assertStatus(200);
        $response->assertSee('Terminal is locked');
    }

    public function test_legacy_plan_slug_user_still_sees_terminal(): void
    {
        $user = User::factory()->create();
        $this->makeOrder($user, ['plan_slug' => 'shared-starter', 'plan_name' => 'Shared Starter']);

        $response = $this->actingAs($user)->get('/terminal');

        $response->assertStatus(200);
        $response->assertSee('id="terminal-container"', false);
        $response->assertSee('Shared Starter');
    }
}
