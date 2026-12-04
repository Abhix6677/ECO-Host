@extends('layouts.app')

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
        <h2 class="font-heading text-xl sm:text-2xl font-black text-[var(--eh-ink)] tracking-tight">Welcome Back</h2>
        <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] font-medium mt-1">Sign in to manage and deploy your web projects</p>
    </div>

    <!-- Login Card -->
    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 shadow-xs eh-card-shadow">
        @if (isset($errors) && $errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold space-y-1">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-3.5 sm:space-y-4" x-data="{ isSubmitting: false }" @submit="isSubmitting = true">
            @csrf

            <div>
                <label for="email" class="block text-[11px] sm:text-xs font-extrabold text-[var(--eh-ink)] uppercase tracking-wider mb-1.5">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="mail" class="w-4 h-4"></i>
                    </div>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                           placeholder="you@domain.com"
                           class="w-full pl-9 pr-3.5 py-2 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[var(--eh-ink)] placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[var(--eh-primary)] focus:ring-2 focus:ring-indigo-500/20 text-xs sm:text-sm font-semibold transition shadow-xs">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-[11px] sm:text-xs font-extrabold text-[var(--eh-ink)] uppercase tracking-wider">Password</label>
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="lock" class="w-4 h-4"></i>
                    </div>
                    <input type="password" name="password" id="password" required
                           placeholder="••••••••"
                           class="w-full pl-9 pr-3.5 py-2 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[var(--eh-ink)] placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[var(--eh-primary)] focus:ring-2 focus:ring-indigo-500/20 text-xs sm:text-sm font-semibold transition shadow-xs">
                </div>
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="w-3.5 h-3.5 rounded bg-slate-50 border-slate-300 text-[var(--eh-primary)] focus:ring-indigo-500 focus:ring-offset-0">
                    <span class="text-xs font-semibold text-slate-600">Remember this device</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-xs font-extrabold text-[var(--eh-primary)] hover:underline">Forgot password?</a>
            </div>

            <button type="submit"
                    :disabled="isSubmitting"
                    class="w-full py-2.5 sm:py-3 px-4 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] disabled:opacity-75 disabled:cursor-not-allowed text-white font-extrabold text-xs sm:text-sm rounded-xl eh-glow-button transition-all transform active:scale-[0.98] flex items-center justify-center space-x-2 shadow-md">
                <template x-if="!isSubmitting">
                    <span class="flex items-center space-x-2">
                        <span>Sign In to Console</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </span>
                </template>
                <template x-if="isSubmitting">
                    <span class="flex items-center space-x-2">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span>Authenticating...</span>
                    </span>
                </template>
            </button>
        </form>

        <div class="mt-5 flex items-center gap-3">
            <span class="flex-1 h-px bg-slate-100"></span>
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">or</span>
            <span class="flex-1 h-px bg-slate-100"></span>
        </div>

        <a href="{{ route('auth.google.redirect') }}"
           class="mt-4 w-full py-2.5 sm:py-3 px-4 bg-white border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-slate-700 font-extrabold text-xs sm:text-sm rounded-xl transition-all flex items-center justify-center space-x-2.5 shadow-xs">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47a5.53 5.53 0 0 1-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/><path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.27 14.29A7.2 7.2 0 0 1 4.89 12c0-.8.14-1.57.38-2.29V6.62H1.29a12 12 0 0 0 0 10.76l3.98-3.09z"/><path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42A11.98 11.98 0 0 0 12 0 12 12 0 0 0 1.29 6.62l3.98 3.09C6.22 6.86 8.87 4.75 12 4.75z"/></svg>
            <span>Continue with Google</span>
        </a>

        <div class="mt-5 pt-4 border-t border-slate-100 text-center">
            <p class="text-xs text-[var(--eh-text-muted)] font-medium">
                Don't have an EcoHost account?
                <a href="{{ route('register') }}" class="font-extrabold text-[var(--eh-primary)] hover:underline ml-1">Create an account</a>
            </p>
        </div>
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
