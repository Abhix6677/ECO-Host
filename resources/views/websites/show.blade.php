@extends('layouts.app')

@section('title', $website->name . ' — Details')

@section('content')
@php
    $latestLog = $deployments->isNotEmpty() ? $deployments->first()->log_output : 'No deployment logs recorded yet.';
    if (!empty($visitorLogs)) {
        $latestLog .= "\n\n--- 🌐 LIVE VISITOR TRAFFIC LOGS (ECOHOST CLOUD) ---\n" . implode("\n", $visitorLogs);
    }
@endphp

<div x-data="terminalApp()" x-init="startPolling()" class="space-y-4 sm:space-y-5">

    <!-- Header Navigation & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center space-x-3">
            <a href="{{ route('websites.index') }}"
               class="p-2 sm:p-2.5 rounded-xl bg-white border border-[var(--eh-card-border)] text-slate-500 hover:text-[var(--eh-primary)] transition shadow-xs">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
            </a>
            <div>
                <div class="flex items-center space-x-2.5 flex-wrap gap-y-1">
                    <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">{{ $website->name }}</h2>

                    <!-- Status Badge -->
                    @if ($website->status === 'live')
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Live</span>
                        </span>
                    @elseif ($website->status === 'deploying')
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold border border-amber-200 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            <span>Deploying</span>
                        </span>
                    @elseif ($website->status === 'failed')
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold border border-rose-200 shadow-xs">
                            <i data-lucide="alert-circle" class="w-3 h-3 text-rose-600"></i>
                            <span>Failed</span>
                        </span>
                    @else
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-200 shadow-xs">
                            <span>Ready</span>
                        </span>
                    @endif

                    <!-- Runtime Environment Badge -->
                    @if ($website->project_type === 'laravel')
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-red-50 text-red-700 text-[11px] font-bold border border-red-200 shadow-xs">
                            <i data-lucide="flame" class="w-3 h-3 text-red-600"></i>
                            <span>{{ $website->framework ?? 'Laravel' }} • PHP {{ $website->php_version ?? '8.2' }}</span>
                        </span>
                    @elseif ($website->project_type === 'nodejs')
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200 shadow-xs">
                            <i data-lucide="box" class="w-3 h-3 text-emerald-600"></i>
                            <span>{{ $website->framework ?? 'Node.js' }} • Node {{ $website->node_version ?? '20' }}</span>
                        </span>
                    @elseif ($website->project_type === 'python')
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 text-[11px] font-bold border border-amber-200 shadow-xs">
                            <i data-lucide="terminal" class="w-3 h-3 text-amber-600"></i>
                            <span>{{ $website->framework ?? 'Python' }} • Python {{ $website->python_version ?? '3.11' }}</span>
                        </span>
                    @elseif ($website->project_type === 'php')
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-bold border border-sky-200 shadow-xs">
                            <i data-lucide="code-2" class="w-3 h-3 text-sky-600"></i>
                            <span>PHP {{ $website->php_version ?? '8.2' }}</span>
                        </span>
                    @else
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-teal-50 text-teal-700 text-[11px] font-bold border border-teal-200 shadow-xs">
                            <i data-lucide="file-code" class="w-3 h-3 text-teal-600"></i>
                            <span>Static HTML</span>
                        </span>
                    @endif
                </div>
                <p class="text-[11px] text-[var(--eh-text-subtle)] font-mono mt-0.5 font-medium">{{ $website->slug }}</p>
            </div>
        </div>

        <!-- Header Action Buttons -->
        <div class="flex flex-wrap items-center gap-2 sm:gap-2.5" x-data="{ isDeploying: false, isDeleting: false }">
            {{-- Toggle Logs Button --}}
            <button @click="showLiveConsole = !showLiveConsole"
                    class="px-3 py-2 sm:px-3.5 sm:py-2.5 bg-white hover:bg-slate-50 text-[var(--eh-primary)] border border-indigo-200/80 font-extrabold text-xs rounded-xl shadow-xs transition-all duration-200 active:scale-95 flex items-center space-x-1.5">
                <i data-lucide="terminal" class="w-3.5 h-3.5 text-[var(--eh-primary)]"></i>
                <span x-text="showLiveConsole ? 'Hide Terminal Logs' : 'View Terminal Logs'"></span>
            </button>

            {{-- Deploy / Redeploy Button --}}
            <form method="POST" action="{{ route('websites.deploy', $website) }}" @submit="isDeploying = true">
                @csrf
                <button type="submit"
                        :disabled="isDeploying"
                        class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] active:scale-95 text-white font-extrabold text-xs rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition flex items-center space-x-1.5 disabled:opacity-75">
                    <i data-lucide="{{ $website->status === 'live' ? 'refresh-cw' : 'rocket' }}" class="w-3.5 h-3.5" :class="isDeploying ? 'animate-spin' : ''"></i>
                    <span x-text="isDeploying ? 'Deploying...' : '{{ $website->status === 'live' ? 'Redeploy Site' : 'Deploy Site' }}'"></span>
                </button>
            </form>

            {{-- Open Live URL --}}
            @if ($website->live_url || $website->status === 'live')
                <a href="{{ $website->getWorldwideLiveUrl() }}" target="_blank"
                   class="px-3 py-2 sm:px-3.5 sm:py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-extrabold text-xs rounded-xl border border-emerald-200 shadow-xs transition-all duration-200 hover:scale-[1.02] active:scale-95 flex items-center space-x-1.5">
                    <i data-lucide="external-link" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Open Site</span>
                </a>

                {{-- Probe Health Button --}}
                <form method="POST" action="{{ route('websites.probe-health', $website) }}" class="inline">
                    @csrf
                    <button type="submit"
                            class="px-3 py-2 sm:px-3.5 sm:py-2.5 bg-sky-50 hover:bg-sky-100 text-sky-800 font-extrabold text-xs rounded-xl border border-sky-200 shadow-xs transition-all duration-200 hover:scale-[1.02] active:scale-95 flex items-center space-x-1.5"
                            title="Probe HTTP endpoint latency and uptime">
                        <i data-lucide="activity" class="w-3.5 h-3.5 text-sky-600"></i>
                        <span>Check Health</span>
                    </button>
                </form>
            @endif

            {{-- Delete Button --}}
            <button @click="showConfirm = true"
                    class="px-3 py-2 sm:px-3.5 sm:py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-extrabold text-xs rounded-xl border border-rose-200 transition-all duration-200 hover:scale-[1.02] active:scale-95 flex items-center space-x-1.5">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                <span>Delete</span>
            </button>
        </div>
    </div>

    <!-- Metadata Overview Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3">
        <!-- Runtime & Engine -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-xl p-3 sm:p-3.5 space-y-0.5 shadow-xs">
            <span class="text-[10px] sm:text-[11px] text-[var(--eh-text-subtle)] font-bold flex items-center space-x-1 uppercase tracking-wider">
                <i data-lucide="cpu" class="w-3 h-3 text-[var(--eh-primary)]"></i>
                <span>Runtime &amp; Stack</span>
            </span>
            <p class="font-extrabold text-[var(--eh-ink)] text-xs sm:text-sm truncate">
                {{ $website->framework ?? ucfirst($website->project_type ?? 'static') }}
                @if ($website->project_type === 'nodejs' && $website->node_version)
                    <span class="text-[11px] text-emerald-600 font-mono">(v{{ $website->node_version }})</span>
                @elseif ($website->project_type === 'python' && $website->python_version)
                    <span class="text-[11px] text-amber-700 font-mono">(v{{ $website->python_version }})</span>
                @elseif ($website->isPhp() && $website->php_version)
                    <span class="text-[11px] text-[var(--eh-primary)] font-mono">({{ $website->php_version }})</span>
                @endif
            </p>
        </div>

        <!-- Storage Size -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-xl p-3 sm:p-3.5 space-y-0.5 shadow-xs">
            <span class="text-[10px] sm:text-[11px] text-[var(--eh-text-subtle)] font-bold flex items-center space-x-1 uppercase tracking-wider">
                <i data-lucide="hard-drive" class="w-3 h-3 text-[var(--eh-primary)]"></i>
                <span>Storage Size</span>
            </span>
            <p class="font-bold text-[var(--eh-ink)] text-xs sm:text-sm">
                @if ($website->size_kb >= 1024)
                    {{ number_format($website->size_kb / 1024, 2) }} MB
                @else
                    {{ $website->size_kb }} KB
                @endif
            </p>
        </div>

        <!-- Upload Date -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-xl p-3 sm:p-3.5 space-y-0.5 shadow-xs">
            <span class="text-[10px] sm:text-[11px] text-[var(--eh-text-subtle)] font-bold flex items-center space-x-1 uppercase tracking-wider">
                <i data-lucide="calendar" class="w-3 h-3 text-[var(--eh-primary)]"></i>
                <span>Uploaded</span>
            </span>
            <p class="font-bold text-[var(--eh-ink)] text-xs sm:text-sm truncate" title="{{ $website->created_at->toDateTimeString() }}">
                {{ $website->created_at->format('M d, Y') }}
            </p>
        </div>
    </div>

    <!-- Live Website Access URL Box (Single Universal Worldwide URL) -->
    @if ($website->live_url || $website->status === 'live')
        @php
            $singleLiveUrl = $website->getWorldwideLiveUrl();
        @endphp
        <div class="bg-gradient-to-r from-emerald-500/10 via-white to-teal-500/10 border-2 border-emerald-500/30 rounded-2xl p-4 sm:p-5 shadow-xs"
             x-data="{ copied: false }">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex items-center space-x-2">
                        <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase tracking-wider">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Worldwide Live URL</span>
                        </span>
                        <span class="text-xs text-[var(--eh-text-muted)] font-medium">Accessible globally on any phone, laptop, or browser</span>
                    </div>
                    <p class="text-base sm:text-lg md:text-xl font-mono font-black text-emerald-700 break-all select-all">
                        {{ $singleLiveUrl }}
                    </p>
                </div>
                <div class="flex items-center space-x-2 shrink-0">
                    <button @click="navigator.clipboard.writeText('{{ $singleLiveUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="px-3.5 py-2 bg-white border border-slate-200 hover:border-emerald-500 text-[var(--eh-ink)] font-extrabold text-xs rounded-xl transition flex items-center space-x-1.5 shadow-xs active:scale-95">
                        <i data-lucide="copy" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span x-text="copied ? 'Copied!' : 'Copy Link'"></span>
                    </button>
                    <a href="{{ $singleLiveUrl }}" target="_blank"
                       class="px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs rounded-xl shadow-sm shadow-emerald-500/25 transition flex items-center space-x-1.5 active:scale-95">
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        <span>Visit Website</span>
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- Custom Domain Routing & DNS Card -->
    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 sm:p-5 shadow-xs space-y-4"
         x-data="{ copiedField: '', showDisconnectConfirm: false, isVerifying: false }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
            <div class="flex items-center space-x-3">
                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-[var(--eh-primary)] flex items-center justify-center">
                    <i data-lucide="globe" class="w-5 h-5"></i>
                </span>
                <div>
                    <h3 class="text-sm sm:text-base font-heading font-black text-[var(--eh-ink)] tracking-tight">Custom Domain &amp; SSL</h3>
                    <p class="text-xs text-[var(--eh-text-muted)] font-medium">Connect your personal or business domain with automatic HTTPS routing</p>
                </div>
            </div>

            @if ($website->hasCustomDomain())
                <div class="flex items-center space-x-2">
                    @if ($website->isDomainVerified())
                        <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Active &amp; Verified</span>
                        </span>
                        <span class="inline-flex items-center space-x-1 px-2 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-bold border border-teal-200" title="SSL certificate active">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5 text-teal-600"></i>
                            <span>SSL Secured</span>
                        </span>
                    @elseif ($website->custom_domain_status === 'failed')
                        <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-xs font-bold border border-rose-200">
                            <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-rose-600"></i>
                            <span>Verification Incomplete</span>
                        </span>
                    @else
                        <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold border border-amber-200">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            <span>Pending DNS Setup</span>
                        </span>
                    @endif
                </div>
            @endif
        </div>

        @if (!$website->hasCustomDomain())
            <!-- Connect Domain Form -->
            <form action="{{ route('websites.custom-domain.attach', $website) }}" method="POST" class="space-y-3">
                @csrf
                <div class="space-y-1.5">
                    <label for="custom_domain" class="block text-xs font-bold text-[var(--eh-ink)] uppercase tracking-wider">
                        Enter Custom Domain Name
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="link" class="w-4 h-4"></i>
                            </div>
                            <input type="text"
                                   name="custom_domain"
                                   id="custom_domain"
                                   placeholder="example.com or app.yourbrand.org"
                                   value="{{ old('custom_domain') }}"
                                   required
                                   class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-mono text-[var(--eh-ink)] placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[var(--eh-primary)]/30 focus:border-[var(--eh-primary)] transition">
                        </div>
                        <button type="submit"
                                class="px-4 py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition active:scale-95 flex items-center justify-center space-x-1.5 shrink-0">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>Connect Domain</span>
                        </button>
                    </div>
                    <p class="text-[11px] text-[var(--eh-text-muted)] font-medium">
                        Supported: Apex root domains (e.g., <code class="text-indigo-600 font-mono">mybrand.com</code>) or any subdomain (e.g., <code class="text-indigo-600 font-mono">app.mybrand.com</code>).
                    </p>
                </div>
            </form>
        @else
            <!-- Domain Configured View -->
            <div class="space-y-3.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 gap-3">
                    <div class="flex items-center space-x-3">
                        <div class="p-2 rounded-lg bg-white border border-slate-200 text-indigo-600 shadow-xs">
                            <i data-lucide="globe" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <span class="text-[10px] text-[var(--eh-text-subtle)] font-bold uppercase tracking-wider block">Connected Domain</span>
                            <span class="text-sm sm:text-base font-mono font-black text-[var(--eh-ink)]">{{ $website->custom_domain }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($website->isDomainVerified())
                            <a href="{{ $website->custom_domain_url }}" target="_blank"
                               class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition flex items-center space-x-1.5 active:scale-95 shadow-xs">
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                <span>Visit Domain</span>
                            </a>
                        @endif

                        <form action="{{ route('websites.custom-domain.verify', $website) }}" method="POST" @submit="isVerifying = true" class="inline">
                            @csrf
                            <button type="submit"
                                    :disabled="isVerifying"
                                    class="px-3 py-1.5 bg-white hover:bg-indigo-50 border border-indigo-200 text-[var(--eh-primary)] text-xs font-bold rounded-xl transition flex items-center space-x-1.5 active:scale-95 shadow-xs disabled:opacity-50">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="isVerifying ? 'animate-spin' : ''"></i>
                                <span x-text="isVerifying ? 'Verifying DNS...' : 'Verify DNS Now'"></span>
                            </button>
                        </form>

                        <button type="button" @click="showDisconnectConfirm = true"
                                class="px-2.5 py-1.5 bg-white hover:bg-rose-50 border border-slate-200 hover:border-rose-200 text-slate-500 hover:text-rose-600 text-xs font-bold rounded-xl transition flex items-center space-x-1 shadow-xs active:scale-95"
                                title="Disconnect custom domain">
                            <i data-lucide="unlink" class="w-3.5 h-3.5"></i>
                            <span>Disconnect</span>
                        </button>
                    </div>
                </div>

                @if ($website->domain_verification_error)
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs space-y-1">
                        <div class="flex items-center space-x-1.5 font-bold">
                            <i data-lucide="alert-triangle" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i>
                            <span>DNS Propagation Notice</span>
                        </div>
                        <p class="text-[11px] font-medium leading-relaxed">
                            {{ $website->domain_verification_error }}
                        </p>
                    </div>
                @endif

                <!-- DNS Records Table -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[var(--eh-ink)] uppercase tracking-wider flex items-center space-x-1.5">
                            <i data-lucide="list-checks" class="w-3.5 h-3.5 text-indigo-600"></i>
                            <span>Required DNS Records</span>
                        </span>
                        <span class="text-[11px] text-[var(--eh-text-muted)] font-medium">Configure in your DNS provider (Cloudflare, GoDaddy, Namecheap, etc.)</span>
                    </div>

                    <div class="border border-slate-200 rounded-xl overflow-hidden text-xs">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 px-3">Type</th>
                                        <th class="py-2 px-3">Host / Name</th>
                                        <th class="py-2 px-3">Target / Value</th>
                                        <th class="py-2 px-3">Purpose</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
                                    @foreach ($dnsRecords as $key => $rec)
                                        <tr class="hover:bg-slate-50/60 transition">
                                            <td class="py-2.5 px-3">
                                                <span class="inline-block px-1.5 py-0.5 rounded font-extrabold text-[10px] {{ $rec['type'] === 'TXT' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800' }}">
                                                    {{ $rec['type'] }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <div class="flex items-center space-x-1.5 font-bold text-slate-800">
                                                    <span class="select-all">{{ $rec['name'] }}</span>
                                                    <button type="button"
                                                            @click="navigator.clipboard.writeText('{{ $rec['name'] }}'); copiedField = 'name_{{ $key }}'; setTimeout(() => copiedField = '', 2000)"
                                                            class="text-slate-400 hover:text-indigo-600 transition"
                                                            title="Copy Host">
                                                        <i data-lucide="copy" class="w-3 h-3"></i>
                                                    </button>
                                                    <span x-show="copiedField === 'name_{{ $key }}'" class="text-[9px] text-emerald-600 font-sans font-bold">Copied!</span>
                                                </div>
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <div class="flex items-center space-x-1.5 font-bold text-slate-800 max-w-xs sm:max-w-md truncate">
                                                    <span class="select-all truncate">{{ $rec['value'] }}</span>
                                                    <button type="button"
                                                            @click="navigator.clipboard.writeText('{{ $rec['value'] }}'); copiedField = 'val_{{ $key }}'; setTimeout(() => copiedField = '', 2000)"
                                                            class="text-slate-400 hover:text-indigo-600 transition shrink-0"
                                                            title="Copy Value">
                                                        <i data-lucide="copy" class="w-3 h-3"></i>
                                                    </button>
                                                    <span x-show="copiedField === 'val_{{ $key }}'" class="text-[9px] text-emerald-600 font-sans font-bold shrink-0">Copied!</span>
                                                </div>
                                            </td>
                                            <td class="py-2.5 px-3 font-sans text-slate-600 text-[11px]">
                                                {{ $rec['description'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Disconnect Confirmation Modal -->
                <div x-show="showDisconnectConfirm"
                     x-cloak
                     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
                    <div @click.away="showDisconnectConfirm = false"
                         class="bg-white rounded-2xl max-w-sm w-full p-4 sm:p-5 border border-slate-200 shadow-xl space-y-3">
                        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                        </div>
                        <div class="text-center space-y-1">
                            <h4 class="font-extrabold text-sm sm:text-base text-slate-900">Disconnect Custom Domain?</h4>
                            <p class="text-xs text-slate-500 font-medium">
                                Are you sure you want to disconnect <strong class="text-slate-800 font-mono">{{ $website->custom_domain }}</strong>? Traffic to this domain will stop routing to your website.
                            </p>
                        </div>
                        <div class="flex items-center space-x-2 pt-2">
                            <button type="button" @click="showDisconnectConfirm = false"
                                    class="w-1/2 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                                Cancel
                            </button>
                            <form action="{{ route('websites.custom-domain.remove', $website) }}" method="POST" class="w-1/2">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="w-full py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition shadow-xs">
                                    Yes, Disconnect
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Process Supervisor & Startup Command (for Dynamic Sites) -->
    @if ($website->isDynamic() || $website->start_command)
        <div class="bg-white border border-[var(--eh-card-border)] rounded-xl p-3.5 sm:p-4 shadow-xs space-y-2.5">
            <div class="flex items-center space-x-2.5">
                <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center font-mono font-bold text-xs">
                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                </span>
                <div>
                    <h4 class="font-extrabold text-xs sm:text-sm text-[var(--eh-ink)]">Process Supervisor &amp; Startup Command</h4>
                    <p class="text-[11px] text-[var(--eh-text-muted)] font-medium">Managed by EcoHost background daemon with auto-restart on port {{ $website->assigned_port ? 'Port ' . $website->assigned_port : '10000+ (Allocated at Runtime)' }}</p>
                </div>
            </div>
            <div class="bg-slate-900 rounded-xl p-2.5 sm:p-3 font-mono text-xs text-amber-300 flex items-center justify-between">
                <code class="break-all">{{ $website->start_command ?: ($website->isLaravel() ? 'php artisan serve --host=0.0.0.0 --port=$PORT' : ($website->project_type === 'nodejs' ? 'node ' . ($website->entry_point ?: 'server.js') : ($website->project_type === 'python' ? 'python3 ' . ($website->entry_point ?: 'app.py') : 'php -S 0.0.0.0:$PORT -t ' . ($website->docroot ?: '.')))) }}</code>
                <span class="text-[9px] text-slate-400 font-sans uppercase font-bold tracking-wider px-1.5 py-0.5 bg-slate-800 rounded shrink-0 ml-2">Command</span>
            </div>
        </div>
    @endif

    <!-- Environment Variables (.env) Inspector Card (if configured) -->
    @if ($website->isDynamic() || !empty($website->env_vars))
        <div class="bg-white border border-[var(--eh-card-border)] rounded-xl p-3.5 sm:p-4 shadow-xs space-y-2.5"
             x-data="{ showEnv: false }">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2.5">
                    <span class="w-7 h-7 rounded-lg bg-indigo-50 text-[var(--eh-primary)] flex items-center justify-center font-mono font-bold text-xs">
                        .env
                    </span>
                    <div>
                        <h4 class="font-extrabold text-xs sm:text-sm text-[var(--eh-ink)]">Environment Variables &amp; Secrets</h4>
                        <p class="text-[11px] text-[var(--eh-text-muted)] font-medium">Injected into receiver node runtime directory upon deployment</p>
                    </div>
                </div>
                <button type="button" @click="showEnv = !showEnv"
                        class="text-xs font-bold text-[var(--eh-primary)] hover:underline flex items-center space-x-1">
                    <span x-text="showEnv ? 'Hide Variables' : 'Show Variables'"></span>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 transform transition-transform" :class="showEnv ? 'rotate-180' : ''"></i>
                </button>
            </div>

            <div x-show="showEnv" x-collapse class="pt-2 border-t border-slate-100">
                @if (!empty($website->env_vars))
                    <div class="bg-slate-900 rounded-xl p-3 font-mono text-[11px] sm:text-xs text-emerald-400 overflow-x-auto whitespace-pre max-h-52">
                        {{ $website->env_vars }}
                    </div>
                @else
                    <p class="text-xs text-slate-400 font-medium italic">No custom environment variables specified. Default environment settings applied.</p>
                @endif
            </div>
        </div>
    @endif

    <!-- Big Screen Live Terminal Console -->
    <div x-show="showLiveConsole" x-collapse x-ref="terminalBox" class="space-y-2.5">
        <div class="bg-[#0f172a] border border-slate-700/80 rounded-2xl overflow-hidden shadow-lg">

            <!-- Terminal Window Titlebar -->
            <div class="bg-[#1e293b] px-3.5 py-2.5 border-b border-slate-700/80 flex flex-wrap items-center justify-between gap-2.5">
                <div class="flex items-center space-x-2 sm:space-x-2.5 flex-wrap gap-y-1">
                    <div class="flex space-x-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
                    </div>
                    <div class="flex items-center space-x-1.5 text-xs font-mono text-slate-200">
                        <i data-lucide="terminal" class="w-3.5 h-3.5 text-emerald-400"></i>
                        <span class="font-bold text-[11px] sm:text-xs truncate">ecohost ~ {{ $website->slug }}.log</span>
                    </div>

                    <!-- Live Health & Latency Badge -->
                    <template x-if="healthInfo && healthInfo.checked">
                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[10px] font-mono border"
                              :class="healthInfo.online ? 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30' : 'bg-rose-500/10 text-rose-300 border-rose-500/30'">
                            <span class="w-1.5 h-1.5 rounded-full" :class="healthInfo.online ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400'"></span>
                            <span x-text="healthInfo.online ? (healthInfo.latency_ms !== null ? healthInfo.latency_ms + 'ms' : 'HEALTH OK') : 'UNREACHABLE'"></span>
                        </span>
                    </template>

                    <!-- Hits Badge -->
                    <template x-if="hitCount !== null">
                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md bg-indigo-500/10 text-indigo-300 border border-indigo-500/30 text-[10px] font-mono">
                            <span x-text="hitCount + ' hits'"></span>
                        </span>
                    </template>
                </div>

                <div class="flex items-center space-x-1.5 sm:space-x-2">
                    <!-- Live Sync Indicator -->
                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 text-[10px] sm:text-[11px] font-mono border border-emerald-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" :class="isPolling ? 'animate-pulse' : 'bg-amber-400'"></span>
                        <span x-text="isPolling ? 'Live (3s)' : 'Paused'"></span>
                    </span>

                    <!-- Sync Toggle Button -->
                    <button @click="togglePolling()"
                            title="Pause/Resume live polling"
                            class="px-2 py-1 text-[11px] font-mono text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 border border-slate-600 rounded-md transition flex items-center space-x-1 shadow-xs active:scale-95">
                        <i data-lucide="refresh-cw" class="w-3 h-3" :class="isFetching ? 'animate-spin text-indigo-400' : ''"></i>
                        <span x-text="isPolling ? 'Pause' : 'Resume'"></span>
                    </button>

                    <!-- Auto-scroll Toggle Button -->
                    <button @click="autoScroll = !autoScroll; if (autoScroll) scrollToBottom()"
                            :title="autoScroll ? 'Disable Auto-scroll' : 'Enable Auto-scroll'"
                            class="px-2 py-1 text-[11px] font-mono text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 border border-slate-600 rounded-md transition flex items-center space-x-1 shadow-xs active:scale-95">
                        <i data-lucide="arrow-down-circle" class="w-3 h-3" :class="autoScroll ? 'text-emerald-400' : 'text-slate-400'"></i>
                        <span x-text="autoScroll ? 'Scroll: On' : 'Scroll: Off'"></span>
                    </button>

                    <!-- Refresh Now Button -->
                    <button @click="fetchLogs()"
                            title="Fetch fresh logs now"
                            class="px-2 py-1 text-[11px] font-mono text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 border border-slate-600 rounded-md transition flex items-center space-x-1 shadow-xs active:scale-95">
                        <i data-lucide="rotate-cw" class="w-3 h-3 text-indigo-400"></i>
                        <span>Fetch</span>
                    </button>

                    <!-- Copy Logs -->
                    <button @click="copyLogs()"
                            title="Copy terminal contents"
                            class="px-2 py-1 text-[11px] font-mono text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 border border-slate-600 rounded-md transition flex items-center space-x-1 shadow-xs active:scale-95">
                        <i data-lucide="copy" class="w-3 h-3 text-slate-400"></i>
                        <span x-text="copiedLog ? 'Copied' : 'Copy'"></span>
                    </button>

                    <!-- Clear Logs -->
                    <button @click="clearLogs()"
                            title="Clear visitor stream logs"
                            class="px-2 py-1 text-[11px] font-mono text-rose-300 hover:text-rose-100 bg-rose-950/60 hover:bg-rose-900/60 border border-rose-800/60 rounded-md transition flex items-center space-x-1 shadow-xs active:scale-95">
                        <i data-lucide="trash" class="w-3 h-3 text-rose-400"></i>
                        <span>Clear</span>
                    </button>

                    <!-- Close Panel -->
                    <button @click="showLiveConsole = false" class="text-slate-400 hover:text-white p-1 transition">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>

            <!-- Terminal Output Container -->
            <div class="p-3.5 sm:p-4 font-mono text-[11px] sm:text-xs text-emerald-400 leading-relaxed whitespace-pre-wrap max-h-72 sm:max-h-80 overflow-y-auto bg-[#090d16] scrollbar-thin scrollbar-thumb-indigo-600 shadow-inner"
                 x-ref="logConsole">
                <template x-if="logOutput">
                    <span x-text="logOutput"></span>
                </template>
            </div>

            <div class="bg-[#1e293b]/90 px-3.5 py-2 border-t border-slate-700/80 flex items-center justify-between text-[10px] sm:text-[11px] font-mono text-slate-400">
                <div class="flex items-center space-x-2">
                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span>EcoHost Live Stream &amp; Ingress Gateway</span>
                </div>
                <div>Status: <span class="text-indigo-400 font-bold" x-text="lastUpdated"></span></div>
            </div>
        </div>
    </div>

    <!-- Deployment History & Logs Section -->
    <div class="space-y-3 sm:space-y-3.5">
        <div class="flex items-center justify-between">
            <h3 class="text-sm sm:text-base font-heading font-black text-[var(--eh-ink)] tracking-tight flex items-center space-x-2">
                <i data-lucide="history" class="w-4 h-4 text-[var(--eh-primary)]"></i>
                <span>Deployment History &amp; Logs</span>
            </h3>
            <span class="text-[11px] font-extrabold text-[var(--eh-primary)] bg-indigo-50 px-2.5 py-1 rounded-full border border-indigo-100">
                {{ $deployments->count() }} Total Deployment Runs
            </span>
        </div>

        @if ($deployments->isEmpty())
            <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-6 sm:p-8 text-center shadow-xs">
                <i data-lucide="rocket" class="w-7 h-7 text-slate-400 mx-auto mb-2"></i>
                <p class="text-xs sm:text-sm font-bold text-[var(--eh-ink)]">No Deployments Yet</p>
                <p class="text-[11px] text-[var(--eh-text-muted)] mt-0.5 font-medium">Click the Deploy button above to run your first deployment for this website.</p>
            </div>
        @else
            <div class="bg-white border border-[var(--eh-card-border)] rounded-xl overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[var(--eh-rule)] text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider bg-slate-50/60">
                                <th class="py-2.5 px-3 sm:px-4">Deployment ID</th>
                                <th class="py-2.5 px-3 sm:px-4">Status</th>
                                <th class="py-2.5 px-3 sm:px-4">Target URL</th>
                                <th class="py-2.5 px-3 sm:px-4">Executed</th>
                                <th class="py-2.5 px-3 sm:px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--eh-rule)] text-xs">
                            @foreach ($deployments as $dep)
                                <tr class="hover:bg-[var(--eh-surface)]/50 transition">
                                    <td class="py-2.5 sm:py-3 px-3 sm:px-4 font-mono text-[11px] text-[var(--eh-text-muted)] font-medium">
                                        {{ Str::limit($dep->uuid, 16) }}
                                    </td>
                                    <td class="py-2.5 sm:py-3 px-3 sm:px-4">
                                        @if ($dep->status === 'live')
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                <span>Live</span>
                                            </span>
                                        @elseif ($dep->status === 'deploying')
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                <span>Deploying</span>
                                            </span>
                                        @elseif ($dep->status === 'failed')
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold border border-rose-200">
                                                <i data-lucide="x-circle" class="w-3 h-3 text-rose-600"></i>
                                                <span>Failed</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-200">
                                                Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 sm:py-3 px-3 sm:px-4">
                                        @if ($dep->live_url)
                                            <a href="{{ $dep->live_url }}" target="_blank" class="text-xs text-[var(--eh-primary)] hover:underline font-mono transition truncate max-w-[150px] inline-block font-bold">
                                                {{ Str::limit($dep->live_url, 26) }}
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400 font-medium">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 sm:py-3 px-3 sm:px-4 text-[11px] text-[var(--eh-text-muted)] font-medium whitespace-nowrap">
                                        {{ $dep->created_at->diffForHumans() }}
                                    </td>
                                    <td class="py-2.5 sm:py-3 px-3 sm:px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center space-x-1.5 ml-auto">
                                            @if ($dep->log_output)
                                                <button @click="viewRunLog(@js($dep->log_output))"
                                                        class="text-[11px] font-extrabold text-[var(--eh-primary)] hover:text-indigo-800 bg-indigo-50 border border-indigo-100 px-2.5 py-1 rounded-lg transition inline-flex items-center space-x-1">
                                                    <i data-lucide="terminal" class="w-3 h-3"></i>
                                                    <span>Inspect</span>
                                                </button>
                                            @endif

                                            @if ($loop->first && $dep->status === 'live')
                                                <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md">
                                                    Active
                                                </span>
                                            @else
                                                <form action="{{ route('websites.deployments.rollback', [$website, $dep]) }}" method="POST" class="inline" onsubmit="return confirm('Rollback website to release {{ substr($dep->uuid, 0, 8) }} with verified SHA-256 parity?')">
                                                    @csrf
                                                    <button type="submit"
                                                            class="text-[11px] font-extrabold text-amber-700 hover:text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-200 px-2.5 py-1 rounded-lg transition inline-flex items-center space-x-1 shadow-2xs"
                                                            title="Rollback to this release with SHA-256 Parity">
                                                        <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                                        <span>Rollback</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <!-- Delete Confirmation Modal -->
    <div x-show="showConfirm" x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm"
         x-cloak>
        <div class="bg-white border border-rose-200 rounded-2xl p-4 sm:p-5 max-w-sm w-full shadow-2xl space-y-3">
            <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center mx-auto">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600"></i>
            </div>
            <div class="text-center">
                <h3 class="text-base sm:text-lg font-heading font-black text-[var(--eh-ink)]">Delete Website?</h3>
                <p class="text-xs text-[var(--eh-text-muted)] mt-1 font-medium">
                    <strong class="text-[var(--eh-ink)]">{{ $website->name }}</strong> and all extracted files will be permanently deleted from EcoHost storage. This action cannot be undone.
                </p>
            </div>
            <div class="flex gap-2 pt-1">
                <button @click="showConfirm = false"
                        class="flex-1 py-2 px-3 text-xs font-extrabold text-[var(--eh-ink)] bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg transition">
                    Cancel
                </button>
                <form method="POST" action="{{ route('websites.destroy', $website) }}" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="w-full py-2 px-3 text-xs font-extrabold bg-rose-600 hover:bg-rose-700 text-white shadow-xs rounded-lg transition">
                        Yes, Delete
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

<script>
function terminalApp() {
    return {
        showConfirm: false,
        showLiveConsole: true,
        isPolling: true,
        isFetching: false,
        autoScroll: true,
        lastUpdated: 'Live Stream',
        copiedLog: false,
        logOutput: @json($latestLog),
        hitCount: {{ count($visitorLogs ?? []) }},
        healthInfo: null,
        pollTimer: null,

        init() {
            this.startPolling();
            this.fetchLogs();
            @if ($website->status === 'deploying')
            const statusPoll = setInterval(async () => {
                try {
                    const res = await fetch('{{ route('websites.status', $website) }}', {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data && (data.is_live || data.is_failed)) {
                        clearInterval(statusPoll);
                        window.location.reload();
                    }
                } catch(e) {}
            }, 2500);
            @endif
        },

        startPolling() {
            if (this.pollTimer) clearInterval(this.pollTimer);
            this.pollTimer = setInterval(() => {
                if (this.isPolling && this.showLiveConsole) {
                    this.fetchLogs();
                }
            }, 3000);
        },

        async fetchLogs() {
            this.isFetching = true;
            try {
                const res = await fetch('{{ route('websites.logs', $website) }}', {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.status === 'success' && data.log_output) {
                    this.logOutput = data.log_output;
                    this.lastUpdated = 'Live Stream (' + data.updated_at + ')';
                    if (data.hit_count !== undefined) {
                        this.hitCount = data.hit_count;
                    }
                    if (data.health) {
                        this.healthInfo = data.health;
                    }
                    this.scrollToBottom();
                }
            } catch (e) {
                console.error('Failed to poll logs:', e);
            } finally {
                this.isFetching = false;
                if (window.lucide) window.lucide.createIcons();
            }
        },

        scrollToBottom() {
            if (this.autoScroll && this.$refs.logConsole) {
                this.$nextTick(() => {
                    this.$refs.logConsole.scrollTop = this.$refs.logConsole.scrollHeight;
                });
            }
        },

        togglePolling() {
            this.isPolling = !this.isPolling;
        },

        async clearLogs() {
            if (!confirm('Are you sure you want to clear the terminal visitor logs?')) return;
            try {
                const res = await fetch('{{ route('websites.logs.clear', $website) }}', {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.status === 'success') {
                    this.logOutput = data.log_output;
                    this.hitCount = 0;
                    this.lastUpdated = 'Cleared (' + new Date().toLocaleTimeString() + ')';
                }
            } catch (e) {
                console.error('Failed to clear logs:', e);
            }
        },

        viewRunLog(runLogText) {
            this.logOutput = runLogText;
            this.showLiveConsole = true;
            this.isPolling = false; // Pause auto-sync so user can inspect specific past run log
            this.lastUpdated = 'Inspecting Past Run';
            this.$nextTick(() => {
                this.$refs.terminalBox?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        },

        copyLogs() {
            navigator.clipboard.writeText(this.logOutput);
            this.copiedLog = true;
            setTimeout(() => this.copiedLog = false, 2000);
        }
    }
}
</script>
@endsection
