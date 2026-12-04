<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use App\Services\BillingService;
use App\Services\UpiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Direct UPI payments: intent URL + locally rendered QR code, and the
 * customer-submitted UTR reference. No gateway is involved and no
 * live UPI call is ever made here.
 *
 * The UPI ID below is a TEST-ONLY value set via config override; it
 * is not a real payment address and never leaves the test process.
 * Submitting a UTR only RECORDS the reference — it must never mark
 * an invoice paid; activation stays admin-only via markPaid.
 */
class UpiPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.razorpay.key_id', null);
        config()->set('services.razorpay.key_secret', null);
        config()->set('services.upi.id', 'testpay@okhdfcbank');
        config()->set('services.upi.payee_name', 'EcoHost');
    }

    protected function makeInvoice(int $amount = 39): Invoice
    {
        $user = User::factory()->create();

        $order = Order::create([
            'user_id' => $user->id,
            'plan_slug' => 'shared-basic',
            'plan_name' => 'Basic',
            'product' => 'shared',
            'billing_cycle' => 'monthly',
            'amount' => $amount,
            'renewal_amount' => 49,
            'status' => Order::STATUS_PENDING_PAYMENT,
        ]);

        return Invoice::create([
            'order_id' => $order->id,
            'number' => 'INV-2026-00001',
            'amount' => $amount,
            'status' => Invoice::STATUS_UNPAID,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
    }

    public function test_configured_is_false_without_upi_id(): void
    {
        config()->set('services.upi.id', null);
        $this->assertFalse(app(UpiService::class)->configured());

        config()->set('services.upi.id', 'testpay@okhdfcbank');
        $this->assertTrue(app(UpiService::class)->configured());
    }

    public function test_intent_url_builds_correct_upi_string(): void
    {
        $invoice = $this->makeInvoice();

        $url = app(UpiService::class)->intentUrl($invoice);

        $this->assertSame(
            'upi://pay?pa=testpay%40okhdfcbank&pn=EcoHost&am=39.00&cu=INR&tn=INV-2026-00001',
            $url
        );
    }

    public function test_intent_url_is_null_when_not_configured(): void
    {
        config()->set('services.upi.id', null);
        $invoice = $this->makeInvoice();

        $this->assertNull(app(UpiService::class)->intentUrl($invoice));
        $this->assertNull(app(UpiService::class)->qrPng($invoice));
    }

    public function test_payment_instructions_show_amber_box_without_upi(): void
    {
        config()->set('services.upi.id', null);

        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $page = $this->actingAs($user)->get(route('billing.payment-instructions', $invoice));

        $page->assertStatus(200);
        $page->assertSee('Payment details to be configured');
        $page->assertDontSee('Pay with UPI');
    }

    public function test_payment_instructions_show_upi_section_when_configured(): void
    {
        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $page = $this->actingAs($user)->get(route('billing.payment-instructions', $invoice));

        $page->assertStatus(200);
        $page->assertSee('Pay with UPI');
        $page->assertSee('testpay@okhdfcbank');
        $page->assertSee('submit your payment reference');
        $page->assertSee('upi-qr');
        $page->assertDontSee('Payment details to be configured');
    }

    public function test_qr_endpoint_returns_png_for_owner(): void
    {
        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $response = $this->actingAs($user)->get(route('billing.invoices.upi-qr', $invoice));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertSame("\x89PNG", substr($response->getContent(), 0, 4));
    }

    public function test_qr_endpoint_forbidden_for_other_user(): void
    {
        $invoice = $this->makeInvoice();
        $other = User::factory()->create();

        $response = $this->actingAs($other)->get(route('billing.invoices.upi-qr', $invoice));

        $response->assertStatus(403);
    }

    public function test_qr_endpoint_404_when_upi_not_configured(): void
    {
        config()->set('services.upi.id', null);

        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $response = $this->actingAs($user)->get(route('billing.invoices.upi-qr', $invoice));

        $response->assertStatus(404);
    }

    public function test_submit_utr_stores_reference_and_does_not_pay(): void
    {
        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $response = $this->actingAs($user)->post(route('billing.invoices.utr', $invoice), [
            'utr_reference' => '123456789012',
        ]);

        $response->assertRedirect(route('billing.payment-instructions', $invoice));
        $response->assertSessionHas('success');
        $this->assertSame('123456789012', $invoice->fresh()->utr_reference);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame('pending_payment', $invoice->fresh()->order->status);
    }

    public function test_submit_utr_forbidden_for_other_user(): void
    {
        $invoice = $this->makeInvoice();
        $other = User::factory()->create();

        $response = $this->actingAs($other)->post(route('billing.invoices.utr', $invoice), [
            'utr_reference' => '123456789012',
        ]);

        $response->assertStatus(403);
        $this->assertNull($invoice->fresh()->utr_reference);
    }

    public function test_submit_utr_validation_rejects_short_reference(): void
    {
        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $response = $this->actingAs($user)->post(route('billing.invoices.utr', $invoice), [
            'utr_reference' => '123',
        ]);

        $response->assertSessionHasErrors('utr_reference');
        $this->assertNull($invoice->fresh()->utr_reference);
    }

    public function test_submit_utr_on_paid_invoice_is_refused(): void
    {
        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        app(BillingService::class)->markInvoicePaid($invoice, 'UTR:123456789012');
        $this->assertSame('paid', $invoice->fresh()->status);

        $response = $this->actingAs($user)->post(route('billing.invoices.utr', $invoice), [
            'utr_reference' => '999999999999',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertNull($invoice->fresh()->utr_reference);
    }

    public function test_invoice_page_shows_submitted_utr_to_owner(): void
    {
        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;
        $invoice->update(['utr_reference' => '123456789012']);

        $page = $this->actingAs($user)->get(route('billing.invoices.show', $invoice));

        $page->assertStatus(200);
        $page->assertSee('123456789012');
    }

    public function test_checkout_page_mentions_upi_when_configured(): void
    {
        $user = User::factory()->create();

        $page = $this->actingAs($user)->get('/checkout/shared-basic');

        $page->assertStatus(200);
        $page->assertSee('pay by UPI');
        $page->assertDontSee('no payment gateway yet');
    }

    public function test_checkout_page_says_no_gateway_when_nothing_configured(): void
    {
        config()->set('services.upi.id', null);

        $user = User::factory()->create();

        $page = $this->actingAs($user)->get('/checkout/shared-basic');

        $page->assertStatus(200);
        $page->assertSee('no payment gateway yet');
        $page->assertDontSee('pay by UPI');
    }
}
