<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Razorpay\Api\Api;
use Razorpay\Api\Utility;

/**
 * Razorpay checkout via hosted payment links (no card data ever
 * touches EcoHost, no Razorpay JS on our pages).
 *
 * Flow: createPaymentLink() makes a Razorpay-hosted payment page for
 * an invoice and the customer is redirected to it. Razorpay then
 * either redirects back to our callback (signature-verified, then the
 * payment is re-fetched from Razorpay's API before anything is marked
 * paid) or delivers a webhook (signature-verified with the webhook
 * secret). Both paths funnel through BillingService::markInvoicePaid.
 *
 * With no keys configured (the default), configured() is false and
 * the payment page shows an honest "not configured" state — checkout
 * stays manual and nothing is faked. No test keys are ever invented.
 */
class RazorpayService
{
    public function configured(): bool
    {
        return ! empty(config('services.razorpay.key_id'))
            && ! empty(config('services.razorpay.key_secret'));
    }

    public function webhookConfigured(): bool
    {
        return $this->configured()
            && ! empty(config('services.razorpay.webhook_secret'));
    }

    protected function api(): Api
    {
        return new Api(
            (string) config('services.razorpay.key_id'),
            (string) config('services.razorpay.key_secret'),
        );
    }

    /**
     * Create a hosted Razorpay payment link for an unpaid invoice.
     * Amounts are whole rupees; Razorpay takes paise.
     *
     * @return array{id: string, short_url: string}
     */
    public function createPaymentLink(Invoice $invoice, User $user): array
    {
        if (! $this->configured()) {
            throw new \RuntimeException('Razorpay is not configured (set RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET).');
        }

        $link = $this->api()->paymentLink->create([
            'amount' => (int) $invoice->amount * 100,
            'currency' => 'INR',
            'accept_partial' => false,
            'description' => 'EcoHost invoice '.$invoice->number.' — '.$invoice->order->plan_name,
            'customer' => [
                'name' => $user->name ?: $user->email,
                'email' => $user->email,
            ],
            'notify' => ['sms' => false, 'email' => true],
            'reminder_enable' => false,
            'callback_url' => route('billing.razorpay.callback'),
            'callback_method' => 'get',
            'reference_id' => $invoice->number,
            'notes' => ['invoice_number' => $invoice->number],
        ]);

        return [
            'id' => (string) $link['id'],
            'short_url' => (string) $link['short_url'],
        ];
    }

    /**
     * Verify the signature Razorpay sends back on the payment-link
     * callback. In razorpay/razorpay 2.9 the single verifyPaymentSignature
     * handles payment links when the attributes carry
     * razorpay_payment_link_id / _reference_id / _status / _payment_id
     * (HMAC over link id | reference id | status | payment id, keyed
     * by the key secret). Two SDK quirks matter: verifyPaymentSignature
     * is an INSTANCE method, and it reads the secret from Api's static
     * state — so the Api must be constructed first (api() does that).
     * Returns false on any failure — never throws, so the controller
     * can show a plain error.
     */
    public function verifyPaymentLinkSignature(array $attributes): bool
    {
        if (! $this->configured()) {
            return false;
        }

        try {
            $this->api();
            (new Utility)->verifyPaymentSignature($attributes);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Verify a webhook's X-Razorpay-Signature header against the raw
     * request body, keyed by the webhook secret. Returns false on any
     * failure — never throws.
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if (! $this->webhookConfigured()) {
            return false;
        }

        try {
            (new Utility)->verifyWebhookSignature(
                $payload,
                $signature,
                (string) config('services.razorpay.webhook_secret'),
            );

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Re-fetch a payment from Razorpay's API (the ground truth before
     * marking anything paid). Returns null when the fetch fails.
     */
    public function fetchPayment(string $paymentId): ?array
    {
        if (! $this->configured()) {
            return null;
        }

        try {
            $payment = $this->api()->payment->fetch($paymentId);

            return $payment->toArray();
        } catch (\Throwable) {
            return null;
        }
    }
}
