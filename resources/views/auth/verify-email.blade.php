@extends('layouts.guest')

@section('content')
<div class="w-full max-w-sm sm:max-w-md my-auto">
    <!-- Brand & Heading -->
    <div class="text-center mb-5 sm:mb-6">
        <a href="/" class="inline-flex items-center space-x-2.5 mb-3.5 group">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full overflow-hidden shadow-md shadow-indigo-500/25 group-hover:scale-105 transition-transform duration-200">
                <img src="{{ asset('favicon.svg') }}" alt="EcoHost Logo" class="w-full h-full object-contain">
            </div>
            <div class="text-left">
                <span class="font-heading font-black text-xl sm:text-2xl tracking-tight text-[var(--eh-ink)]">
                    Eco<span class="text-[var(--eh-primary)]">Host</span>
                </span>
                <span class="block text-[9px] text-[var(--eh-text-subtle)] font-bold tracking-widest uppercase -mt-0.5">
                    Cloud Platform
                </span>
            </div>
        </a>
        <h2 class="font-heading text-xl sm:text-2xl font-black text-[var(--eh-ink)] tracking-tight">Verify your email</h2>
        <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] font-medium mt-1">One last step before your dashboard unlocks</p>
    </div>

    <!-- Verify Card -->
    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 shadow-xs eh-card-shadow text-center">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-indigo-50 border border-indigo-100 text-[var(--eh-primary)] flex items-center justify-center mb-4">
            <i data-lucide="mail-check" class="w-6 h-6"></i>
        </div>
        <p class="text-sm text-[var(--eh-text)] leading-relaxed font-medium">
            We sent a verification link to<br>
            <strong class="text-[var(--eh-ink)]">{{ auth()->user()->email ?? '' }}</strong>.<br>
            Click the link in that email to unlock your EcoHost dashboard.
        </p>
        <p class="text-xs text-[var(--eh-text-muted)] mt-3">Didn't get it? Check your spam folder, or request a new link below.</p>

        @if (session('success'))
            <div class="mt-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mt-5">
            @csrf
            <button type="submit"
                    class="w-full py-2.5 sm:py-3 px-4 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-extrabold text-xs sm:text-sm rounded-xl eh-glow-button transition-all transform active:scale-[0.98] flex items-center justify-center space-x-2 shadow-md">
                <span>Resend verification email</span>
                <i data-lucide="send" class="w-3.5 h-3.5"></i>
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="text-xs font-bold text-slate-400 hover:text-slate-600 transition">Log out</button>
        </form>
    </div>

    <!-- Security Badges Below Card -->
    <div class="mt-6 flex items-center justify-center space-x-4 text-xs font-semibold text-slate-400">
        <span class="flex items-center gap-1.5">
            <i data-lucide="lock" class="w-3.5 h-3.5 text-emerald-500"></i>
            <span>256-bit SSL Encrypted</span>
        </span>
        <span>•</span>
        <span class="flex items-center gap-1.5">
            <i data-lucide="shield-check" class="w-3.5 h-3.5 text-indigo-500"></i>
            <span>Live node status</span>
        </span>
    </div>
</div>
@endsection
