@extends('layouts.app')

@section('title', 'Contact Support')

@section('content')
<div class="w-full max-w-2xl mx-auto space-y-5">

    {{-- Public header (the guest layout has no nav) --}}
    <div class="flex items-center justify-between">
        <a href="{{ url('/') }}" class="flex items-center space-x-2">
            <img src="{{ asset('favicon.svg') }}" alt="EcoHost logo" class="w-8 h-8">
            <span class="font-heading font-black text-xl text-[var(--eh-ink)]">Eco<span class="text-[var(--eh-primary)]">Host</span></span>
        </a>
        <div class="flex items-center space-x-4 text-sm font-semibold text-[var(--eh-text-muted)]">
            <a href="{{ route('kb.index') }}" class="hover:text-[var(--eh-primary)]">Help centre</a>
            <a href="{{ route('blog.index') }}" class="hover:text-[var(--eh-primary)]">Blog</a>
            <a href="{{ route('status') }}" class="hover:text-[var(--eh-primary)]">Status</a>
        </div>
    </div>

    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-6 sm:p-8 shadow-sm">
        <h1 class="font-heading text-2xl font-black text-[var(--eh-ink)] tracking-tight">Contact support</h1>
        <p class="text-sm text-[var(--eh-text-muted)] mt-1 leading-relaxed">
            Tell us what you need help with. Your message opens a support ticket and we reply by email — please use an address you check.
            EcoHost does not offer live chat or phone support yet; the ticket system is how every request is handled.
        </p>

        @if (session('success'))
            <div class="mt-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('support.tickets.store') }}" class="mt-6 space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-xs font-bold text-[var(--eh-ink)] mb-1.5">Your name</label>
                    <input id="name" name="name" type="text" required maxlength="120"
                           value="{{ old('name', auth()->user()->name ?? '') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                           placeholder="Your full name">
                    @error('name')<p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="block text-xs font-bold text-[var(--eh-ink)] mb-1.5">Email address</label>
                    <input id="email" name="email" type="email" required maxlength="255"
                           value="{{ old('email', auth()->user()->email ?? '') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                           placeholder="you@example.com">
                    @error('email')<p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="subject" class="block text-xs font-bold text-[var(--eh-ink)] mb-1.5">Subject</label>
                <input id="subject" name="subject" type="text" required maxlength="200"
                       value="{{ old('subject') }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                       placeholder="e.g. My deployment failed, or: Please migrate my site">
                @error('subject')<p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="message" class="block text-xs font-bold text-[var(--eh-ink)] mb-1.5">Message</label>
                <textarea id="message" name="message" rows="6" required maxlength="10000"
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                          placeholder="Describe the problem, or — for a free migration — your current host, your site URL, and where your files are.">{{ old('message') }}</textarea>
                @error('message')<p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>@enderror
            </div>

            <button type="submit"
                    class="w-full py-3 px-4 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold rounded-xl text-sm shadow-md shadow-indigo-500/20 transition">
                Open a support ticket
            </button>
        </form>

        <p class="text-xs text-[var(--eh-text-subtle)] mt-4 leading-relaxed">
            Do not include passwords or payment details in your message. If you already have an account,
            <a href="{{ route('login') }}" class="text-[var(--eh-primary)] font-semibold hover:underline">sign in</a>
            to see your tickets and replies in one place.
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <a href="{{ route('kb.index') }}" class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 shadow-sm hover:border-indigo-200 transition block">
            <p class="font-bold text-sm text-[var(--eh-ink)]">Help centre</p>
            <p class="text-xs text-[var(--eh-text-muted)] mt-1 leading-relaxed">Step-by-step guides for deploying, domains, SSL, billing, and the cluster.</p>
        </a>
        <a href="{{ route('status') }}" class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 shadow-sm hover:border-indigo-200 transition block">
            <p class="font-bold text-sm text-[var(--eh-ink)]">System status</p>
            <p class="text-xs text-[var(--eh-text-muted)] mt-1 leading-relaxed">Live node health, straight from the cluster — including when something is down.</p>
        </a>
    </div>
</div>
@endsection
