@extends('layouts.app')

@section('title', 'How to pay — ' . $invoice->number)

@section('content')
<div class="space-y-4 sm:space-y-5 max-w-3xl mx-auto">
    <div>
        <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">Your order is created</h2>
        <p class="text-[var(--eh-text-muted)] text-xs sm:text-sm font-medium mt-1">Order for <strong class="text-[var(--eh-ink)]">{{ $order->plan_name }}</strong> ({{ ucfirst($order->billing_cycle) }} billing) is awaiting payment. Your service activates as soon as an admin confirms the payment was received.</p>
    </div>

    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 eh-card-shadow">
        <div class="flex items-center justify-between gap-4 pb-4 border-b border-[var(--eh-rule)]">
            <div>
                <p class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Invoice</p>
                <p class="font-heading font-black text-lg text-[var(--eh-ink)]">{{ $invoice->number }}</p>
            </div>
            @if ($invoice->isPaid())
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">Paid</span>
            @else
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-bold border border-amber-200">Unpaid</span>
            @endif
        </div>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm mt-4">
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Plan</dt>
                <dd class="font-bold text-[var(--eh-ink)] mt-0.5">{{ $order->plan_name }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Billing term</dt>
                <dd class="font-bold text-[var(--eh-ink)] mt-0.5">{{ ucfirst($order->billing_cycle) }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Amount due</dt>
                <dd class="font-heading font-black text-xl text-[var(--eh-ink)] mt-0.5">₹{{ $invoice->amount }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Due date</dt>
                <dd class="font-bold text-[var(--eh-ink)] mt-0.5">{{ $invoice->due_date->format('d M Y') }}</dd>
            </div>
        </dl>
    </div>

    @if ($razorpayConfigured && ! $invoice->isPaid())
        <div class="rounded-2xl border-2 border-indigo-300 bg-indigo-50 p-5 sm:p-6">
            <div class="flex items-start gap-3">
                <i data-lucide="credit-card" class="w-6 h-6 text-indigo-600 shrink-0 mt-0.5"></i>
                <div class="flex-1">
                    <h3 class="font-heading font-black text-base text-indigo-950">Pay online with Razorpay</h3>
                    <p class="text-sm text-indigo-900 leading-relaxed mt-2">
                        You will be taken to Razorpay's secure payment page for invoice <strong>{{ $invoice->number }}</strong> — <strong>₹{{ $invoice->amount }}</strong>.
                        UPI, cards and netbanking are accepted. No card or bank details are entered on EcoHost.
                        Your service activates automatically once the payment is confirmed.
                    </p>
                    <form method="POST" action="{{ route('billing.razorpay.link', $invoice) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-sm transition">Pay ₹{{ $invoice->amount }} with Razorpay</button>
                    </form>
                    <p class="text-xs text-indigo-800 leading-relaxed mt-3">
                        Prefer to pay another way? Contact support with your invoice number — an admin will confirm the payment and activate your service.
                    </p>
                </div>
            </div>
        </div>
    @elseif (! $invoice->isPaid())
    <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 sm:p-6">
        <div class="flex items-start gap-3">
            <i data-lucide="alert-triangle" class="w-6 h-6 text-amber-600 shrink-0 mt-0.5"></i>
            <div>
                <h3 class="font-heading font-black text-base text-amber-900">Payment details to be configured — the admin must add UPI/bank details before launch</h3>
                <p class="text-sm text-amber-800 leading-relaxed mt-2">
                    EcoHost does not have a payment gateway yet, and no UPI ID, bank account or other payment details have been published for this invoice.
                    Do <strong>not</strong> send money to any UPI ID or account number you find elsewhere claiming to be EcoHost.
                    Once the admin adds the official payment details, they will appear on this page and you can pay against invoice <strong>{{ $invoice->number }}</strong> for <strong>₹{{ $invoice->amount }}</strong>.
                </p>
                <p class="text-sm text-amber-800 leading-relaxed mt-2">
                    If you have already paid by another arrangement, contact support with your invoice number — an admin will confirm the payment and activate your service.
                </p>
            </div>
        </div>
    </div>
    @endif

    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 eh-card-shadow">
        <h3 class="text-sm font-heading font-black text-[var(--eh-ink)] mb-4">What happens next</h3>
        <ol class="space-y-3 text-sm text-[var(--eh-text-muted)]">
            <li class="flex items-start gap-3">
                <span class="w-6 h-6 rounded-full bg-indigo-50 border border-indigo-100 text-[var(--eh-primary)] font-black text-xs flex items-center justify-center shrink-0">1</span>
                <span><strong class="text-[var(--eh-ink)]">Order created.</strong> Your {{ $order->plan_name }} order is saved as “Awaiting payment” — you can see it under My Services.</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="w-6 h-6 rounded-full bg-indigo-50 border border-indigo-100 text-[var(--eh-primary)] font-black text-xs flex items-center justify-center shrink-0">2</span>
                @if ($razorpayConfigured)
                    <span><strong class="text-[var(--eh-ink)]">Pay online.</strong> Use the Razorpay button above — UPI, cards and netbanking are accepted on Razorpay's secure page.</span>
                @else
                    <span><strong class="text-[var(--eh-ink)]">Pay once details are published.</strong> The official UPI/bank details will be shown on this page by the admin before launch.</span>
                @endif
            </li>
            <li class="flex items-start gap-3">
                <span class="w-6 h-6 rounded-full bg-indigo-50 border border-indigo-100 text-[var(--eh-primary)] font-black text-xs flex items-center justify-center shrink-0">3</span>
                @if ($razorpayConfigured)
                    <span><strong class="text-[var(--eh-ink)]">Payment confirmed.</strong> Your service activates automatically once Razorpay confirms the payment; if you pay another way, an admin marks the invoice paid.</span>
                @else
                    <span><strong class="text-[var(--eh-ink)]">Admin confirms payment.</strong> An admin marks the invoice paid — that is the only way your service becomes Active.</span>
                @endif
            </li>
        </ol>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('billing.services') }}" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm rounded-xl shadow-sm transition">View My Services</a>
        <a href="{{ route('billing.invoices.show', $invoice) }}" class="px-5 py-2.5 bg-white border border-[var(--eh-card-border)] text-[var(--eh-ink)] font-bold text-sm rounded-xl shadow-sm transition">View invoice</a>
    </div>
</div>
@endsection
