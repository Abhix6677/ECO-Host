<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HostingAndBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_product_pages(): void
    {
        $pages = [
            '/hosting/shared' => ['Shared Hosting', 'Basic', '₹39'],
            '/hosting/business' => ['Business Hosting', 'Business Bronze', '₹249'],
            '/hosting/cloud' => ['Cloud Hosting', 'Cloud VPS', '₹399'],
            '/hosting/vps' => ['VPS Hosting', '₹449'],
            '/hosting/enterprise' => ['Enterprise Hosting', '₹149', 'renews at ₹299/mo'],
            '/hosting/reseller' => ['Reseller Hosting', '₹875', 'renews at ₹999/mo'],
            '/hosting/dedicated' => ['Dedicated', '₹4,999', 'Talk to sales'],
        ];

        foreach ($pages as $url => $needles) {
            $response = $this->get($url);
            $response->assertStatus(200);
            foreach ($needles as $needle) {
                $response->assertSee($needle);
            }
        }
    }

    public function test_enterprise_reseller_and_dedicated_pages_show_reference_prices(): void
    {
        // Prices are EcoHost's starting prices, set from EricHost's
        // public pricing (see config/plans.php header) — Aarush can
        // change any of them. The pages must show them, not hide them.
        $this->get('/hosting/enterprise')->assertStatus(200)->assertSee('₹149')->assertSee('renews at ₹299/mo');
        $this->get('/hosting/reseller')->assertStatus(200)->assertSee('₹875')->assertSee('renews at ₹999/mo');
        $this->get('/hosting/dedicated')->assertStatus(200)->assertSee('₹4,999')->assertSee('Talk to sales');
    }

    public function test_shared_page_shows_renewal_prices(): void
    {
        $response = $this->get('/hosting/shared');
        $response->assertStatus(200);
        $response->assertSee('renews at ₹49/mo');
        $response->assertSee('renews at ₹79/mo');
        $response->assertSee('renews at ₹129/mo');
    }

    public function test_business_page_shows_triennial_pricing(): void
    {
        $response = $this->get('/hosting/business');
        $response->assertStatus(200);
        $response->assertSee('₹31');
        $response->assertSee('₹1,116');
        $response->assertSee('renews at ₹119/mo');
    }

    public function test_checkout_requires_login(): void
    {
        $this->get('/checkout/shared-basic')->assertRedirect('/login');
        $this->post('/checkout/shared-basic', ['billing_cycle' => 'monthly'])->assertRedirect('/login');
        $this->get('/billing/services')->assertRedirect('/login');
        $this->get('/billing/invoices')->assertRedirect('/login');
    }

    public function test_logged_in_user_can_create_order_and_invoice_for_a_plan(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/checkout/shared-basic');
        $response->assertStatus(200);
        $response->assertSee('Basic');
        $response->assertSee('₹39');

        $response = $this->actingAs($user)->post('/checkout/shared-basic', [
            'billing_cycle' => 'monthly',
        ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'plan_slug' => 'shared-basic',
            'plan_name' => 'Basic',
            'billing_cycle' => 'monthly',
            'amount' => 39,
            'status' => 'pending_payment',
        ]);
        $this->assertDatabaseHas('invoices', [
            'amount' => 39,
            'status' => 'unpaid',
        ]);

        $invoice = Invoice::first();
        $this->assertNotNull($invoice);
        $this->assertStringStartsWith('INV-', $invoice->number);
        $response->assertRedirect(route('billing.payment-instructions', $invoice));

        // Payment-instructions page: no invented payment details.
        $page = $this->actingAs($user)->get(route('billing.payment-instructions', $invoice));
        $page->assertStatus(200);
        $page->assertSee('Payment details to be configured');
        $page->assertSee('Awaiting payment');
    }

    public function test_triennial_checkout_charges_upfront_total(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/checkout/business-bronze', [
            'billing_cycle' => 'triennial',
        ]);

        // Rs 31/mo x 36 months = Rs 1,116 upfront.
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'plan_slug' => 'business-bronze',
            'billing_cycle' => 'triennial',
            'amount' => 1116,
            'status' => 'pending_payment',
        ]);
        $this->assertDatabaseHas('invoices', ['amount' => 1116, 'status' => 'unpaid']);
    }

    public function test_triennial_checkout_rejected_for_plans_without_triennial_price(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/checkout/shared-basic', [
            'billing_cycle' => 'triennial',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('orders', ['user_id' => $user->id]);
    }

    public function test_services_page_lists_the_order_as_awaiting_payment(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/checkout/shared-medium', [
            'billing_cycle' => 'monthly',
        ]);

        $response = $this->actingAs($user)->get('/billing/services');
        $response->assertStatus(200);
        $response->assertSee('Medium');
        $response->assertSee('Awaiting payment');

        $response = $this->actingAs($user)->get('/billing/invoices');
        $response->assertStatus(200);
        $response->assertSee('Unpaid');
    }

    public function test_admin_mark_paid_activates_the_order(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post('/checkout/shared-basic', [
            'billing_cycle' => 'monthly',
        ]);

        $invoice = Invoice::first();
        $order = Order::first();
        $this->assertSame('pending_payment', $order->status);

        // A non-admin cannot mark an invoice paid.
        $this->actingAs($user)
            ->post(route('admin.billing.invoices.mark-paid', $invoice))
            ->assertRedirect('/dashboard');
        $this->assertSame('unpaid', $invoice->fresh()->status);

        // The admin confirms the real payment: invoice paid, order active.
        $response = $this->actingAs($admin)
            ->post(route('admin.billing.invoices.mark-paid', $invoice));
        $response->assertRedirect(route('billing.invoices.show', $invoice));

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertNotNull($invoice->fresh()->paid_at);
        $this->assertSame('active', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->starts_at);
        $this->assertNotNull($order->fresh()->ends_at);

        $response = $this->actingAs($user)->get('/billing/services');
        $response->assertStatus(200);
        $response->assertSee('Active');
    }

    public function test_renew_creates_a_new_unpaid_invoice(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post('/checkout/shared-basic', [
            'billing_cycle' => 'monthly',
        ]);

        $invoice = Invoice::first();
        $order = Order::first();

        // Renewal is only possible once the order is active.
        $this->actingAs($user)
            ->post(route('billing.orders.renew', $order))
            ->assertRedirect(route('billing.services'));
        $this->assertSame(1, Invoice::count());

        $this->actingAs($admin)->post(route('admin.billing.invoices.mark-paid', $invoice));
        $this->assertSame('active', $order->fresh()->status);

        $response = $this->actingAs($user)->post(route('billing.orders.renew', $order));
        $this->assertSame(2, Invoice::count());

        // Renewal invoice: next term at the renewal price (Rs 49), unpaid.
        $renewal = Invoice::latest('id')->first();
        $this->assertSame(49, $renewal->amount);
        $this->assertSame('unpaid', $renewal->status);
        $this->assertSame($order->id, $renewal->order_id);
        $response->assertRedirect(route('billing.payment-instructions', $renewal));

        // The original term is untouched until the renewal is paid.
        $this->assertSame('active', $order->fresh()->status);
    }

    public function test_users_cannot_view_each_others_invoices(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post('/checkout/shared-basic', [
            'billing_cycle' => 'monthly',
        ]);

        $invoice = Invoice::first();

        $this->actingAs($other)->get(route('billing.invoices.show', $invoice))->assertForbidden();
        $this->actingAs($other)->get(route('billing.payment-instructions', $invoice))->assertForbidden();
    }
}
