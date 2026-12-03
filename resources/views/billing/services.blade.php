@extends('layouts.app')

@section('title', 'My Services')

@section('content')
<div class="space-y-4 sm:space-y-5">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">My Services</h2>
            <p class="text-[var(--eh-text-muted)] text-xs sm:text-sm font-medium mt-1">Your hosting orders. A service becomes Active only after an admin confirms your payment was received.</p>
        </div>
        <a href="{{ route('billing.invoices') }}" class="px-4 py-2.5 bg-white border border-[var(--eh-card-border)] text-[var(--eh-ink)] font-bold text-xs sm:text-sm rounded-xl shadow-sm transition flex items-center space-x-2">
            <i data-lucide="receipt" class="w-4 h-4 text-[var(--eh-primary)]"></i>
            <span>My Invoices</span>
        </a>
    </div>

    @if ($orders->isEmpty())
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-8 text-center eh-card-shadow">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center mx-auto mb-3 text-[var(--eh-primary)]">
                <i data-lucide="package" class="w-6 h-6"></i>
            </div>
            <p class="text-sm font-bold text-[var(--eh-ink)]">No services yet</p>
            <p class="text-xs text-[var(--eh-text-muted)] mt-1 mb-4">Pick a hosting plan to get started — shared hosting starts at ₹39/mo.</p>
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
                            <th class="py-2.5 px-3 sm:px-4">Service</th>
                            <th class="py-2.5 px-3 sm:px-4">Term</th>
                            <th class="py-2.5 px-3 sm:px-4">Amount</th>
                            <th class="py-2.5 px-3 sm:px-4">Status</th>
                            <th class="py-2.5 px-3 sm:px-4">Renews</th>
                            <th class="py-2.5 px-3 sm:px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--eh-rule)] text-xs sm:text-sm">
                        @foreach ($orders as $order)
                            <tr class="hover:bg-[var(--eh-surface)]/50 transition">
                                <td class="py-3 px-3 sm:px-4">
                                    <span class="font-bold text-[var(--eh-ink)] block">{{ $order->plan_name }}</span>
                                    <span class="text-[11px] text-[var(--eh-text-muted)] block">{{ ucfirst($order->product) }} hosting · ordered {{ $order->created_at->format('d M Y') }}</span>
                                </td>
                                <td class="py-3 px-3 sm:px-4 font-medium text-[var(--eh-text-muted)] capitalize">{{ $order->billing_cycle }}</td>
                                <td class="py-3 px-3 sm:px-4 font-bold text-[var(--eh-ink)] whitespace-nowrap">₹{{ $order->amount }}</td>
                                <td class="py-3 px-3 sm:px-4">
                                    @if ($order->isActive())
                                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            <span>Active</span>
                                        </span>
                                    @elseif ($order->isPendingPayment())
                                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold border border-amber-200">
                                            <span>Awaiting payment</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold border border-slate-200">
                                            <span>{{ $order->statusLabel() }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 sm:px-4 text-[11px] text-[var(--eh-text-muted)] font-medium whitespace-nowrap">
                                    {{ $order->renews_at ? $order->renews_at->format('d M Y') : '—' }}
                                </td>
                                <td class="py-3 px-3 sm:px-4 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($order->latestInvoice)
                                            <a href="{{ route('billing.invoices.show', $order->latestInvoice) }}" class="text-xs font-bold text-[var(--eh-primary)] hover:underline">Invoice</a>
                                        @endif
                                        @if ($order->isActive())
                                            <form method="POST" action="{{ route('billing.orders.renew', $order) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="text-xs font-bold text-white bg-[var(--eh-primary)] hover:bg-[var(--eh-primary-dark)] px-3 py-1.5 rounded-lg transition">Renew</button>
                                            </form>
                                        @endif
                                    </div>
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
