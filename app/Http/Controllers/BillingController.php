<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Services\BillingService;
use App\Services\UpiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BillingController extends Controller
{
    public function services()
    {
        $orders = Order::where('user_id', Auth::id())
            ->with('latestInvoice')
            ->latest()
            ->get();

        return view('billing.services', compact('orders'));
    }

    public function invoices()
    {
        $orderIds = Order::where('user_id', Auth::id())->pluck('id');

        $invoices = Invoice::whereIn('order_id', $orderIds)
            ->with('order')
            ->latest()
            ->get();

        return view('billing.invoices', compact('invoices'));
    }

    public function showInvoice(Invoice $invoice, UpiService $upi)
    {
        $order = $invoice->order;

        if ($order->user_id !== Auth::id() && ! Auth::user()->is_admin) {
            abort(403);
        }

        return view('billing.invoice', [
            'invoice' => $invoice,
            'order' => $order,
            'upiConfigured' => $upi->configured(),
        ]);
    }

    /**
     * Customer submits the UTR / transaction reference after paying
     * by direct UPI. This only RECORDS the reference — it never marks
     * anything paid. Activation still happens only when an admin
     * verifies the payment and calls markPaid (the single activation
     * path, via BillingService::markInvoicePaid).
     */
    public function submitUtr(Invoice $invoice, Request $request)
    {
        $order = $invoice->order;

        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($invoice->isPaid()) {
            return redirect()
                ->route('billing.payment-instructions', $invoice)
                ->with('error', 'Invoice '.$invoice->number.' is already paid.');
        }

        $validated = $request->validate([
            'utr_reference' => ['required', 'string', 'min:6', 'max:64'],
        ]);

        $invoice->update(['utr_reference' => trim($validated['utr_reference'])]);

        // Explicit redirect (not back()): the previous URL in the
        // session can be the QR image endpoint, which would bounce
        // the customer onto a raw PNG instead of the payment page.
        return redirect()
            ->route('billing.payment-instructions', $invoice)
            ->with('success', 'Thanks — your payment reference has been saved. An admin will verify the payment against the bank statement and activate your service.');
    }

    /**
     * QR code PNG for the invoice's direct-UPI payment. Rendered
     * locally by UpiService — no external QR API is involved.
     * Owner or admin only; 404 when UPI is not configured or the
     * invoice is already paid (nothing left to pay for).
     */
    public function upiQr(Invoice $invoice, UpiService $upi)
    {
        $order = $invoice->order;

        if ($order->user_id !== Auth::id() && ! Auth::user()->is_admin) {
            abort(403);
        }

        if (! $upi->configured() || $invoice->isPaid()) {
            abort(404);
        }

        $png = $upi->qrPng($invoice);

        if ($png === null) {
            abort(404);
        }

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Create a fresh unpaid invoice for the next term of an active order.
     * The order itself is only extended once that invoice is marked paid.
     */
    public function renew(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if (! $order->isActive()) {
            return redirect()
                ->route('billing.services')
                ->with('error', 'Only an active service can be renewed. This order is '.$order->statusLabel().'.');
        }

        $invoice = Invoice::create([
            'order_id' => $order->id,
            // Temporary unique number; replaced with the final
            // sequential number (INV-YYYY-NNNNN) right after insert.
            'number' => 'INV-TMP-'.Str::uuid()->toString(),
            'amount' => $order->renewal_amount,
            'status' => Invoice::STATUS_UNPAID,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $invoice->number = 'INV-'.now()->format('Y').'-'.str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT);
        $invoice->save();

        return redirect()
            ->route('billing.payment-instructions', $invoice)
            ->with('success', 'A renewal invoice has been created. Please complete the payment to extend your service.');
    }

    /**
     * Admin-only: confirm a real payment was received and activate the order.
     *
     * One of the two activation paths (the other is a signature-verified
     * Razorpay payment via RazorpayController). Both funnel through
     * BillingService::markInvoicePaid so they can never drift apart.
     * There is no button anywhere that fakes a successful payment: the
     * admin records that money actually arrived.
     */
    public function markPaid(Invoice $invoice, BillingService $billing)
    {
        if ($invoice->isPaid()) {
            return back()->with('error', 'Invoice '.$invoice->number.' is already paid.');
        }

        $billing->markInvoicePaid($invoice);

        return redirect()
            ->route('billing.invoices.show', $invoice)
            ->with('success', 'Invoice '.$invoice->number.' marked as paid. The service is now active.');
    }
}
