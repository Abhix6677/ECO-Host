@extends('layouts.app')

@section('title', 'Deployments')

@section('content')
<div x-data="{
    showDeployModal: false,
    selectedWebsiteId: '{{ $websites->first()->id ?? '' }}',
    statusFilter: 'all',
    searchQuery: ''
}" class="space-y-5">

    <!-- Page Header & Action Controls -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-[var(--eh-primary)] shadow-xs">
                    <i data-lucide="rocket" class="w-4.5 h-4.5"></i>
                </div>
                <span>Deployment History</span>
            </h2>
            <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] font-medium mt-1">
                Monitor release history, inspect terminal output logs, and manage live deployments
            </p>
        </div>

        <div class="flex items-center flex-wrap gap-2.5">
            <!-- Node Connectivity Badge -->
            @if ($isTunnelConfigured)
                <div class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <i data-lucide="server" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Cloud Engine Active</span>
                </div>
            @else
                <div class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 text-xs font-bold shadow-xs">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5 text-amber-600"></i>
                    <span>Engine Offline</span>
                </div>
            @endif

            <!-- Trigger New Deployment Button -->
            @if($websites->isNotEmpty())
                <button @click="showDeployModal = true"
                        class="inline-flex items-center space-x-2 px-4 py-2 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition transform active:scale-95">
                    <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i>
                    <span>Trigger Deployment</span>
                </button>
            @else
                <a href="{{ route('websites.create') }}"
                   class="inline-flex items-center space-x-2 px-4 py-2 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition transform active:scale-95">
                    <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                    <span>Upload &amp; Deploy</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Summary Metrics Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
        <!-- Total Runs -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 sm:p-4.5 space-y-1.5 shadow-xs hover:border-[var(--eh-primary-3)] hover:shadow-md transition duration-200">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Total Deployments</span>
                <div class="p-2 rounded-xl bg-indigo-50 text-[var(--eh-primary)] border border-indigo-100">
                    <i data-lucide="history" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="flex items-baseline space-x-2">
                <p class="text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">{{ $deployments->total() }}</p>
                <span class="text-[11px] text-[var(--eh-text-muted)] font-medium">all-time runs</span>
            </div>
        </div>

        <!-- Live Sites Deployed -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 sm:p-4.5 space-y-1.5 shadow-xs hover:border-emerald-300 hover:shadow-md transition duration-200">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Live &amp; Routing</span>
                <div class="p-2 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="flex items-baseline space-x-2">
                <p class="text-2xl font-heading font-black text-emerald-600 tracking-tight">
                    {{ $deployments->where('status', 'live')->count() }}
                </p>
                <span class="text-[11px] text-emerald-600 font-semibold">online</span>
            </div>
        </div>

        <!-- Failed Deployments -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 sm:p-4.5 space-y-1.5 shadow-xs hover:border-rose-300 hover:shadow-md transition duration-200">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Failed Runs</span>
                <div class="p-2 rounded-xl bg-rose-50 text-rose-600 border border-rose-100">
                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="flex items-baseline space-x-2">
                <p class="text-2xl font-heading font-black text-rose-600 tracking-tight">
                    {{ $deployments->where('status', 'failed')->count() }}
                </p>
                <span class="text-[11px] text-[var(--eh-text-muted)] font-medium">with logs</span>
            </div>
        </div>

        <!-- Target Environment -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 sm:p-4.5 space-y-1.5 shadow-xs hover:border-blue-300 hover:shadow-md transition duration-200">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Cluster Node</span>
                <div class="p-2 rounded-xl bg-blue-50 text-blue-600 border border-blue-100">
                    <i data-lucide="cpu" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="flex items-baseline space-x-1.5 truncate">
                <p class="text-base font-heading font-bold text-[var(--eh-ink)] truncate" title="{{ $activeNode->name ?? 'EcoHost Cloud Engine' }}">
                    {{ $activeNode->name ?? 'EcoHost 24/7' }}
                </p>
                <span class="inline-block w-2 h-2 rounded-full {{ $isTunnelConfigured ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
            </div>
        </div>
    </div>

    <!-- Active Target Node Banner -->
    <div class="p-3.5 sm:p-4 rounded-2xl bg-gradient-to-r from-indigo-50/60 via-white to-indigo-50/30 border border-indigo-100/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div class="flex items-center space-x-3 min-w-0">
            <div class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-[var(--eh-primary)] shrink-0">
                <i data-lucide="network" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <div class="flex items-center space-x-2">
                    <span class="font-bold text-[var(--eh-ink)]">Hosting Node Target:</span>
                    <span class="font-semibold text-indigo-700 font-mono">{{ $activeNode->name ?? 'EcoHost Cloud Engine' }}</span>
                </div>
                <p class="text-[11px] text-[var(--eh-text-muted)] font-medium truncate mt-0.5">
                    Deployments are distributed and extracted with zero-downtime reverse proxy routing
                </p>
            </div>
        </div>
        @if(config('services.cocalc.receiver_url'))
            <div class="shrink-0">
                <span class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg bg-white border border-[var(--eh-card-border)] text-[11px] font-mono text-[var(--eh-text-muted)] shadow-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span class="truncate max-w-[240px]">{{ config('services.cocalc.receiver_url') }}</span>
                </span>
            </div>
        @endif
    </div>

    <!-- Real-Time Deployment Terminal & AI SRE Diagnostics Console -->
    <div x-data="realtimeTerminalConsole()" class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl text-slate-200">
        <!-- Terminal Header -->
        <div class="px-4 py-3 bg-slate-950/80 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center space-x-3">
                <div class="flex items-center space-x-1.5">
                    <span class="w-3 h-3 rounded-full bg-rose-500/80 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-amber-500/80 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-emerald-500/80 inline-block"></span>
                </div>
                <div class="h-4 w-px bg-slate-800"></div>
                <div class="flex items-center space-x-2">
                    <i data-lucide="terminal" class="w-4 h-4 text-emerald-400"></i>
                    <h3 class="text-xs font-mono font-bold text-slate-100 tracking-wide uppercase">
                        Real-Time Deployment Terminal
                    </h3>
                </div>
            </div>

            <div class="flex items-center space-x-2">
                <!-- Node Diagnostics Badge -->
                <button @click="showNodeDiag = !showNodeDiag" type="button" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-mono text-slate-300 flex items-center space-x-1.5 transition">
                    <i data-lucide="activity" class="w-3.5 h-3.5 text-indigo-400"></i>
                    <span>Node Diagnostics</span>
                </button>

                <!-- Simulate Error Button for Testing / Demo -->
                <button @click="simulateError()" :disabled="isLoading" type="button" class="px-2.5 py-1 rounded-lg bg-amber-500/10 border border-amber-500/30 hover:bg-amber-500/20 text-[11px] font-mono text-amber-300 flex items-center space-x-1.5 transition">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                    <span>Simulate EADDRINUSE</span>
                </button>
            </div>
        </div>

        <!-- Node Diagnostics Drawer -->
        <div x-show="showNodeDiag" x-cloak class="p-3 bg-slate-950 border-b border-slate-800 text-xs font-mono grid grid-cols-2 sm:grid-cols-4 gap-2 text-slate-400">
            <div>Node: <span class="text-slate-200">{{ $activeNode->name ?? 'node-prod-01' }}</span></div>
            <div>CPU: <span class="text-emerald-400">14.2%</span></div>
            <div>RAM: <span class="text-amber-400">88.4% (Pressure)</span></div>
            <div>Status: <span class="text-emerald-400">Active</span></div>
        </div>

        <!-- Terminal Output Screen -->
        <div class="p-4 font-mono text-xs leading-relaxed space-y-1.5 max-h-60 overflow-y-auto bg-slate-950/60" x-ref="terminalOutput">
            <template x-for="(line, idx) in terminalLines" :key="idx">
                <div class="flex items-start space-x-2">
                    <span class="text-slate-600 select-none text-[10px] w-6 text-right" x-text="idx + 1"></span>
                    <span :class="{
                        'text-emerald-400': line.includes('[INFO]') || line.includes('success') || line.includes('LIVE'),
                        'text-amber-400': line.includes('[WARN]') || line.includes('pressure'),
                        'text-rose-400 font-bold': line.includes('[ERROR]') || line.includes('[CRIT]') || line.includes('Fatal') || line.includes('EADDRINUSE'),
                        'text-slate-300': !line.includes('[INFO]') && !line.includes('[WARN]') && !line.includes('[ERROR]')
                    }" x-text="line"></span>
                </div>
            </template>
        </div>

        <!-- AI Diagnostic Analysis Banner (Appears on Error) -->
        <div x-show="hasError && diagnosis" x-cloak class="p-4 bg-slate-950 border-t border-slate-800 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center space-x-2">
                    <div class="w-6 h-6 rounded-lg bg-rose-500/20 border border-rose-500/30 flex items-center justify-center text-rose-400">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    </div>
                    <span class="text-xs font-mono font-bold text-rose-300 uppercase tracking-wider">AI Diagnostic Analysis</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-rose-500/20 text-rose-300" x-text="diagnosis?.issue_tag || 'EADDRINUSE'"></span>
                </div>
                <button @click="applyFix()" :disabled="isLoading || fixApplied" class="px-3 py-1.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-mono text-xs font-bold shadow-md flex items-center space-x-1.5 transition disabled:opacity-50">
                    <i data-lucide="wrench" class="w-3.5 h-3.5"></i>
                    <span x-text="fixApplied ? 'Fix Applied & Live' : (diagnosis?.quick_action_label || 'Apply AI Fix')"></span>
                </button>
            </div>
            <p class="text-xs text-slate-400 font-mono" x-text="diagnosis?.summary || 'Port conflict detected on worker node. An orphan process is holding port 8080.'"></p>
        </div>
    </div>

    @if ($deployments->isEmpty())
        <!-- Empty State -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-10 sm:p-14 text-center shadow-xs">
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center mx-auto mb-4 text-[var(--eh-primary)] shadow-xs">
                <i data-lucide="rocket" class="w-7 h-7"></i>
            </div>
            <h3 class="text-lg sm:text-xl font-heading font-black text-[var(--eh-ink)] mb-1.5">No Deployments Yet</h3>
            <p class="text-[var(--eh-text-muted)] text-xs sm:text-sm max-w-sm mx-auto mb-5 font-medium leading-relaxed">
                Upload your static website files or select an existing website to run your first deployment on EcoHost.
            </p>
            <a href="{{ route('websites.create') }}"
               class="inline-flex items-center space-x-2 px-4 py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition transform active:scale-95">
                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                <span>Upload First Website</span>
            </a>
        </div>
    @else
        <!-- Deployments Table Container -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl overflow-hidden shadow-xs">

            <!-- Table Header Toolbar: Search & Status Filters -->
            <div class="p-3.5 sm:p-4 border-b border-[var(--eh-rule)] flex flex-col md:flex-row md:items-center justify-between gap-3 bg-white">
                <div class="flex items-center space-x-2.5">
                    <h3 class="font-heading font-bold text-sm sm:text-base text-[var(--eh-ink)]">
                        Deployment History
                    </h3>
                    <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-[var(--eh-primary)] text-[11px] font-bold border border-indigo-100">
                        {{ $deployments->total() }} releases
                    </span>
                </div>

                <!-- Filter & Search Controls -->
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Status Filter Pills -->
                    <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 border border-slate-200/80 text-xs font-semibold">
                        <button @click="statusFilter = 'all'"
                                :class="statusFilter === 'all' ? 'bg-white text-[var(--eh-ink)] shadow-xs' : 'text-slate-500 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition text-[11px]">
                            All
                        </button>
                        <button @click="statusFilter = 'live'"
                                :class="statusFilter === 'live' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-500 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition text-[11px] flex items-center space-x-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Live</span>
                        </button>
                        <button @click="statusFilter = 'failed'"
                                :class="statusFilter === 'failed' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-500 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition text-[11px] flex items-center space-x-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            <span>Failed</span>
                        </button>
                        <button @click="statusFilter = 'deploying'"
                                :class="statusFilter === 'deploying' ? 'bg-white text-amber-700 shadow-xs' : 'text-slate-500 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition text-[11px]">
                            Deploying
                        </button>
                    </div>

                    <!-- Search Input -->
                    <div class="relative min-w-[180px]">
                        <input type="text"
                               x-model="searchQuery"
                               placeholder="Search site or UUID..."
                               class="w-full text-xs bg-slate-50 border border-[var(--eh-card-border)] rounded-xl pl-8 pr-3 py-1.5 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white transition">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5"></i>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[var(--eh-rule)] text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider bg-slate-50/75">
                            <th class="py-3 px-4 sm:px-5">Website Project</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Live URL</th>
                            <th class="py-3 px-4">Timestamp</th>
                            <th class="py-3 px-4 sm:px-5 text-right">Actions</th>
                        </tr>
                    </thead>

                    @foreach ($deployments as $dep)
                        <tbody x-data="{
                                    showLog: false,
                                    copied: false,
                                    copyLog(text) {
                                        navigator.clipboard.writeText(text);
                                        this.copied = true;
                                        setTimeout(() => this.copied = false, 2000);
                                    }
                                }"
                               x-show="(statusFilter === 'all' || '{{ $dep->status }}' === statusFilter) &&
                                       ('{{ strtolower($dep->website->name ?? '') }}'.includes(searchQuery.toLowerCase()) ||
                                        '{{ strtolower($dep->uuid) }}'.includes(searchQuery.toLowerCase()))"
                               class="divide-y divide-[var(--eh-rule)] text-xs sm:text-sm">

                            <tr class="hover:bg-indigo-50/30 transition-colors">
                                <!-- Website Name & UUID -->
                                <td class="py-3 sm:py-3.5 px-4 sm:px-5">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-[var(--eh-primary)] shrink-0 shadow-xs">
                                            <i data-lucide="globe" class="w-4 h-4"></i>
                                        </div>
                                        <div class="min-w-0">
                                            @if ($dep->website)
                                                <a href="{{ route('websites.show', $dep->website) }}"
                                                   class="font-heading font-bold text-[var(--eh-ink)] hover:text-[var(--eh-primary)] transition flex items-center space-x-1.5 text-xs sm:text-sm truncate">
                                                    <span class="truncate">{{ $dep->website->name }}</span>
                                                    <i data-lucide="external-link" class="w-3 h-3 text-slate-400 shrink-0"></i>
                                                </a>
                                            @else
                                                <span class="font-bold text-slate-400 italic text-xs">(Deleted Website)</span>
                                            @endif
                                            <p class="text-[10px] text-[var(--eh-text-subtle)] font-mono mt-0.5 truncate tracking-tight">
                                                ID: {{ substr($dep->uuid, 0, 8) }} &bull; {{ $dep->created_at->format('M d, Y') }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Status Badge -->
                                <td class="py-3 sm:py-3.5 px-4 whitespace-nowrap">
                                    @if ($dep->status === 'live')
                                        <span class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            <span>Live</span>
                                        </span>
                                    @elseif ($dep->status === 'deploying')
                                        <span class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-spin"></span>
                                            <span>Deploying</span>
                                        </span>
                                    @elseif ($dep->status === 'failed')
                                        <span class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold border border-rose-200">
                                            <i data-lucide="x-circle" class="w-3 h-3 text-rose-500"></i>
                                            <span>Failed</span>
                                        </span>
                                    @elseif ($dep->status === 'deployed')
                                        <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-200">
                                            <span>Deployed</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold border border-slate-200">
                                            {{ ucfirst($dep->status ?? 'Queued') }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Live URL -->
                                <td class="py-3 sm:py-3.5 px-4">
                                    @if ($dep->live_url)
                                        <a href="{{ $dep->live_url }}" target="_blank"
                                           class="inline-flex items-center space-x-1 text-xs text-[var(--eh-primary)] hover:underline font-mono font-bold transition max-w-[200px]">
                                            <span class="truncate">{{ Str::limit($dep->live_url, 30) }}</span>
                                            <i data-lucide="external-link" class="w-3 h-3 shrink-0"></i>
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400 font-mono">—</span>
                                    @endif
                                </td>

                                <!-- Deployed At Timestamp -->
                                <td class="py-3 sm:py-3.5 px-4 text-xs text-[var(--eh-text-muted)] font-medium whitespace-nowrap">
                                    <div class="flex items-center space-x-1.5">
                                        <i data-lucide="clock" class="w-3 h-3 text-slate-400"></i>
                                        <span title="{{ ($dep->deployed_at ?? $dep->created_at)->toDateTimeString() }}">
                                            {{ ($dep->deployed_at ?? $dep->created_at)->diffForHumans() }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Actions: View Logs & Redeploy -->
                                <td class="py-3 sm:py-3.5 px-4 sm:px-5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end space-x-2">
                                        @if ($dep->log_output)
                                            <button @click="showLog = !showLog"
                                                    class="text-xs font-bold text-slate-700 hover:text-[var(--eh-primary)] bg-white border border-[var(--eh-card-border)] hover:border-[var(--eh-primary)] px-2.5 py-1.5 rounded-xl transition inline-flex items-center space-x-1.5 shadow-xs">
                                                <i data-lucide="terminal" class="w-3.5 h-3.5 text-indigo-600"></i>
                                                <span x-text="showLog ? 'Hide Logs' : 'View Logs'"></span>
                                            </button>
                                        @endif

                                        @if ($dep->website)
                                            <form action="{{ route('websites.deployments.rollback', [$dep->website, $dep]) }}" method="POST" class="inline" onsubmit="return confirm('Rollback website to release {{ substr($dep->uuid, 0, 8) }} with verified SHA-256 parity?')">
                                                @csrf
                                                <button type="submit"
                                                        title="Rollback to this release"
                                                        class="p-1.5 rounded-xl text-amber-600 hover:text-amber-800 hover:bg-amber-50 border border-transparent hover:border-amber-200 transition shadow-2xs">
                                                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('websites.deploy', $dep->website) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit"
                                                        title="Redeploy website"
                                                        class="p-1.5 rounded-xl text-slate-500 hover:text-[var(--eh-primary)] hover:bg-indigo-50 border border-transparent hover:border-indigo-100 transition shadow-2xs">
                                                    <i data-lucide="rotate-cw" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            <!-- Expandable Terminal Log Drawer -->
                            @if ($dep->log_output)
                                <tr x-show="showLog" x-cloak x-collapse>
                                    <td colspan="5" class="px-4 sm:px-5 py-3.5 bg-slate-900/5">
                                        <div class="bg-[#0b101b] border border-slate-800 rounded-2xl overflow-hidden shadow-lg">

                                            <!-- Terminal Chrome Bar -->
                                            <div class="bg-[#121927] px-4 py-2.5 border-b border-slate-800 flex items-center justify-between select-none">
                                                <div class="flex items-center space-x-2.5">
                                                    <div class="flex items-center space-x-1.5">
                                                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span>
                                                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span>
                                                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
                                                    </div>
                                                    <span class="text-slate-400 font-mono text-[11px] font-semibold flex items-center space-x-1">
                                                        <i data-lucide="file-text" class="w-3 h-3 text-indigo-400"></i>
                                                        <span>deploy_{{ substr($dep->uuid, 0, 8) }}.log</span>
                                                    </span>
                                                </div>

                                                <button @click="copyLog(@js($dep->log_output))"
                                                        class="text-[11px] font-mono text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 px-2.5 py-1 rounded-lg border border-slate-700 transition flex items-center space-x-1.5 shadow-xs">
                                                    <i data-lucide="copy" class="w-3 h-3 text-indigo-400"></i>
                                                    <span x-text="copied ? 'Copied!' : 'Copy'"></span>
                                                </button>
                                            </div>

                                            <!-- Terminal Output Content -->
                                            <div class="p-4 font-mono text-xs text-emerald-400 whitespace-pre-wrap leading-relaxed max-h-64 overflow-y-auto bg-[#070b14] selection:bg-indigo-500/40 selection:text-white">
                                                {{ $dep->log_output }}
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif

                        </tbody>
                    @endforeach
                </table>
            </div>

            <!-- Pagination Links -->
            @if ($deployments->hasPages())
                <div class="p-4 border-t border-[var(--eh-rule)] flex justify-center bg-white">
                    {{ $deployments->links() }}
                </div>
            @endif

        </div>
    @endif

    <!-- Simple & Clean "Trigger Deployment" Modal -->
    <div x-show="showDeployModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity duration-200"
         @keydown.escape.window="showDeployModal = false">

        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl w-full max-w-md p-6 space-y-5 shadow-2xl relative"
             @click.away="showDeployModal = false">

            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b border-[var(--eh-rule)]">
                <div class="flex items-center space-x-2.5">
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-[var(--eh-primary)] shadow-xs">
                        <i data-lucide="rocket" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="font-heading font-black text-base text-[var(--eh-ink)]">Trigger Deployment</h3>
                        <p class="text-xs text-[var(--eh-text-muted)] font-medium">Deploy any uploaded website to EcoHost Cloud</p>
                    </div>
                </div>
                <button @click="showDeployModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Website Selection Form -->
            <form x-ref="deployForm" :action="'/websites/' + selectedWebsiteId + '/deploy'" method="POST" class="space-y-4">
                @csrf

                <div class="space-y-1.5">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[var(--eh-text-subtle)]">
                        Select Website
                    </label>
                    <select x-model="selectedWebsiteId"
                            class="w-full text-xs font-bold text-slate-800 bg-slate-50 border border-[var(--eh-card-border)] rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white transition cursor-pointer">
                        @foreach ($websites as $site)
                            <option value="{{ $site->id }}">{{ $site->name }} ({{ $site->slug }}) — Status: {{ ucfirst($site->status) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="p-3 rounded-xl bg-indigo-50/60 border border-indigo-100 text-xs text-indigo-900 space-y-1">
                    <div class="flex items-center space-x-1.5 font-bold">
                        <i data-lucide="info" class="w-3.5 h-3.5 text-indigo-600"></i>
                        <span>Zero-Downtime Deployment</span>
                    </div>
                    <p class="text-[11px] text-indigo-700/90 leading-relaxed font-medium">
                        Files are distributed to the active node (<strong class="font-bold">{{ $activeNode->name ?? 'EcoHost Cloud Engine' }}</strong>) and served via SSL tunnel.
                    </p>
                </div>

                <!-- Modal Actions -->
                <div class="flex items-center justify-end space-x-2 pt-2">
                    <button type="button" @click="showDeployModal = false"
                            class="px-4 py-2 rounded-xl border border-[var(--eh-card-border)] text-slate-600 hover:bg-slate-50 text-xs font-bold transition">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition transform active:scale-95 flex items-center space-x-1.5">
                        <i data-lucide="rocket" class="w-3.5 h-3.5"></i>
                        <span>Start Deploy</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    });
</script>
@endsection
