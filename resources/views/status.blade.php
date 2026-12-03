@extends('layouts.app')

@section('title', 'System Status')

@section('content')
<div class="w-full max-w-3xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <a href="{{ url('/') }}" class="flex items-center space-x-2">
            <img src="{{ asset('favicon.svg') }}" alt="EcoHost logo" class="w-8 h-8">
            <span class="font-heading font-black text-xl text-[var(--eh-ink)]">Eco<span class="text-[var(--eh-primary)]">Host</span></span>
        </a>
        <div class="flex items-center space-x-4 text-sm font-semibold text-[var(--eh-text-muted)]">
            <a href="{{ route('kb.index') }}" class="hover:text-[var(--eh-primary)]">Help centre</a>
            <a href="{{ route('support.contact') }}" class="hover:text-[var(--eh-primary)]">Support</a>
            <a href="{{ route('blog.index') }}" class="hover:text-[var(--eh-primary)]">Blog</a>
        </div>
    </div>

    <div>
        <h1 class="font-heading text-2xl sm:text-3xl font-black text-[var(--eh-ink)] tracking-tight">System status</h1>
        <p class="text-sm text-[var(--eh-text-muted)] mt-1 leading-relaxed">
            Live state of the EcoHost cluster, read from the same node records and heartbeat data the admin dashboard uses.
            Checked at {{ $checkedAt->format('d M Y, H:i') }}.
        </p>
    </div>

    {{-- Overall state: never claims "operational" unless the data supports it --}}
    <div class="rounded-2xl p-5 sm:p-6 shadow-sm border
        {{ $overallState === 'operational' ? 'bg-emerald-50 border-emerald-200' : '' }}
        {{ $overallState === 'degraded' ? 'bg-amber-50 border-amber-200' : '' }}
        {{ $overallState === 'no-nodes' ? 'bg-slate-50 border-slate-200' : '' }}">
        <div class="flex items-center gap-3">
            <span class="w-3 h-3 rounded-full shrink-0
                {{ $overallState === 'operational' ? 'bg-emerald-500' : '' }}
                {{ $overallState === 'degraded' ? 'bg-amber-500' : '' }}
                {{ $overallState === 'no-nodes' ? 'bg-slate-400' : '' }}"></span>
            <p class="font-heading font-extrabold text-lg
                {{ $overallState === 'operational' ? 'text-emerald-900' : '' }}
                {{ $overallState === 'degraded' ? 'text-amber-900' : '' }}
                {{ $overallState === 'no-nodes' ? 'text-slate-700' : '' }}">{{ $overallLabel }}</p>
        </div>
        <p class="text-sm mt-2
            {{ $overallState === 'operational' ? 'text-emerald-800' : '' }}
            {{ $overallState === 'degraded' ? 'text-amber-800' : '' }}
            {{ $overallState === 'no-nodes' ? 'text-slate-600' : '' }}">
            {{ $operationalNodes }} of {{ $totalNodes }} {{ Str::plural('node', $totalNodes) }} operational
            · {{ $activeNodes }} active in the cluster.
        </p>
    </div>

    @if ($totalNodes === 0)
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-8 text-center shadow-sm">
            <h3 class="text-lg font-heading font-black text-[var(--eh-ink)] mb-1.5">No nodes registered yet</h3>
            <p class="text-[var(--eh-text-muted)] text-sm max-w-md mx-auto leading-relaxed">
                There are currently no compute nodes in the cluster, so there is nothing to report on.
                This page will list each node and its live state once nodes are registered.
            </p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($nodes as $node)
                <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 sm:p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-heading font-extrabold text-base text-[var(--eh-ink)]">{{ $node['name'] }}</h2>
                            <p class="text-xs text-[var(--eh-text-muted)] mt-0.5">
                                Status: {{ $node['status'] }}
                                @if ($node['os_type']) · {{ $node['os_type'] }} @endif
                                @if ($node['cpu_cores']) · {{ $node['cpu_cores'] }} {{ Str::plural('core', $node['cpu_cores']) }} @endif
                            </p>
                        </div>
                        @if ($node['state'] === 'operational')
                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">Operational</span>
                        @elseif ($node['state'] === 'degraded')
                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Degraded</span>
                        @elseif ($node['state'] === 'unreachable')
                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-[11px] font-bold">Unreachable</span>
                        @else
                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">Paused</span>
                        @endif
                    </div>

                    <p class="text-sm text-[var(--eh-text)] mt-3">{{ $node['state_label'] }}</p>

                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-4 text-xs">
                        <div class="bg-slate-50 rounded-xl p-3">
                            <dt class="font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider">Heartbeat</dt>
                            <dd class="font-semibold text-[var(--eh-ink)] mt-1">
                                {{ $node['heartbeat_fresh'] ? 'Fresh' : 'Stale' }}
                            </dd>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-3">
                            <dt class="font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider">Last heartbeat</dt>
                            <dd class="font-semibold text-[var(--eh-ink)] mt-1">
                                {{ $node['last_heartbeat_at'] ? $node['last_heartbeat_at']->diffForHumans() : 'Never' }}
                            </dd>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-3">
                            <dt class="font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider">Free RAM</dt>
                            <dd class="font-semibold text-[var(--eh-ink)] mt-1">{{ number_format($node['free_ram_mb']) }} / {{ number_format($node['total_ram_mb']) }} MB</dd>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-3">
                            <dt class="font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider">Reported latency</dt>
                            <dd class="font-semibold text-[var(--eh-ink)] mt-1">
                                {{ $node['network_latency_ms'] !== null ? round($node['network_latency_ms']) . ' ms' : 'Not reported' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            @endforeach
        </div>
    @endif

    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-5 shadow-sm">
        <h2 class="font-heading font-extrabold text-base text-[var(--eh-ink)]">About this page</h2>
        <p class="text-sm text-[var(--eh-text-muted)] mt-2 leading-relaxed">
            This page shows the live state of the cluster right now. EcoHost does not record uptime history yet,
            so there is no uptime percentage or incident history to show here — only the current state of each node.
            Uptime history will be added once it is actually being recorded.
        </p>
        <p class="text-sm text-[var(--eh-text-muted)] mt-2 leading-relaxed">
            If a node is degraded or unreachable, sites on that node are moved to a healthy node by the cluster's
            failover system. If your site is affected, <a href="{{ route('support.contact') }}" class="text-[var(--eh-primary)] font-semibold hover:underline">open a support ticket</a>.
        </p>
    </div>
</div>
@endsection
