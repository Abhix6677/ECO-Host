@extends('layouts.app')

@section('title', 'Dashboard Overview')

@section('content')
<div class="space-y-4 sm:space-y-5">
    <!-- Welcome Header Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[var(--eh-surface)] via-white to-indigo-50/40 border border-[var(--eh-card-border)] p-4 sm:p-5 lg:p-6 shadow-xs">
        <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 sm:gap-6">
            <div>
                <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-indigo-100/70 border border-indigo-200/60 text-[var(--eh-primary)] font-extrabold text-[10px] sm:text-[11px] uppercase tracking-wider mb-2">
                    <i data-lucide="zap" class="w-3 h-3 fill-current"></i>
                    <span>EcoHost Cloud Cluster · Active</span>
                </div>
                <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">
                    Welcome back, {{ Auth::user()->name }} 👋
                </h2>
                <p class="text-[var(--eh-text-muted)] text-xs sm:text-sm font-medium mt-1 max-w-xl">
                    Deploy, manage, and monitor your high-speed static websites across our ultra-fast NVMe cloud nodes with instant zero-config tunnels.
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('terminal.index') }}"
                   class="px-3.5 sm:px-4 py-2 sm:py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs sm:text-sm rounded-xl border border-slate-700 shadow-sm transition transform active:scale-95 flex items-center space-x-2">
                    <i data-lucide="terminal" class="w-4 h-4 text-emerald-400"></i>
                    <span>Cluster Terminal</span>
                </a>
                <a href="{{ Route::has('websites.create') ? route('websites.create') : '#' }}"
                   class="px-3.5 sm:px-4 py-2 sm:py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold text-xs sm:text-sm rounded-xl eh-glow-button shadow-md shadow-indigo-500/20 transition transform active:scale-95 flex items-center space-x-2">
                    <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                    <span>Deploy New Website</span>
                </a>
            </div>
        </div>
        <!-- Decorative background glow -->
        <div class="absolute -right-12 -bottom-12 w-48 h-48 sm:w-64 sm:h-64 bg-indigo-200/30 rounded-full blur-3xl pointer-events-none"></div>
    </div>

    <!-- Metrics 4-Grid Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Card 1: Total Websites -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-xl p-3.5 sm:p-4 hover:border-[var(--eh-primary-3)] hover:shadow-md transition-all duration-300">
            <div class="flex items-center justify-between">
                <span class="text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Total Websites</span>
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-[var(--eh-primary)] shrink-0">
                    <i data-lucide="globe" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-2.5 sm:mt-3 flex items-baseline">
                <span class="text-xl sm:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">{{ $totalWebsites }}</span>
                <span class="text-[10px] sm:text-xs font-semibold text-[var(--eh-text-muted)] ml-1.5">configured</span>
            </div>
        </div>

        <!-- Card 2: Active Websites -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-xl p-3.5 sm:p-4 hover:border-emerald-300 hover:shadow-md transition-all duration-300">
            <div class="flex items-center justify-between">
                <span class="text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Active Websites</span>
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                    <i data-lucide="radio" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-2.5 sm:mt-3 flex items-baseline">
                <span class="text-xl sm:text-2xl font-heading font-black text-emerald-600 tracking-tight">{{ $activeWebsites }}</span>
                <span class="text-[10px] sm:text-xs font-semibold text-[var(--eh-text-muted)] ml-1.5">live online</span>
            </div>
        </div>

        <!-- Card 3: Storage Used -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-xl p-3.5 sm:p-4 hover:border-blue-300 hover:shadow-md transition-all duration-300">
            <div class="flex items-center justify-between">
                <span class="text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Storage Used</span>
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 shrink-0">
                    <i data-lucide="hard-drive" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-2.5 sm:mt-3 flex items-baseline">
                <span class="text-xl sm:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">{{ $storageUsed }}</span>
                <span class="text-[10px] sm:text-xs font-semibold text-[var(--eh-text-muted)] ml-1.5">extracted</span>
            </div>
        </div>

        <!-- Card 4: Recent Deployments -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-xl p-3.5 sm:p-4 hover:border-purple-300 hover:shadow-md transition-all duration-300">
            <div class="flex items-center justify-between">
                <span class="text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Recent Runs</span>
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg sm:rounded-xl bg-purple-50 border border-purple-100 flex items-center justify-center text-purple-600 shrink-0">
                    <i data-lucide="rocket" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-2.5 sm:mt-3 flex items-baseline">
                <span class="text-xl sm:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">{{ $recentDeploymentsCount }}</span>
                <span class="text-[10px] sm:text-xs font-semibold text-[var(--eh-text-muted)] ml-1.5">total runs</span>
            </div>
        </div>
    </div>

    <!-- Recent Activity Tables & Quick View -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5">
        <!-- Recent Websites List (2 Cols) -->
        <div class="lg:col-span-2 bg-white border border-[var(--eh-card-border)] rounded-2xl p-3.5 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3.5 pb-2.5 sm:mb-4 sm:pb-3 border-b border-[var(--eh-rule)]">
                <div>
                    <h3 class="text-sm sm:text-base font-heading font-black text-[var(--eh-ink)] tracking-tight">Your Hosted Websites</h3>
                    <p class="text-[11px] text-[var(--eh-text-muted)] font-medium mt-0.5">Static site projects in your account</p>
                </div>
                <a href="{{ Route::has('websites.index') ? route('websites.index') : '#' }}" class="text-xs font-extrabold text-[var(--eh-primary)] hover:underline flex items-center space-x-1">
                    <span>View All</span>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            @if ($recentWebsites->isEmpty())
                <div class="text-center py-8 border-2 border-dashed border-[var(--eh-card-border)] rounded-xl bg-[var(--eh-surface)]/40">
                    <div class="w-10 h-10 rounded-xl bg-white border border-[var(--eh-card-border)] flex items-center justify-center mx-auto mb-2 text-[var(--eh-primary)] shadow-xs">
                        <i data-lucide="file-archive" class="w-5 h-5"></i>
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-[var(--eh-ink)]">No websites uploaded yet</p>
                    <p class="text-[11px] text-[var(--eh-text-muted)] mt-0.5 mb-3">Upload a website.zip file with index.html to deploy instantly</p>
                    <a href="{{ Route::has('websites.create') ? route('websites.create') : '#' }}" class="inline-flex items-center space-x-1.5 text-xs font-bold text-[var(--eh-primary)] hover:text-indigo-800 bg-white px-3 py-1.5 rounded-lg border border-[var(--eh-card-border)] shadow-xs">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Upload website.zip</span>
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[var(--eh-rule)] text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">
                                <th class="py-2.5 px-3 sm:px-4">Name</th>
                                <th class="py-2.5 px-3 sm:px-4">Status</th>
                                <th class="py-2.5 px-3 sm:px-4">Size</th>
                                <th class="py-2.5 px-3 sm:px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--eh-rule)] text-xs sm:text-sm">
                            @foreach ($recentWebsites as $site)
                                <tr class="hover:bg-[var(--eh-surface)]/50 transition">
                                    <td class="py-2.5 sm:py-3 px-3 sm:px-4">
                                        <div class="flex items-center space-x-2.5">
                                            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-indigo-50 border border-indigo-100 flex items-center justify-center text-[var(--eh-primary)] font-bold text-xs shrink-0">
                                                <i data-lucide="globe" class="w-3.5 h-3.5"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <span class="font-bold text-[var(--eh-ink)] block truncate">{{ $site->name }}</span>
                                                <span class="text-[11px] text-[var(--eh-text-muted)] block font-mono truncate">{{ $site->slug }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-2.5 sm:py-3 px-3 sm:px-4">
                                        @if ($site->status === 'live')
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                <span>Live</span>
                                            </span>
                                        @elseif($site->status === 'deploying')
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-spin"></span>
                                                <span>Deploying</span>
                                            </span>
                                        @elseif($site->status === 'failed')
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold border border-rose-200">
                                                <span>Failed</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-200">
                                                <span>Ready</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 sm:py-3 px-3 sm:px-4 text-[11px] text-[var(--eh-text-muted)] font-mono font-medium whitespace-nowrap">
                                        {{ $site->size_kb }} KB
                                    </td>
                                    <td class="py-2.5 sm:py-3 px-3 sm:px-4 text-right whitespace-nowrap">
                                        @if ($site->live_url)
                                            <a href="{{ $site->live_url }}" target="_blank" class="inline-flex items-center space-x-1 text-xs font-bold text-emerald-600 hover:text-emerald-800">
                                                <span>Open</span>
                                                <i data-lucide="external-link" class="w-3 h-3"></i>
                                            </a>
                                        @else
                                            <span class="text-[11px] text-slate-400 font-medium">Not deployed</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Recent Deployment Activity Feed (1 Col) -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-3.5 sm:p-5 shadow-xs flex flex-col justify-between">
            <div>
                <div class="mb-3.5 pb-2.5 sm:mb-4 sm:pb-3 border-b border-[var(--eh-rule)]">
                    <h3 class="text-sm sm:text-base font-heading font-black text-[var(--eh-ink)] tracking-tight">Deployment Feed</h3>
                    <p class="text-[11px] text-[var(--eh-text-muted)] font-medium mt-0.5">Real-time build pipeline logs</p>
                </div>

                @if ($recentDeployments->isEmpty())
                    <div class="text-center py-8 text-slate-400 text-xs">
                        <i data-lucide="history" class="w-6 h-6 mx-auto mb-1.5 opacity-50"></i>
                        <p class="font-medium">No deployment runs recorded</p>
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($recentDeployments as $dep)
                            <div class="p-2.5 sm:p-3 rounded-xl bg-[var(--eh-surface)] border border-[var(--eh-card-border)] flex items-start space-x-2.5">
                                <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5 {{ $dep->status === 'live' ? 'bg-emerald-100 text-emerald-700' : ($dep->status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                    <i data-lucide="{{ $dep->status === 'live' ? 'check' : ($dep->status === 'failed' ? 'x-circle' : 'loader') }}" class="w-3.5 h-3.5"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between">
                                        <p class="text-xs font-bold text-[var(--eh-ink)] truncate">{{ $dep->website->name ?? 'Website' }}</p>
                                        <span class="text-[9px] sm:text-[10px] text-[var(--eh-text-subtle)] font-mono">{{ $dep->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-[11px] text-[var(--eh-text-muted)] font-medium capitalize mt-0.5">Status: <span class="font-bold {{ $dep->status === 'live' ? 'text-emerald-600' : '' }}">{{ $dep->status }}</span></p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-4 pt-3 border-t border-[var(--eh-rule)]">
                <div class="flex items-center justify-between text-[11px] font-semibold text-[var(--eh-text-subtle)]">
                    <span>Engine: Ingress / Cloudflare</span>
                    <span class="text-emerald-600 font-extrabold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>v2.0 Active</span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
