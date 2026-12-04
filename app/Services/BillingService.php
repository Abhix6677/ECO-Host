<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;

/**
 * The single place an invoice becomes paid and its order becomes
 * active. Used by BOTH activation paths, so they can never drift apart:
 *
 *  - an admin confirming a real payment was received
 *    (BillingController::markPaid), and
 *  - a signature-verified Razorpay payment (RazorpayController).
 *
 * There is deliberately no path that marks an invoice paid without
 * proof money arrived: either a human admin records it, or Razorpay
 * proves it with a verified signature + a captured payment fetched
 * from their API. Nothing here ever invents a payment.
 */
class BillingService
{
    /**
     * Mark the invoice paid and activate (or extend) its order.
     * Idempotent: calling it for an already-paid invoice is a no-op.
     *
     * @param  string|null  $paymentReference  Gateway proof of payment
     *                                         (e.g. Razorpay pay_... id).
     */
    public function markInvoicePaid(Invoice $invoice, ?string $paymentReference = null): void
    {
        if ($invoice->isPaid()) {
            return;
        }

        $order = $invoice->order;

        $updates = [
            'status' => Invoice::STATUS_PAID,
            'paid_at' => now(),
        ];

        if ($paymentReference !== null) {
            $updates['payment_reference'] = $paymentReference;
        }

        $invoice->update($updates);

        $termMonths = $order->termMonths();

        // A first payment starts the term now; a renewal extends the
        // current term if it is still running, otherwise starts now.
        $startsAt = $order->starts_at ?? now();
        $base = ($order->isActive() && $order->ends_at && $order->ends_at->isFuture())
            ? $order->ends_at
            : now();
        $endsAt = (clone $base)->addMonths($termMonths);

        $order->update([
            'status' => Order::STATUS_ACTIVE,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'renews_at' => $endsAt,
        ]);
    }
}
