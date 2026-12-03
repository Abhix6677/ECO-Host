<!-- Sidebar Partial -->
<!-- Mobile Sidebar Backdrop -->
<div x-show="mobileMenuOpen"
     x-transition:enter="transition-opacity ease-linear duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-linear duration-300"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @click="mobileMenuOpen = false"
     class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 md:hidden"
     style="display: none;"></div>

<!-- Sidebar Container -->
<aside :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
       class="fixed md:static inset-y-0 left-0 z-50 w-56 lg:w-60 bg-white border-r border-[var(--eh-card-border)] flex flex-col justify-between min-h-screen shadow-xl md:shadow-none transition-transform duration-300 ease-in-out shrink-0">
    <div>
        <!-- Logo Header -->
        <div class="h-14 sm:h-16 flex items-center justify-between px-4 sm:px-5 border-b border-[var(--eh-rule)]">
            <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5 group">
                <div class="w-8 h-8 rounded-full overflow-hidden shadow-sm group-hover:scale-105 transition-transform duration-200 shrink-0">
                    <img src="{{ asset('favicon.svg') }}" alt="EcoHost Logo" class="w-full h-full object-contain">
                </div>
                <div>
                    <span class="font-heading font-black text-lg tracking-tight text-[var(--eh-ink)]">
                        Eco<span class="text-[var(--eh-primary)]">Host</span>
                    </span>
                    <span class="block text-[9px] font-bold text-[var(--eh-text-subtle)] tracking-widest uppercase -mt-1">
                        Cloud Platform
                    </span>
                </div>
            </a>
            <!-- Mobile Close Button -->
            <button @click="mobileMenuOpen = false"
                    type="button"
                    aria-label="Close menu"
                    class="md:hidden p-1 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="p-3 space-y-1 font-semibold text-xs sm:text-sm">
            <a href="{{ route('dashboard') }}"
               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-[var(--eh-primary)] text-white shadow-md shadow-indigo-600/20' : 'text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)]' }}">
                <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                <span>Dashboard</span>
            </a>

            <a href="{{ Route::has('websites.index') ? route('websites.index') : '#' }}"
               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl transition-all duration-200 {{ (request()->routeIs('websites.*') && !request()->routeIs('websites.create')) ? 'bg-[var(--eh-primary)] text-white shadow-md shadow-indigo-600/20' : 'text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)]' }}">
                <i data-lucide="globe" class="w-4 h-4 shrink-0"></i>
                <span>My Websites</span>
            </a>

            <a href="{{ Route::has('websites.create') ? route('websites.create') : '#' }}"
               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('websites.create') ? 'bg-[var(--eh-primary)] text-white shadow-md shadow-indigo-600/20' : 'text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)]' }}">
                <i data-lucide="upload-cloud" class="w-4 h-4 shrink-0 {{ request()->routeIs('websites.create') ? 'text-white' : 'text-[var(--eh-primary)]' }}"></i>
                <span>Upload Website</span>
            </a>

            <a href="{{ Route::has('deployments.index') ? route('deployments.index') : '#' }}"
               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('deployments.*') ? 'bg-[var(--eh-primary)] text-white shadow-md shadow-indigo-600/20' : 'text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)]' }}">
                <i data-lucide="rocket" class="w-4 h-4 shrink-0"></i>
                <span>Deployments</span>
            </a>

            <!-- Terminal (Hybrid Distributed Cluster Web Terminal) -->
            <a href="{{ route('terminal.index') }}"
               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('terminal.*') ? 'bg-[var(--eh-primary)] text-white shadow-md shadow-indigo-600/20' : 'text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)]' }}">
                <i data-lucide="terminal" class="w-4 h-4 shrink-0 {{ request()->routeIs('terminal.*') ? 'text-white' : 'text-emerald-600' }}"></i>
                <span class="flex-1">Terminal</span>
                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded-full {{ request()->routeIs('terminal.*') ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800' }}">Cluster</span>
            </a>

            @if(Auth::check() && Auth::user()->is_admin)
            <a href="{{ route('admin.nodes') }}"
               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.nodes*') ? 'bg-[var(--eh-primary)] text-white shadow-md shadow-indigo-600/20' : 'text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)]' }}">
                <i data-lucide="server" class="w-4 h-4 shrink-0"></i>
                <span class="flex-1">Admin Nodes</span>
                {{-- Live health dot: green only when at least one node has a fresh heartbeat; red otherwise. --}}
                @php $ehHealthyCount = \App\Models\Node::all()->filter(fn ($n) => in_array($n->status, [\App\Models\Node::STATUS_ACTIVE, \App\Models\Node::STATUS_AVAILABLE]) && $n->isHeartbeatFresh())->count(); @endphp
                <span class="w-1.5 h-1.5 rounded-full {{ $ehHealthyCount > 0 ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}" title="{{ $ehHealthyCount > 0 ? $ehHealthyCount.' node'.($ehHealthyCount === 1 ? '' : 's').' online' : 'No nodes online' }}"></span>
            </a>

            <a href="{{ route('admin.ai.settings') }}"
               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.ai.*') ? 'bg-[var(--eh-primary)] text-white shadow-md shadow-indigo-600/20' : 'text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)]' }}">
                <i data-lucide="cpu" class="w-4 h-4 shrink-0"></i>
                <span class="flex-1">AI Engine Config</span>
                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded-full bg-indigo-100 text-indigo-700">AI</span>
            </a>
            @endif

            <a href="{{ route('settings.index') }}"
               class="flex items-center space-x-2.5 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('settings.*') ? 'bg-[var(--eh-primary)] text-white shadow-md shadow-indigo-600/20' : 'text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)]' }}">
                <i data-lucide="settings" class="w-4 h-4 shrink-0"></i>
                <span>Settings</span>
            </a>
        </nav>
    </div>

    <!-- Bottom User Section -->
    <div class="p-3 border-t border-[var(--eh-rule)]">
        <div class="bg-[var(--eh-surface)] border border-[var(--eh-card-border)] p-2.5 rounded-xl flex items-center justify-between">
            <div class="flex items-center space-x-2.5 overflow-hidden">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-[var(--eh-primary)] to-[var(--eh-primary-2)] flex items-center justify-center text-white font-bold text-xs shadow-sm shrink-0">
                    {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="truncate">
                    <p class="text-xs font-bold text-[var(--eh-ink)] truncate">{{ Auth::user()->name }}</p>
                    <p class="text-[11px] text-[var(--eh-text-muted)] truncate">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Logout" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
