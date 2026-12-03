<!-- Navbar Partial -->
<header class="h-14 sm:h-16 bg-white/90 backdrop-blur-md border-b border-[var(--eh-rule)] px-3.5 sm:px-6 flex items-center justify-between sticky top-0 z-30 transition-all">
    <div class="flex items-center space-x-3 min-w-0">
        <!-- Mobile Menu Toggle Button -->
        <button @click="mobileMenuOpen = !mobileMenuOpen"
                type="button"
                aria-label="Toggle navigation menu"
                class="md:hidden p-1.5 text-slate-600 hover:text-[var(--eh-primary)] rounded-lg border border-[var(--eh-card-border)] bg-slate-50 hover:bg-slate-100 transition">
            <i data-lucide="menu" class="w-4 h-4"></i>
        </button>

        <h1 class="text-sm sm:text-base font-heading font-extrabold text-[var(--eh-ink)] tracking-tight truncate">
            @yield('title', 'Dashboard')
        </h1>
    </div>

    <!-- Status Indicator & User Quick Menu -->
    <div class="flex items-center space-x-2.5 sm:space-x-3.5 shrink-0">
        @include('partials.currency-selector')
        {{-- Live cluster status: derived from the real node records (fresh heartbeat + active/available status). Never hardcoded. --}}
        @php
            $ehNodes = \App\Models\Node::all();
            $ehHealthyNodes = $ehNodes->filter(fn ($n) => in_array($n->status, [\App\Models\Node::STATUS_ACTIVE, \App\Models\Node::STATUS_AVAILABLE]) && $n->isHeartbeatFresh());
            $ehPrimaryNode = $ehHealthyNodes->firstWhere('status', \App\Models\Node::STATUS_ACTIVE) ?? $ehHealthyNodes->first();
        @endphp
        @if($ehPrimaryNode)
            <div class="hidden sm:inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-[11px] font-bold shadow-sm whitespace-nowrap" title="{{ $ehHealthyNodes->count() }} node{{ $ehHealthyNodes->count() === 1 ? '' : 's' }} online">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                <span>{{ \Illuminate\Support\Str::limit($ehPrimaryNode->name, 18) }}{{ $ehPrimaryNode->network_latency_ms ? ' · '.round($ehPrimaryNode->network_latency_ms).' ms' : '' }} · online</span>
            </div>
        @elseif($ehNodes->isNotEmpty())
            <div class="hidden sm:inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200/80 text-amber-800 text-[11px] font-bold shadow-sm whitespace-nowrap" title="Nodes are registered but none has a fresh heartbeat">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse shrink-0"></span>
                <span>Degraded · No nodes online</span>
            </div>
        @else
            <div class="hidden sm:inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-full bg-rose-50 border border-rose-200/80 text-rose-800 text-[11px] font-bold shadow-sm whitespace-nowrap">
                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                <span>No nodes configured</span>
            </div>
        @endif

        <div class="h-4 w-px bg-slate-200 hidden sm:block"></div>

        <div class="flex items-center space-x-2">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-gradient-to-tr from-[var(--eh-primary)] to-[var(--eh-primary-2)] flex items-center justify-center font-bold text-white text-xs shadow-sm">
                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
            </div>
            <span class="text-xs sm:text-sm font-semibold text-[var(--eh-ink)] hidden sm:inline-block max-w-[120px] truncate">
                {{ Auth::user()->name }}
            </span>
        </div>
    </div>
</header>
