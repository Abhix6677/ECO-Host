@extends('layouts.app')

@section('title', 'My Support Tickets')

@section('content')
<div class="space-y-4 sm:space-y-5">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">
                {{ (auth()->user()->is_admin ?? false) ? 'All support tickets' : 'My support tickets' }}
            </h2>
            <p class="text-xs sm:text-sm font-medium text-[var(--eh-text-muted)] mt-0.5">Support replies by email. Keep the conversation in the ticket so nothing gets lost.</p>
        </div>
        <a href="{{ route('support.tickets.create') }}"
           class="inline-flex items-center space-x-2 px-3.5 sm:px-4 py-2 sm:py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/20 transition shrink-0 w-fit">
            <span>New ticket</span>
        </a>
    </div>

    @if ($tickets->isEmpty())
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-8 sm:p-12 text-center shadow-sm">
            <h3 class="text-lg sm:text-xl font-heading font-black text-[var(--eh-ink)] mb-1.5">No tickets yet</h3>
            <p class="text-[var(--eh-text-muted)] text-xs sm:text-sm max-w-sm mx-auto mb-4 font-medium">
                Nothing here yet. Open a ticket when you need help with a deployment, a domain, billing, or anything else.
            </p>
            <a href="{{ route('support.tickets.create') }}"
               class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/20 transition">
                Open your first ticket
            </a>
        </div>
    @else
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl shadow-sm overflow-hidden">
            <div class="divide-y divide-slate-100">
                @foreach ($tickets as $ticket)
                    <a href="{{ route('support.tickets.show', $ticket) }}" class="flex items-center gap-4 px-4 sm:px-5 py-4 hover:bg-indigo-50/40 transition">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-[var(--eh-ink)] truncate">#{{ $ticket->id }} — {{ $ticket->subject }}</p>
                            <p class="text-xs text-[var(--eh-text-muted)] mt-0.5 truncate">
                                @if (auth()->user()->is_admin ?? false)
                                    {{ $ticket->name }} ({{ $ticket->email }}) ·
                                @endif
                                Opened {{ $ticket->created_at->diffForHumans() }} · {{ $ticket->replies_count }} {{ Str::plural('reply', $ticket->replies_count) }}
                            </p>
                        </div>
                        @if ($ticket->status === 'open')
                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Open</span>
                        @elseif ($ticket->status === 'answered')
                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">Answered</span>
                        @else
                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">Closed</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

        <div>
            {{ $tickets->links() }}
        </div>
    @endif
</div>
@endsection
