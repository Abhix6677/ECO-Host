@extends('layouts.app')

@section('title', 'Ticket #' . $ticket->id)

@section('content')
<div class="space-y-4 sm:space-y-5 max-w-3xl">

    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
        <div>
            <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">#{{ $ticket->id }} — {{ $ticket->subject }}</h2>
            <p class="text-xs sm:text-sm font-medium text-[var(--eh-text-muted)] mt-0.5">
                Opened by {{ $ticket->name }} ({{ $ticket->email }}) · {{ $ticket->created_at->diffForHumans() }}
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if ($ticket->status === 'open')
                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Open</span>
            @elseif ($ticket->status === 'answered')
                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">Answered</span>
            @else
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">Closed</span>
            @endif
            @if (!$ticket->isClosed())
                <form method="POST" action="{{ route('support.tickets.close', $ticket) }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition">Close ticket</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Original message --}}
    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 shadow-sm">
        <p class="text-xs font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider mb-2">{{ $ticket->name }} · {{ $ticket->created_at->format('d M Y, H:i') }}</p>
        <p class="text-sm text-[var(--eh-text)] leading-relaxed whitespace-pre-line">{{ $ticket->message }}</p>
    </div>

    {{-- Replies --}}
    @foreach ($ticket->replies as $reply)
        <div class="rounded-2xl p-5 sm:p-6 shadow-sm border {{ $reply->isFromAdmin() ? 'bg-indigo-50/60 border-indigo-100' : 'bg-white border-[var(--eh-card-border)]' }}">
            <p class="text-xs font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider mb-2">
                {{ $reply->author_name }}{{ $reply->isFromAdmin() ? ' · EcoHost Support' : '' }} · {{ $reply->created_at->format('d M Y, H:i') }}
            </p>
            <p class="text-sm text-[var(--eh-text)] leading-relaxed whitespace-pre-line">{{ $reply->message }}</p>
        </div>
    @endforeach

    @if (!$ticket->isClosed())
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 shadow-sm">
            <form method="POST" action="{{ route('support.tickets.reply', $ticket) }}" class="space-y-3">
                @csrf
                <label for="message" class="block text-xs font-bold text-[var(--eh-ink)]">Add a reply</label>
                <textarea id="message" name="message" rows="4" required maxlength="10000"
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                          placeholder="Write your reply…">{{ old('message') }}</textarea>
                @error('message')<p class="text-xs text-rose-600 font-semibold">{{ $message }}</p>@enderror
                <button type="submit"
                        class="px-5 py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold rounded-xl text-sm shadow-md shadow-indigo-500/20 transition">
                    Send reply
                </button>
            </form>
        </div>
    @else
        <p class="text-sm text-[var(--eh-text-muted)]">This ticket is closed. Open a new ticket if the issue comes back.</p>
    @endif

    <a href="{{ route('support.tickets.index') }}" class="inline-block text-sm font-semibold text-[var(--eh-primary)] hover:underline">← Back to tickets</a>
</div>
@endsection
