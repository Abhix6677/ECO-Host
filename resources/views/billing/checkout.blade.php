@extends('layouts.app')

@section('title', 'Checkout — ' . $plan['name'])

@section('content')
<div class="space-y-4 sm:space-y-5 max-w-3xl mx-auto">
    <div>
        <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">Checkout</h2>
        <p class="text-[var(--eh-text-muted)] text-xs sm:text-sm font-medium mt-1">Review your plan, pick a billing term and confirm your order. No payment is taken on this page.</p>
    </div>

    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 eh-card-shadow">
        <div class="flex items-start justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-100 text-[var(--eh-primary)] font-extrabold text-[10px] sm:text-[11px] uppercase tracking-wider">{{ $plan['product'] }} hosting</span>
                <h3 class="text-base sm:text-lg font-heading font-black text-[var(--eh-ink)] mt-2">{{ $plan['name'] }}</h3>
                <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] mt-1">{{ $plan['tagline'] }}</p>
            </div>
            <div class="text-right shrink-0">
                <div class="text-2xl sm:text-3xl font-heading font-black text-[var(--eh-ink)]">₹{{ $plan['price'] }}<span class="text-sm font-semibold text-[var(--eh-text-muted)]">/mo</span></div>
                @if ($plan['renewal_price'])
                    <p class="text-[11px] text-[var(--eh-text-subtle)] mt-1">renews at ₹{{ $plan['renewal_price'] }}/mo</p>
                @endif
            </div>
        </div>

        <ul class="space-y-2.5 text-sm text-[var(--eh-text)] font-medium mt-6 pt-5 border-t border-[var(--eh-rule)]">
            @foreach ($plan['features'] as $feature)
                <li class="flex items-start space-x-3">
                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3] mt-0.5"></i>
                    <span>{{ $feature }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <form method="POST" action="{{ route('checkout.store', $plan['slug']) }}" class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 eh-card-shadow space-y-5">
        @csrf

        <div>
            <h4 class="text-sm font-heading font-black text-[var(--eh-ink)] mb-3">Billing term</h4>
            <div class="space-y-3">
                <label class="flex items-start gap-3 p-4 rounded-xl border {{ $cycle === 'monthly' ? 'border-[var(--eh-primary)] bg-indigo-50/40' : 'border-[var(--eh-card-border)]' }} cursor-pointer transition">
                    <input type="radio" name="billing_cycle" value="monthly" {{ $cycle === 'monthly' ? 'checked' : '' }} class="mt-1 accent-indigo-600">
                    <span class="flex-1">
                        <span class="block font-bold text-sm text-[var(--eh-ink)]">Monthly — ₹{{ $plan['price'] }}/mo</span>
                        <span class="block text-xs text-[var(--eh-text-muted)] mt-0.5">Billed monthly · cancel anytime. @if ($plan['renewal_price']) Renews at ₹{{ $plan['renewal_price'] }}/mo. @endif Due today: <strong class="text-[var(--eh-ink)]">₹{{ $plan['price'] }}</strong></span>
                    </span>
                </label>

                @if ($plan['triennial_price'])
                    <label class="flex items-start gap-3 p-4 rounded-xl border {{ $cycle === 'triennial' ? 'border-[var(--eh-primary)] bg-indigo-50/40' : 'border-[var(--eh-card-border)]' }} cursor-pointer transition">
                        <input type="radio" name="billing_cycle" value="triennial" {{ $cycle === 'triennial' ? 'checked' : '' }} class="mt-1 accent-indigo-600">
                        <span class="flex-1">
                            <span class="block font-bold text-sm text-[var(--eh-ink)]">Triennial — ₹{{ $plan['triennial_price'] }}/mo @if ($plan['triennial_price'] < $plan['price'])<span class="ml-1 px-2 py-0.5 rounded-full bg-emerald-500 text-white text-[10px] font-black uppercase">Save {{ (int) floor((1 - $plan['triennial_price'] / $plan['price']) * 100) }}%</span>@endif</span>
                            <span class="block text-xs text-[var(--eh-text-muted)] mt-0.5">Billed once for 36 months. @if ($plan['renewal_price']) Renews at ₹{{ $plan['renewal_price'] }}/mo. @endif Due today: <strong class="text-[var(--eh-ink)]">₹{{ number_format($plan['triennial_price'] * 36) }}</strong> upfront</span>
                        </span>
                    </label>
                @endif
            </div>
            @error('billing_cycle')
                <p class="text-xs text-rose-600 font-semibold mt-2">{{ $message }}</p>
            @enderror
        </div>

        <div class="rounded-xl bg-[var(--eh-surface)] border border-[var(--eh-card-border)] p-4 flex items-start gap-3">
            <i data-lucide="info" class="w-5 h-5 text-[var(--eh-primary)] shrink-0 mt-0.5"></i>
            <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] leading-relaxed">
                <strong class="text-[var(--eh-ink)]">How payment works:</strong>
                @if ($razorpayConfigured)
                    confirming creates your order and an unpaid invoice. The next page lets you pay online with Razorpay (UPI, cards, netbanking) — your service activates automatically once the payment is confirmed. Prices exclude applicable taxes. 7-day money-back guarantee.
                @elseif ($upiConfigured ?? false)
                    confirming creates your order and an unpaid invoice. The next page lets you pay by UPI — scan the QR code or tap the payment link, then submit your payment reference. Your service is activated after an admin confirms the payment was received. Prices exclude applicable taxes. 7-day money-back guarantee.
                @else
                    confirming creates your order and an unpaid invoice. EcoHost has no payment gateway yet, so the next page explains how to pay — and your service is activated only after an admin confirms the payment was received. Prices exclude applicable taxes. 7-day money-back guarantee.
                @endif
            </p>
        </div>

        <div class="flex items-center justify-between gap-3 pt-1">
            <a href="{{ route('hosting.' . $plan['product']) }}" class="text-xs sm:text-sm font-bold text-[var(--eh-text-muted)] hover:text-[var(--eh-primary)]">← Back to plans</a>
            <button type="submit" class="px-6 py-3 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-extrabold text-sm rounded-xl eh-glow-button shadow-md transition transform active:scale-95">
                Confirm order
            </button>
        </div>
    </form>
</div>
@endsection
