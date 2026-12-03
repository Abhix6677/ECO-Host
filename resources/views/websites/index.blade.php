@extends('layouts.app')

@section('title', 'My Websites')

@section('content')
<div class="space-y-4 sm:space-y-5">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">My Websites</h2>
            <p class="text-xs sm:text-sm font-medium text-[var(--eh-text-muted)] mt-0.5">Manage, deploy, and monitor terminal logs for your static web projects</p>
        </div>
        <a href="{{ route('websites.create') }}"
           class="inline-flex items-center space-x-2 px-3.5 sm:px-4 py-2 sm:py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition transform active:scale-95 shrink-0 w-fit">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Upload New Website</span>
        </a>
    </div>

    @if ($websites->isEmpty())
        <!-- Empty State -->
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-8 sm:p-12 text-center shadow-xs">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-[var(--eh-surface)] border border-indigo-100 flex items-center justify-center mx-auto mb-3.5 shadow-xs">
                <i data-lucide="file-archive" class="w-6 h-6 sm:w-7 sm:h-7 text-[var(--eh-primary)]"></i>
            </div>
            <h3 class="text-lg sm:text-xl font-heading font-black text-[var(--eh-ink)] mb-1.5">No Websites Yet</h3>
            <p class="text-[var(--eh-text-muted)] text-xs sm:text-sm max-w-sm mx-auto mb-4 font-medium">
                Upload your first static website ZIP to get started. EcoHost will validate, extract, and host it instantly on EcoHost Cloud with 1-click tunnels.
            </p>
            <a href="{{ route('websites.create') }}"
               class="inline-flex items-center space-x-2 px-4 py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition transform active:scale-95">
                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                <span>Upload First Website</span>
            </a>
        </div>
    @else
        <!-- Website Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-4">
            @foreach ($websites as $site)
                @php
                    $cardLiveUrl = $site->getWorldwideLiveUrl();
                    $hostName = parse_url($cardLiveUrl, PHP_URL_HOST) ?? ($site->slug . '.lvh.me');
                    $openUrl = $site->live_url ?: url('/live/' . $site->slug);
                @endphp
                <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-3.5 sm:p-4 flex flex-col justify-between hover:border-[var(--eh-primary-3)] hover:shadow-md transition-all duration-200 group cursor-pointer relative shadow-xs"
                     x-data="websiteCardItem({
                         id: {{ $site->id }},
                         status: '{{ $site->status }}',
                         liveUrl: '{{ $cardLiveUrl }}',
                         openUrl: '{{ $openUrl }}',
                         hostname: '{{ $hostName }}',
                         pollUrl: '{{ route('websites.status', $site) }}'
                     })"
                     @click="window.location='{{ route('websites.show', $site) }}'">

                    <div>
                        <!-- Site Header -->
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center space-x-2.5 min-w-0">
                                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-[var(--eh-primary)] shrink-0 group-hover:bg-[var(--eh-primary)] group-hover:text-white shadow-xs transition duration-200">
                                    <i data-lucide="globe" class="w-4 h-4 sm:w-4.5 sm:h-4.5"></i>
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('websites.show', $site) }}"
                                       @click.stop
                                       class="font-heading font-bold text-[var(--eh-ink)] text-xs sm:text-sm truncate hover:text-[var(--eh-primary)] transition block">
                                        {{ $site->name }}
                                    </a>
                                    <div class="flex items-center space-x-1.5 mt-0.5">
                                        <p class="text-[11px] text-[var(--eh-text-subtle)] font-mono truncate font-medium">{{ $site->slug }}</p>
                                        @if ($site->project_type === 'laravel')
                                            <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded bg-red-50 text-red-700 text-[9px] font-extrabold border border-red-200">
                                                <i data-lucide="flame" class="w-2.5 h-2.5"></i>
                                                <span>{{ $site->framework ?? 'Laravel' }}</span>
                                            </span>
                                        @elseif ($site->project_type === 'nodejs')
                                            <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded bg-emerald-50 text-emerald-700 text-[9px] font-extrabold border border-emerald-200">
                                                <i data-lucide="box" class="w-2.5 h-2.5"></i>
                                                <span>{{ $site->framework ?? 'Node.js' }}</span>
                                            </span>
                                        @elseif ($site->project_type === 'python')
                                            <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded bg-amber-50 text-amber-800 text-[9px] font-extrabold border border-amber-200">
                                                <i data-lucide="terminal" class="w-2.5 h-2.5"></i>
                                                <span>{{ $site->framework ?? 'Python' }}</span>
                                            </span>
                                        @elseif ($site->project_type === 'php')
                                            <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded bg-sky-50 text-sky-700 text-[9px] font-extrabold border border-sky-200">
                                                <i data-lucide="code-2" class="w-2.5 h-2.5"></i>
                                                <span>PHP {{ $site->php_version ?? '8.2' }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded bg-teal-50 text-teal-700 text-[9px] font-extrabold border border-teal-200">
                                                <i data-lucide="file-code" class="w-2.5 h-2.5"></i>
                                                <span>Static</span>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Status Badge -->
                            <div>
                                <template x-if="currentStatus === 'live'">
                                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200 shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        <span>Live</span>
                                    </span>
                                </template>
                                <template x-if="currentStatus === 'deploying'">
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold border border-amber-200 shrink-0 shadow-2xs">
                                        <svg class="animate-spin -ml-0.5 mr-1 h-3 w-3 text-amber-600 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                        <span>Deploying...</span>
                                    </span>
                                </template>
                                <template x-if="currentStatus === 'failed'">
                                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold border border-rose-200 shrink-0">
                                        <svg class="w-3 h-3 text-rose-600 inline mr-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                                        <span>Failed</span>
                                    </span>
                                </template>
                                <template x-if="currentStatus === 'uploading'">
                                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[11px] font-bold border border-blue-200 shrink-0">
                                        <span>Uploading</span>
                                    </span>
                                </template>
                                <template x-if="currentStatus !== 'live' && currentStatus !== 'deploying' && currentStatus !== 'failed' && currentStatus !== 'uploading'">
                                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-200 shrink-0">
                                        <span>Ready</span>
                                    </span>
                                </template>
                            </div>
                        </div>

                        <!-- Real-time Deployment Alert Banners -->
                        <div x-show="currentStatus === 'deploying'" x-cloak class="mb-3 px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-medium flex items-center space-x-2">
                            <span class="relative flex h-2 w-2 shrink-0">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                            </span>
                            <span class="truncate">Deploying live in background... Live link will appear here.</span>
                        </div>

                        <div x-show="justWentLive" x-cloak class="mb-3 px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-medium flex items-center space-x-2 transition-all">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                            <span class="truncate font-bold">🚀 Deployment complete! Your site is live worldwide.</span>
                        </div>

                        <!-- Metadata Row -->
                        <div class="mb-3.5 space-y-2 text-xs text-[var(--eh-text-muted)] font-medium">
                            <div class="flex items-center justify-between">
                                <span class="flex items-center space-x-1.5">
                                    <i data-lucide="cpu" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span>Runtime</span>
                                </span>
                                <span class="font-bold text-[var(--eh-ink)] uppercase text-[10px] sm:text-[11px]">
                                    {{ $site->project_type ?? 'static' }}
                                    @if ($site->isDynamic() && $site->php_version)
                                        <span class="text-[var(--eh-primary)] font-mono">({{ $site->php_version }})</span>
                                    @endif
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="flex items-center space-x-1.5">
                                    <i data-lucide="hard-drive" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span>Payload Size</span>
                                </span>
                                <span class="font-mono font-bold text-[var(--eh-ink)] text-[11px]">
                                    @if ($site->size_kb >= 1024)
                                        {{ number_format($site->size_kb / 1024, 2) }} MB
                                    @else
                                        {{ $site->size_kb }} KB
                                    @endif
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="flex items-center space-x-1.5">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span>Uploaded</span>
                                </span>
                                <span class="font-semibold text-[var(--eh-ink)] text-[11px]">{{ $site->created_at->diffForHumans() }}</span>
                            </div>

                            <!-- Dynamic Live URL Row -->
                            <div x-show="currentStatus === 'live' && currentLiveUrl" class="flex items-center justify-between">
                                <span class="flex items-center space-x-1.5">
                                    <svg class="w-3.5 h-3.5 text-[var(--eh-primary)] inline" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                                    <span>Live URL</span>
                                </span>
                                <a :href="currentLiveUrl" target="_blank" @click.stop
                                   class="font-mono font-bold text-emerald-600 hover:text-emerald-800 hover:underline truncate max-w-[150px] text-[11px] transition"
                                   :title="currentLiveUrl"
                                   x-text="currentHostname">
                                    {{ $hostName }}
                                </a>
                            </div>

                            @if ($site->last_health_status && $site->last_health_status !== 'unknown')
                                <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                                    <span class="flex items-center space-x-1.5">
                                        <i data-lucide="activity" class="w-3.5 h-3.5 {{ $site->last_health_status === 'healthy' ? 'text-emerald-500' : 'text-rose-500' }}"></i>
                                        <span>Probe Health</span>
                                    </span>
                                    <span class="inline-flex items-center space-x-1 font-mono text-[10px] font-bold px-1.5 py-0.5 rounded {{ $site->last_health_status === 'healthy' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $site->last_health_status === 'healthy' ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                                        <span>{{ $site->last_health_status === 'healthy' ? ($site->last_latency_ms ? $site->last_latency_ms . 'ms' : 'HEALTHY') : 'DOWN' }}</span>
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Card Footer & Actions -->
                    <div class="space-y-2.5 pt-3 border-t border-[var(--eh-rule)]">
                        <div class="flex items-center justify-between text-xs text-[var(--eh-primary)] group-hover:text-indigo-800 font-extrabold transition">
                            <span class="flex items-center space-x-1.5">
                                <i data-lucide="terminal" class="w-3.5 h-3.5"></i>
                                <span>Logs &amp; Config</span>
                            </span>
                            <i data-lucide="chevron-right" class="w-3.5 h-3.5 transform group-hover:translate-x-1 transition"></i>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center gap-1.5">
                            {{-- State 1: When deploying, show a disabled deploying indicator --}}
                            <template x-if="currentStatus === 'deploying'">
                                <button type="button" disabled @click.stop
                                        class="flex-1 py-1.5 sm:py-2 px-2.5 bg-amber-50 text-amber-700 border border-amber-200 font-bold text-xs rounded-lg flex items-center justify-center space-x-1.5 cursor-not-allowed">
                                    <svg class="animate-spin h-3.5 w-3.5 text-amber-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    <span>Deploying...</span>
                                </button>
                            </template>

                            {{-- State 2: When not live and not deploying, show Deploy button --}}
                            <template x-if="currentStatus !== 'live' && currentStatus !== 'deploying'">
                                <form method="POST" action="{{ Route::has('websites.deploy') ? route('websites.deploy', $site) : '#' }}" class="flex-1" @click.stop @submit="isDeployingAction = true; currentStatus = 'deploying'; startPolling();">
                                    @csrf
                                    <button type="submit"
                                            :disabled="isDeployingAction"
                                            class="w-full py-1.5 sm:py-2 px-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] active:scale-95 text-white font-bold text-xs rounded-lg shadow-sm shadow-indigo-500/20 transition flex items-center justify-center space-x-1.5 disabled:opacity-75">
                                        <svg class="w-3.5 h-3.5" :class="isDeployingAction ? 'animate-spin' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/></svg>
                                        <span x-text="isDeployingAction ? 'Deploying...' : 'Deploy'">Deploy</span>
                                    </button>
                                </form>
                            </template>

                            {{-- State 3: When live, show Redeploy button --}}
                            <template x-if="currentStatus === 'live'">
                                <form method="POST" action="{{ Route::has('websites.deploy') ? route('websites.deploy', $site) : '#' }}" class="flex-1" @click.stop @submit="isDeployingAction = true; currentStatus = 'deploying'; startPolling();">
                                    @csrf
                                    <button type="submit"
                                            :disabled="isDeployingAction"
                                            class="w-full py-1.5 sm:py-2 px-2.5 bg-slate-100 hover:bg-slate-200 text-[var(--eh-ink)] border border-slate-200 shadow-xs font-bold text-xs rounded-lg transition active:scale-95 flex items-center justify-center space-x-1.5 disabled:opacity-75">
                                        <svg class="w-3.5 h-3.5 text-[var(--eh-primary)]" :class="isDeployingAction ? 'animate-spin' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
                                        <span x-text="isDeployingAction ? 'Redeploying...' : 'Redeploy'">Redeploy</span>
                                    </button>
                                </form>
                            </template>

                            {{-- Open Live Domain (shown whenever live) --}}
                            <template x-if="currentStatus === 'live' && currentOpenUrl">
                                <a :href="currentOpenUrl" target="_blank" @click.stop
                                   class="py-1.5 sm:py-2 px-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-xs rounded-lg border border-emerald-200 transition active:scale-95 flex items-center space-x-1"
                                   :title="'Open ' + currentOpenUrl">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                                    <span>Open</span>
                                </a>
                            </template>

                            {{-- Delete Button with Confirmation Modal --}}
                            <button @click.stop="showConfirm = true"
                                    class="p-1.5 sm:p-2 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs rounded-lg border border-rose-200 transition active:scale-95 flex items-center justify-center"
                                    title="Delete Website">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Delete Confirmation Modal -->
                    <div x-show="showConfirm" x-transition
                         @click.stop
                         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
                         x-cloak>
                        <div class="bg-white border border-rose-200 rounded-2xl p-4 sm:p-5 max-w-sm w-full shadow-xl">
                            <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center mx-auto mb-3">
                                <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600"></i>
                            </div>
                            <h3 class="text-base sm:text-lg font-heading font-black text-[var(--eh-ink)] text-center mb-1.5">Delete Website?</h3>
                            <p class="text-xs text-[var(--eh-text-muted)] text-center mb-4 font-medium">
                                <strong class="text-[var(--eh-ink)]">{{ $site->name }}</strong> and all associated extracted files will be permanently deleted. This action cannot be undone.
                            </p>
                            <div class="flex gap-2">
                                <button @click="showConfirm = false"
                                        class="flex-1 py-2 px-3 text-xs font-bold text-[var(--eh-ink)] bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg transition">
                                    Cancel
                                </button>
                                <form method="POST" action="{{ route('websites.destroy', $site) }}" class="flex-1">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="w-full py-2 px-3 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-xs rounded-lg transition">
                                        Yes, Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        @if ($websites->hasPages())
            <div class="flex justify-center mt-6">
                {{ $websites->links() }}
            </div>
        @endif
    @endif

</div>

@push('scripts')
<script>
function websiteCardItem(config) {
    return {
        showConfirm: false,
        isDeployingAction: false,
        currentStatus: config.status,
        currentLiveUrl: config.liveUrl,
        currentOpenUrl: config.openUrl,
        currentHostname: config.hostname,
        justWentLive: false,
        pollTimer: null,

        init() {
            if (this.currentStatus === 'deploying') {
                this.startPolling();
            }
        },

        startPolling() {
            if (this.pollTimer) return;
            this.pollTimer = setInterval(() => {
                fetch(config.pollUrl, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (!data) return;
                    if (data.website_status) {
                        const previousStatus = this.currentStatus;
                        this.currentStatus = data.website_status;

                        if (data.is_live && data.live_url) {
                            this.currentLiveUrl = data.live_url;
                            this.currentOpenUrl = data.open_url || data.live_url;
                            this.currentHostname = data.hostname || this.currentHostname;

                            if (previousStatus === 'deploying') {
                                this.justWentLive = true;
                                setTimeout(() => {
                                    this.justWentLive = false;
                                }, 8000);
                            }

                            clearInterval(this.pollTimer);
                            this.pollTimer = null;
                            this.isDeployingAction = false;
                        } else if (data.is_failed) {
                            clearInterval(this.pollTimer);
                            this.pollTimer = null;
                            this.isDeployingAction = false;
                        }
                    }
                })
                .catch(err => {
                    console.debug('Status check note:', err);
                });
            }, 2500);
        },

        destroy() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
            }
        }
    };
}
</script>
@endpush
@endsection
