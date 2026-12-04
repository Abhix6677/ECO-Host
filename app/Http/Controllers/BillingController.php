<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Services\BillingService;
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

    public function showInvoice(Invoice $invoice)
    {
        $order = $invoice->order;

        if ($order->user_id !== Auth::id() && ! Auth::user()->is_admin) {
            abort(403);
        }

        return view('billing.invoice', compact('invoice', 'order'));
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
