<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Razorpay checkout: hosted payment links, signature-verified callback
 * and webhook. No live Razorpay API is ever called here — signatures
 * are computed in-test with the configured test secrets, and the
 * callback's payment fetch is mocked.
 *
 * The secrets below are TEST-ONLY values set via config override;
 * they are not real keys and never leave the test process.
 */
class RazorpayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.razorpay.key_id', 'rzp_test_dummykeyid');
        config()->set('services.razorpay.key_secret', 'test_key_secret');
        config()->set('services.razorpay.webhook_secret', 'test_webhook_secret');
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

    protected function webhookPayload(Invoice $invoice, int $amountPaise = 3900): array
    {
        return [
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_test123',
                        'amount' => $amountPaise,
                        'currency' => 'INR',
                        'status' => 'captured',
                        'notes' => ['invoice_number' => $invoice->number],
                    ],
                ],
            ],
        ];
    }

    protected function postWebhook(array $data, string $signature): \Illuminate\Testing\TestResponse
    {
        $payload = json_encode($data);

        return $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
        ], $payload);
    }

    public function test_configured_is_false_without_keys(): void
    {
        config()->set('services.razorpay.key_id', null);
        config()->set('services.razorpay.key_secret', null);
        $this->assertFalse(app(RazorpayService::class)->configured());

        config()->set('services.razorpay.key_id', 'rzp_test_dummykeyid');
        $this->assertFalse(app(RazorpayService::class)->configured());

        config()->set('services.razorpay.key_secret', 'test_key_secret');
        $this->assertTrue(app(RazorpayService::class)->configured());
    }

    public function test_payment_link_signature_accepts_a_correct_hmac(): void
    {
        $attributes = [
            'razorpay_payment_link_id' => 'plink_test123',
            'razorpay_payment_link_reference_id' => 'INV-2026-00001',
            'razorpay_payment_link_status' => 'paid',
            'razorpay_payment_id' => 'pay_test123',
            'razorpay_signature' => hash_hmac(
                'sha256',
                'plink_test123|INV-2026-00001|paid|pay_test123',
                'test_key_secret',
            ),
        ];

        $this->assertTrue(app(RazorpayService::class)->verifyPaymentLinkSignature($attributes));
    }

    public function test_payment_link_signature_rejects_a_wrong_hmac(): void
    {
        $attributes = [
            'razorpay_payment_link_id' => 'plink_test123',
            'razorpay_payment_link_reference_id' => 'INV-2026-00001',
            'razorpay_payment_link_status' => 'paid',
            'razorpay_payment_id' => 'pay_test123',
            'razorpay_signature' => 'not-a-real-signature',
        ];

        $this->assertFalse(app(RazorpayService::class)->verifyPaymentLinkSignature($attributes));
    }

    public function test_webhook_with_bad_signature_is_rejected_and_invoice_stays_unpaid(): void
    {
        $invoice = $this->makeInvoice();

        $response = $this->postWebhook($this->webhookPayload($invoice), 'bogus-signature');

        $response->assertStatus(403);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame('pending_payment', $invoice->fresh()->order->status);
    }

    public function test_webhook_payment_captured_marks_invoice_paid_and_order_active(): void
    {
        $invoice = $this->makeInvoice();
        $data = $this->webhookPayload($invoice);
        $signature = hash_hmac('sha256', json_encode($data), 'test_webhook_secret');

        $response = $this->postWebhook($data, $signature);

        $response->assertStatus(200);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('pay_test123', $invoice->fresh()->payment_reference);
        $this->assertNotNull($invoice->fresh()->paid_at);
        $this->assertSame('active', $invoice->fresh()->order->status);
    }

    public function test_webhook_amount_mismatch_does_not_pay(): void
    {
        $invoice = $this->makeInvoice();
        $data = $this->webhookPayload($invoice, 100); // Rs 1, not Rs 39
        $signature = hash_hmac('sha256', json_encode($data), 'test_webhook_secret');

        $response = $this->postWebhook($data, $signature);

        $response->assertStatus(200);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_webhook_for_unknown_invoice_answers_200_without_paying(): void
    {
        $invoice = $this->makeInvoice();
        $data = $this->webhookPayload($invoice);
        $data['payload']['payment']['entity']['notes']['invoice_number'] = 'INV-2026-99999';
        $signature = hash_hmac('sha256', json_encode($data), 'test_webhook_secret');

        $response = $this->postWebhook($data, $signature);

        $response->assertStatus(200);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame(0, Invoice::where('status', 'paid')->count());
    }

    public function test_webhook_ignores_non_capture_events(): void
    {
        $invoice = $this->makeInvoice();
        $data = $this->webhookPayload($invoice);
        $data['event'] = 'payment.failed';
        $signature = hash_hmac('sha256', json_encode($data), 'test_webhook_secret');

        $response = $this->postWebhook($data, $signature);

        $response->assertStatus(200);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_create_link_without_keys_returns_honest_error(): void
    {
        config()->set('services.razorpay.key_id', null);
        config()->set('services.razorpay.key_secret', null);

        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $response = $this->actingAs($user)->post(route('billing.razorpay.link', $invoice));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_callback_with_verified_signature_and_captured_payment_activates(): void
    {
        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $mock = Mockery::mock(RazorpayService::class);
        $mock->shouldReceive('configured')->andReturn(true);
        $mock->shouldReceive('verifyPaymentLinkSignature')->andReturn(true);
        $mock->shouldReceive('fetchPayment')->with('pay_test123')->andReturn([
            'id' => 'pay_test123',
            'status' => 'captured',
            'amount' => 3900,
        ]);
        $this->app->instance(RazorpayService::class, $mock);

        $response = $this->actingAs($user)->get(route('billing.razorpay.callback', [
            'razorpay_payment_id' => 'pay_test123',
            'razorpay_payment_link_id' => 'plink_test123',
            'razorpay_payment_link_reference_id' => $invoice->number,
            'razorpay_payment_link_status' => 'paid',
            'razorpay_signature' => 'mocked-signature',
        ]));

        $response->assertRedirect(route('billing.invoices.show', $invoice));
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('pay_test123', $invoice->fresh()->payment_reference);
        $this->assertSame('active', $invoice->fresh()->order->status);
    }

    public function test_payment_instructions_show_not_configured_state_without_keys(): void
    {
        config()->set('services.razorpay.key_id', null);
        config()->set('services.razorpay.key_secret', null);

        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $page = $this->actingAs($user)->get(route('billing.payment-instructions', $invoice));

        $page->assertStatus(200);
        $page->assertSee('Payment details to be configured');
        $page->assertDontSee('Pay online with Razorpay');
    }

    public function test_payment_instructions_show_pay_button_when_configured(): void
    {
        $invoice = $this->makeInvoice();
        $user = $invoice->order->user;

        $page = $this->actingAs($user)->get(route('billing.payment-instructions', $invoice));

        $page->assertStatus(200);
        $page->assertSee('Pay online with Razorpay');
        $page->assertSee('Pay ₹39 with Razorpay');
        $page->assertDontSee('Payment details to be configured');
    }

    public function test_checkout_page_mentions_razorpay_when_configured(): void
    {
        $user = User::factory()->create();

        $page = $this->actingAs($user)->get('/checkout/shared-basic');

        $page->assertStatus(200);
        $page->assertSee('pay online with Razorpay');
    }
}
