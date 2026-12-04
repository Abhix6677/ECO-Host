<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Services\RazorpayService;
use App\Services\UpiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    /**
     * Find a plan by slug in config/plans.php, or 404.
     */
    protected function findPlan(string $slug): array
    {
        $plan = config("plans.plans.{$slug}");

        if (! $plan) {
            abort(404);
        }

        return $plan;
    }

    /**
     * Amount due for the first term of a plan on a billing cycle.
     */
    protected function termAmount(array $plan, string $cycle): int
    {
        if ($cycle === 'triennial') {
            return (int) $plan['triennial_price'] * 36;
        }

        return (int) $plan['price'];
    }

    /**
     * Amount due for each following term of a plan on a billing cycle.
     * Falls back to the plan's own price when no renewal price is set.
     */
    protected function renewalAmount(array $plan, string $cycle): int
    {
        $monthly = $plan['renewal_price'] ?? $plan['price'];

        if ($cycle === 'triennial') {
            return (int) $monthly * 36;
        }

        return (int) $monthly;
    }

    public function show(string $plan, Request $request)
    {
        $plan = $this->findPlan($plan);

        $cycle = $request->query('cycle', 'monthly');
        if ($cycle === 'triennial' && empty($plan['triennial_price'])) {
            $cycle = 'monthly';
        }
        if (! in_array($cycle, ['monthly', 'triennial'], true)) {
            $cycle = 'monthly';
        }

        return view('billing.checkout', [
            'plan' => $plan,
            'cycle' => $cycle,
            'amount' => $this->termAmount($plan, $cycle),
            'renewalAmount' => $this->renewalAmount($plan, $cycle),
            'razorpayConfigured' => app(RazorpayService::class)->configured(),
            'upiConfigured' => app(UpiService::class)->configured(),
        ]);
    }

    public function store(string $plan, Request $request)
    {
        $plan = $this->findPlan($plan);

        $request->validate([
            'billing_cycle' => ['required', 'in:monthly,triennial'],
        ]);

        $cycle = $request->input('billing_cycle');

        if ($cycle === 'triennial' && empty($plan['triennial_price'])) {
            return back()->with('error', 'Triennial billing is not available for this plan.')->withInput();
        }

        $order = null;
        $invoice = null;

        DB::transaction(function () use ($plan, $cycle, &$order, &$invoice) {
            $order = Order::create([
                'user_id' => Auth::id(),
                'plan_slug' => $plan['slug'],
                'plan_name' => $plan['name'],
                'product' => $plan['product'],
                'billing_cycle' => $cycle,
                'amount' => $this->termAmount($plan, $cycle),
                'renewal_amount' => $this->renewalAmount($plan, $cycle),
                'status' => Order::STATUS_PENDING_PAYMENT,
            ]);

            $invoice = Invoice::create([
                'order_id' => $order->id,
                // Temporary unique number; replaced with the final
                // sequential number (INV-YYYY-NNNNN) right after insert.
                'number' => 'INV-TMP-'.Str::uuid()->toString(),
                'amount' => $order->amount,
                'status' => Invoice::STATUS_UNPAID,
                'due_date' => now()->addDays(7)->toDateString(),
            ]);

            // Invoice numbers are sequential per id: INV-2026-00001, ...
            $invoice->number = 'INV-'.now()->format('Y').'-'.str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT);
            $invoice->save();
        });

        return redirect()
            ->route('billing.payment-instructions', $invoice)
            ->with('success', 'Your order has been created. Please complete the payment to activate your service.');
    }

    /**
     * Payment-instructions page for an invoice.
     *
     * When Razorpay is configured the page offers a hosted payment
     * link; when direct UPI is configured it offers the UPI QR code
     * and intent link; otherwise it states honestly that payment
     * details still have to be configured by the admin before launch
     * — no payment details are ever invented here.
     */
    public function paymentInstructions(Invoice $invoice, UpiService $upi)
    {
        $order = $invoice->order;

        if ($order->user_id !== Auth::id() && ! Auth::user()->is_admin) {
            abort(403);
        }

        return view('billing.payment-instructions', [
            'invoice' => $invoice,
            'order' => $order,
            'razorpayConfigured' => app(RazorpayService::class)->configured(),
            'upiConfigured' => $upi->configured(),
            'upiId' => $upi->payeeId(),
            'upiPayeeName' => $upi->payeeName(),
            'upiIntentUrl' => $upi->intentUrl($invoice),
        ]);
    }
}
