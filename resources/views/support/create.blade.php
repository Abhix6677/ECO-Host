@extends('layouts.app')

@section('title', 'New Support Ticket')

@section('content')
<div class="space-y-4 sm:space-y-5 max-w-2xl">

    <div>
        <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">New support ticket</h2>
        <p class="text-xs sm:text-sm font-medium text-[var(--eh-text-muted)] mt-0.5">We reply by email to {{ auth()->user()->email }}. EcoHost support is ticket-based — there is no live chat or phone line.</p>
    </div>

    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-6 sm:p-7 shadow-sm">
        <form method="POST" action="{{ route('support.tickets.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-xs font-bold text-[var(--eh-ink)] mb-1.5">Your name</label>
                    <input id="name" name="name" type="text" required maxlength="120"
                           value="{{ old('name', auth()->user()->name) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    @error('name')<p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="block text-xs font-bold text-[var(--eh-ink)] mb-1.5">Email address</label>
                    <input id="email" name="email" type="email" required maxlength="255"
                           value="{{ old('email', auth()->user()->email) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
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

            <div class="flex items-center gap-3">
                <button type="submit"
                        class="px-5 py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold rounded-xl text-sm shadow-md shadow-indigo-500/20 transition">
                    Create ticket
                </button>
                <a href="{{ route('support.tickets.index') }}" class="text-sm font-semibold text-[var(--eh-text-muted)] hover:text-[var(--eh-primary)]">Back to my tickets</a>
            </div>
        </form>
    </div>
</div>
@endsection
