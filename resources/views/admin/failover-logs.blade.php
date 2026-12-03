@extends('layouts.app')

@section('title', 'Admin - Failover & Cluster Event Logs')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">Failover &amp; Cluster Event Logs</h1>
            <p class="text-xs font-medium text-[var(--eh-text-muted)] mt-0.5">Immutable audit log of failover events, state promotions, and automatic recoveries.</p>
        </div>
        <a href="{{ route('admin.nodes') }}" class="px-4 py-2 bg-white border border-[var(--eh-card-border)] hover:border-[var(--eh-primary)] text-slate-700 hover:text-[var(--eh-primary)] font-bold text-xs sm:text-sm rounded-xl transition shadow-xs flex items-center space-x-1.5">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Back to Cluster Nodes</span>
        </a>
    </div>

    <!-- Failover Audit Logs Table Card -->
    <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] shadow-sm overflow-hidden">
        <div class="flex items-center justify-between p-3.5 sm:p-4 border-b border-[var(--eh-rule)]">
            <div>
                <h2 class="text-sm sm:text-base font-heading font-black text-[var(--eh-ink)] flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Failover &amp; Cluster Event History
                </h2>
                <p class="text-[11px] text-[var(--eh-text-muted)] font-medium mt-0.5">Newest first · {{ $logs->total() }} event{{ $logs->total() === 1 ? '' : 's' }} recorded</p>
            </div>
            <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 text-[11px] font-bold rounded-full border border-slate-200">
                Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-[var(--eh-rule)] text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Timestamp</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Event Type</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">From Node</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">To Node</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Website</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Reason</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Downtime</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-mono">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-2.5 px-3 sm:px-4 text-slate-600">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td class="py-2.5 px-3 sm:px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                    @if($log->event_type === 'failover') bg-rose-50 text-rose-700 border border-rose-200
                                    @elseif($log->event_type === 'recovery') bg-blue-50 text-blue-700 border border-blue-200
                                    @elseif($log->event_type === 'pause') bg-purple-50 text-purple-700 border border-purple-200
                                    @elseif($log->event_type === 'resume') bg-emerald-50 text-emerald-700 border border-emerald-200
                                    @else bg-slate-100 text-slate-700 @endif">
                                    {{ strtoupper($log->event_type) }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 sm:px-4 font-semibold text-slate-700">{{ $log->fromNode ? $log->fromNode->name : 'N/A' }}</td>
                            <td class="py-2.5 px-3 sm:px-4 font-semibold text-slate-700">{{ $log->toNode ? $log->toNode->name : 'N/A' }}</td>
                            <td class="py-2.5 px-3 sm:px-4 text-slate-600">{{ $log->website ? $log->website->name : '—' }}</td>
                            <td class="py-2.5 px-3 sm:px-4 font-sans text-slate-600">{{ $log->reason }}</td>
                            <td class="py-2.5 px-3 sm:px-4 text-slate-600">{{ $log->downtime_ms ? $log->downtime_ms.'ms' : '-' }}</td>
                            <td class="py-2.5 px-3 sm:px-4 text-right">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                    @if($log->status === 'completed') bg-emerald-50 text-emerald-700
                                    @elseif($log->status === 'failed') bg-rose-50 text-rose-700
                                    @else bg-amber-50 text-amber-700 @endif">
                                    {{ strtoupper($log->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-slate-400 font-sans text-xs">
                                No failover events recorded yet. Cluster is running stably.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-3.5 sm:px-4 py-3 border-t border-[var(--eh-rule)]">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
