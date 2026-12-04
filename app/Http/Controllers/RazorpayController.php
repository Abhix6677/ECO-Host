<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\BillingService;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Razorpay checkout: hosted payment links + signature-verified
 * callback and webhook. No card data ever touches EcoHost.
 *
 * An invoice is marked paid ONLY after proof money arrived:
 *  - callback: signature verified AND the payment re-fetched from
 *    Razorpay's API with status 'captured' and the exact invoice
 *    amount, or
 *  - webhook: signature verified (X-Razorpay-Signature, webhook
 *    secret) on a payment.captured event with the exact amount.
 * Both funnel through BillingService::markInvoicePaid.
 *
 * An unresolvable or mismatched webhook is logged and answered 200 —
 * Razorpay retries 5xx responses, so a 500 would only loop.
 */
class RazorpayController extends Controller
{
    /**
     * Create a Razorpay payment link for an unpaid invoice and send
     * the customer to Razorpay's hosted page.
     */
    public function createLink(Invoice $invoice, RazorpayService $razorpay)
    {
        abort_unless($invoice->order->user_id === Auth::id(), 403);

        if ($invoice->isPaid()) {
            return back()->with('error', 'Invoice '.$invoice->number.' is already paid.');
        }

        if (! $razorpay->configured()) {
            return back()->with('error', 'Online payment is not configured yet — please pay by the instructions on this page and the admin will activate your service.');
        }

        try {
            $link = $razorpay->createPaymentLink($invoice, Auth::user());
        } catch (\Throwable $e) {
            Log::warning('Razorpay payment-link creation failed', [
                'invoice' => $invoice->number,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not start the online payment right now. Please try again or pay by the instructions on this page.');
        }

        $invoice->update(['razorpay_link_id' => $link['id']]);

        return redirect()->away($link['short_url']);
    }

    /**
     * Razorpay redirects the customer back here (GET) after payment.
     * Verifies the signature, then re-fetches the payment from
     * Razorpay before marking anything paid.
     */
    public function callback(Request $request, RazorpayService $razorpay, BillingService $billing)
    {
        $attributes = $request->only([
            'razorpay_payment_id',
            'razorpay_payment_link_id',
            'razorpay_payment_link_reference_id',
            'razorpay_payment_link_status',
            'razorpay_signature',
        ]);

        if (! $razorpay->verifyPaymentLinkSignature($attributes)) {
            return redirect()->route('billing.invoices')
                ->with('error', 'Payment verification failed — the payment was not confirmed. If money left your account, please contact support with your invoice number.');
        }

        $invoice = Invoice::where('number', $attributes['razorpay_payment_link_reference_id'] ?? '')->first();

        if (! $invoice) {
            return redirect()->route('billing.invoices')
                ->with('error', 'Payment verified, but the invoice could not be found. Please contact support with your payment reference.');
        }

        abort_unless($invoice->order->user_id === Auth::id(), 403);

        $payment = $razorpay->fetchPayment($attributes['razorpay_payment_id']);

        if (! $payment || ($payment['status'] ?? null) !== 'captured') {
            return redirect()->route('billing.invoices.show', $invoice)
                ->with('error', 'The payment has not been captured yet. If it completes, your service will activate automatically — otherwise please try again.');
        }

        if ((int) ($payment['amount'] ?? 0) !== (int) $invoice->amount * 100) {
            Log::warning('Razorpay callback amount mismatch', [
                'invoice' => $invoice->number,
                'payment_id' => $attributes['razorpay_payment_id'],
                'expected_paise' => (int) $invoice->amount * 100,
                'received_paise' => (int) ($payment['amount'] ?? 0),
            ]);

            return redirect()->route('billing.invoices.show', $invoice)
                ->with('error', 'The payment amount did not match the invoice. Please contact support — do not pay again.');
        }

        $billing->markInvoicePaid($invoice, $attributes['razorpay_payment_id']);

        return redirect()->route('billing.invoices.show', $invoice)
            ->with('success', 'Payment received for invoice '.$invoice->number.'. Your service is now active.');
    }

    /**
     * Razorpay webhook (POST, no CSRF — signature is the auth).
     * Handles payment.captured; every other event is acknowledged
     * and ignored. Always answers 200 on a valid signature so
     * Razorpay does not retry.
     */
    public function webhook(Request $request, RazorpayService $razorpay, BillingService $billing)
    {
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (! $razorpay->verifyWebhookSignature($request->getContent(), $signature)) {
            return response()->json(['error' => 'Invalid signature'], 403);
        }

        $data = json_decode($request->getContent(), true) ?? [];

        if (($data['event'] ?? null) !== 'payment.captured') {
            return response()->json(['ok' => true]);
        }

        $payment = $data['payload']['payment']['entity'] ?? [];
        $paymentId = $payment['id'] ?? null;
        $invoiceNumber = $payment['notes']['invoice_number'] ?? null;

        $invoice = $invoiceNumber
            ? Invoice::where('number', $invoiceNumber)->first()
            : null;

        // Fall back to the payment-link id stored when the link was made.
        if (! $invoice && ! empty($payment['link_id'])) {
            $invoice = Invoice::where('razorpay_link_id', $payment['link_id'])->first();
        }

        if (! $invoice) {
            Log::warning('Razorpay webhook: payment.captured for unknown invoice', [
                'payment_id' => $paymentId,
                'invoice_number' => $invoiceNumber,
                'link_id' => $payment['link_id'] ?? null,
            ]);

            return response()->json(['ok' => true]);
        }

        if ((int) ($payment['amount'] ?? 0) !== (int) $invoice->amount * 100) {
            Log::warning('Razorpay webhook amount mismatch', [
                'invoice' => $invoice->number,
                'payment_id' => $paymentId,
                'expected_paise' => (int) $invoice->amount * 100,
                'received_paise' => (int) ($payment['amount'] ?? 0),
            ]);

            return response()->json(['ok' => true]);
        }

        $billing->markInvoicePaid($invoice, $paymentId);

        return response()->json(['ok' => true]);
    }
}
