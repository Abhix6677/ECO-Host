@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->number)

@section('content')
<div class="space-y-4 sm:space-y-5 max-w-3xl mx-auto">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">Invoice {{ $invoice->number }}</h2>
            <p class="text-[var(--eh-text-muted)] text-xs sm:text-sm font-medium mt-1">Issued {{ $invoice->created_at->format('d M Y') }} for {{ $order->plan_name }} ({{ ucfirst($order->billing_cycle) }} billing).</p>
        </div>
        @if ($invoice->isPaid())
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">Paid{{ $invoice->paid_at ? ' · ' . $invoice->paid_at->format('d M Y') : '' }}</span>
        @else
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-bold border border-amber-200">Unpaid</span>
        @endif
    </div>

    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 eh-card-shadow">
        <dl class="grid grid-cols-2 gap-x-4 gap-y-4 text-sm">
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Service</dt>
                <dd class="font-bold text-[var(--eh-ink)] mt-0.5">{{ $order->plan_name }} · {{ ucfirst($order->product) }} hosting</dd>
            </div>
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Order status</dt>
                <dd class="font-bold text-[var(--eh-ink)] mt-0.5">{{ $order->statusLabel() }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Amount</dt>
                <dd class="font-heading font-black text-xl text-[var(--eh-ink)] mt-0.5">₹{{ $invoice->amount }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Due date</dt>
                <dd class="font-bold text-[var(--eh-ink)] mt-0.5">{{ $invoice->due_date->format('d M Y') }}</dd>
            </div>
            @if ($invoice->utr_reference)
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">UPI payment reference (UTR)</dt>
                <dd class="font-mono font-bold text-[var(--eh-ink)] mt-0.5 break-all">{{ $invoice->utr_reference }}</dd>
            </div>
            @endif
            @if ($order->renews_at)
                <div>
                    <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Service renews</dt>
                    <dd class="font-bold text-[var(--eh-ink)] mt-0.5">{{ $order->renews_at->format('d M Y') }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Next term amount</dt>
                <dd class="font-bold text-[var(--eh-ink)] mt-0.5">₹{{ $order->renewal_amount }}</dd>
            </div>
        </dl>
        <p class="text-xs text-[var(--eh-text-subtle)] mt-5 pt-4 border-t border-[var(--eh-rule)]">Prices exclude applicable taxes. 7-day money-back guarantee on all hosting purchases.</p>
    </div>

    @if ($invoice->isUnpaid() && ! ($upiConfigured ?? false))
        <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 sm:p-6">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-6 h-6 text-amber-600 shrink-0 mt-0.5"></i>
                <div>
                    <h3 class="font-heading font-black text-base text-amber-900">Payment details to be configured — the admin must add UPI/bank details before launch</h3>
                    <p class="text-sm text-amber-800 leading-relaxed mt-2">
                        No UPI ID, bank account or other payment details have been published for this invoice yet.
                        Do <strong>not</strong> send money to any UPI ID or account number you find elsewhere claiming to be EcoHost.
                        The official payment details will appear on the payment-instructions page once the admin adds them.
                    </p>
                    <a href="{{ route('billing.payment-instructions', $invoice) }}" class="inline-block mt-3 text-sm font-bold text-amber-900 underline">How to pay for this invoice →</a>
                </div>
            </div>
        </div>
    @endif

    @if (auth()->user()?->is_admin)
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 eh-card-shadow">
            <h3 class="text-sm font-heading font-black text-[var(--eh-ink)]">Admin</h3>
            <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] mt-1 leading-relaxed">
                Only use this after you have actually received the payment for invoice <strong class="text-[var(--eh-ink)]">{{ $invoice->number }}</strong>.
                Marking it paid activates the customer's service. There is no undo on this page — a wrong confirmation has to be fixed in the database.
            </p>
            @if ($invoice->utr_reference)
                <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] mt-2 leading-relaxed">
                    Customer submitted UPI reference: <strong class="font-mono text-[var(--eh-ink)]">{{ $invoice->utr_reference }}</strong> — match it against the bank statement before confirming.
                </p>
            @else
                <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] mt-2 leading-relaxed">
                    No payment reference submitted yet — ask the customer for the UTR, or confirm the payment another way.
                </p>
            @endif
            @if ($invoice->isUnpaid())
                <form method="POST" action="{{ route('admin.billing.invoices.mark-paid', $invoice) }}" class="mt-4">
                    @csrf
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl shadow-sm transition transform active:scale-95">
                        Confirm payment received — mark invoice paid
                    </button>
                </form>
            @else
                <p class="text-xs font-bold text-emerald-700 mt-4">This invoice was marked paid{{ $invoice->paid_at ? ' on ' . $invoice->paid_at->format('d M Y H:i') : '' }}.</p>
            @endif
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('billing.services') }}" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm rounded-xl shadow-sm transition">My Services</a>
        <a href="{{ route('billing.invoices') }}" class="px-5 py-2.5 bg-white border border-[var(--eh-card-border)] text-[var(--eh-ink)] font-bold text-sm rounded-xl shadow-sm transition">All invoices</a>
    </div>
</div>
@endsection
