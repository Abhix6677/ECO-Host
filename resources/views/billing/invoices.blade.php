@extends('layouts.app')

@section('title', 'My Invoices')

@section('content')
<div class="space-y-4 sm:space-y-5">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">My Invoices</h2>
            <p class="text-[var(--eh-text-muted)] text-xs sm:text-sm font-medium mt-1">Every invoice for your orders. An invoice is marked Paid only after an admin confirms the payment was received.</p>
        </div>
        <a href="{{ route('billing.services') }}" class="px-4 py-2.5 bg-white border border-[var(--eh-card-border)] text-[var(--eh-ink)] font-bold text-xs sm:text-sm rounded-xl shadow-sm transition flex items-center space-x-2">
            <i data-lucide="package" class="w-4 h-4 text-[var(--eh-primary)]"></i>
            <span>My Services</span>
        </a>
    </div>

    @if ($invoices->isEmpty())
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-8 text-center eh-card-shadow">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center mx-auto mb-3 text-[var(--eh-primary)]">
                <i data-lucide="receipt" class="w-6 h-6"></i>
            </div>
            <p class="text-sm font-bold text-[var(--eh-ink)]">No invoices yet</p>
            <p class="text-xs text-[var(--eh-text-muted)] mt-1 mb-4">Invoices appear here as soon as you place an order.</p>
            <a href="{{ route('hosting.shared') }}" class="inline-flex items-center space-x-1.5 text-xs font-bold text-white bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] px-4 py-2.5 rounded-xl shadow-md">
                <span>Browse hosting plans</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    @else
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-3.5 sm:p-5 shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[var(--eh-rule)] text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">
                            <th class="py-2.5 px-3 sm:px-4">Invoice</th>
                            <th class="py-2.5 px-3 sm:px-4">Service</th>
                            <th class="py-2.5 px-3 sm:px-4">Amount</th>
                            <th class="py-2.5 px-3 sm:px-4">Status</th>
                            <th class="py-2.5 px-3 sm:px-4">Due date</th>
                            <th class="py-2.5 px-3 sm:px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--eh-rule)] text-xs sm:text-sm">
                        @foreach ($invoices as $invoice)
                            <tr class="hover:bg-[var(--eh-surface)]/50 transition">
                                <td class="py-3 px-3 sm:px-4 font-mono font-bold text-[var(--eh-ink)] whitespace-nowrap">{{ $invoice->number }}</td>
                                <td class="py-3 px-3 sm:px-4 font-medium text-[var(--eh-text-muted)]">{{ $invoice->order->plan_name ?? '—' }}</td>
                                <td class="py-3 px-3 sm:px-4 font-bold text-[var(--eh-ink)] whitespace-nowrap">₹{{ $invoice->amount }}</td>
                                <td class="py-3 px-3 sm:px-4">
                                    @if ($invoice->isPaid())
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">Paid</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold border border-amber-200">Unpaid</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 sm:px-4 text-[11px] text-[var(--eh-text-muted)] font-medium whitespace-nowrap">{{ $invoice->due_date->format('d M Y') }}</td>
                                <td class="py-3 px-3 sm:px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('billing.invoices.show', $invoice) }}" class="text-xs font-bold text-[var(--eh-primary)] hover:underline">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
