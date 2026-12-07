@extends('layouts.app')

@section('title', 'Distributed Cluster Web Terminal')

@section('content')
{{-- xterm.js + Fit/WebLinks addons are bundled locally via Vite (resources/js/app.js) — no CDN. --}}

{{-- Terminal page: dedicated two-column layout. Left = terminal area (or the
     locked upgrade panel when the user has no active plan); right = Plans &
     options rail. A plan-less user stays ON this page -- no redirect to the
     homepage pricing anchor. --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
    <div class="xl:col-span-2 space-y-4 min-w-0">
        @if($hasTerminalAccess ?? false)
<div x-data="clusterTerminal()" x-init="initTerminal()" class="space-y-4">

    <!-- Top Cluster Telemetry Header Bar -->
    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

            <!-- Title & Cluster Health Indicator -->
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-center text-emerald-400 shadow-sm shrink-0">
                    <i data-lucide="terminal" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="flex items-center space-x-2">
                        <h2 class="text-base sm:text-lg font-heading font-black text-[var(--eh-ink)] tracking-tight">
                            Hybrid Distributed Cluster Terminal
                        </h2>
                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span x-text="clusterMetrics.active_nodes + ' / ' + clusterMetrics.total_nodes + ' Nodes Active'"></span>
                        </span>
                    </div>
                    <p class="text-xs text-[var(--eh-text-muted)] font-medium mt-0.5">
                        Coordinated distributed computing across Linux, Windows &amp; Android Termux devices.
                    </p>
                </div>
            </div>

            <!-- Controls: Mode Selector, Target Node, and Action Modals -->
            <div class="flex flex-wrap items-center gap-2">

                <!-- Mode Selector Pills -->
                <div class="inline-flex p-1 bg-slate-100 rounded-xl border border-slate-200">
                    <button type="button"
                            @click="setMode('normal')"
                            :class="currentMode === 'normal' ? 'bg-white text-slate-900 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                            class="px-2.5 py-1 text-xs rounded-lg transition-all flex items-center space-x-1.5">
                        <i data-lucide="cpu" class="w-3.5 h-3.5 text-blue-500"></i>
                        <span>Normal Shell</span>
                    </button>
                    <button type="button"
                            @click="setMode('distributed')"
                            :class="currentMode === 'distributed' ? 'bg-white text-indigo-700 shadow-xs font-bold' : 'text-slate-600 hover:text-indigo-600 font-semibold'"
                            class="px-2.5 py-1 text-xs rounded-lg transition-all flex items-center space-x-1.5">
                        <i data-lucide="git-fork" class="w-3.5 h-3.5 text-indigo-500"></i>
                        <span>Distributed</span>
                    </button>
                    <button type="button"
                            @click="setMode('hybrid')"
                            :class="currentMode === 'hybrid' ? 'bg-white text-emerald-700 shadow-xs font-bold' : 'text-slate-600 hover:text-emerald-600 font-semibold'"
                            class="px-2.5 py-1 text-xs rounded-lg transition-all flex items-center space-x-1.5">
                        <i data-lucide="layers" class="w-3.5 h-3.5 text-emerald-500"></i>
                        <span>Hybrid Runtime</span>
                    </button>
                </div>

                <!-- Target Node Selector (Active in Normal Shell Mode) -->
                <div class="relative">
                    <select x-model="selectedNodeId"
                            @change="switchNode()"
                            class="text-xs font-bold text-slate-800 bg-white border border-slate-300 rounded-xl px-3 py-1.5 pr-8 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none shadow-xs">
                        <option value="cluster" {{ $session->active_node_id === null ? 'selected' : '' }}>
                            🌐 Unified Cluster Fabric (All Active Nodes)
                        </option>
                        @foreach ($nodes as $n)
                            <option value="{{ $n->id }}" {{ $session->active_node_id === $n->id ? 'selected' : '' }}>
                                {{ $n->name }} ({{ strtoupper($n->os_type ?: 'linux') }} · {{ round($n->getEstimatedFreeRamMb()) }}MB Free)
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Quick Node Switcher (Ctrl+K) -->
                <button type="button"
                        @click="openNodePalette()"
                        class="hidden sm:flex items-center space-x-1 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:text-indigo-600 bg-slate-50 hover:bg-indigo-50/60 rounded-xl border border-slate-200 shadow-xs transition"
                        title="Node Quick-Switcher (Ctrl+K / Cmd+K)">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400"></i>
                    <span>Switcher</span>
                    <kbd class="px-1.5 py-0.2 text-[10px] font-mono bg-white border border-slate-300 rounded text-slate-500 shadow-2xs font-bold">^K</kbd>
                </button>

                <!-- Terminal Layout Toggle (Single vs Split View) -->
                <button type="button"
                        @click="toggleLayout()"
                        :class="terminalLayout === 'split' ? 'bg-indigo-50 border-indigo-300 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 border-slate-200'"
                        class="p-2 rounded-xl border shadow-xs transition flex items-center justify-center"
                        :title="terminalLayout === 'split' ? 'Switch to Full Width Terminal (Alt+L)' : 'Switch to Split Layout with Live Node Telemetry (Alt+L)'">
                    <i data-lucide="columns-2" class="w-4 h-4"></i>
                </button>

                <!-- Tool Drawers Toggle Buttons -->
                <button type="button"
                        @click="showMetricsDrawer = !showMetricsDrawer"
                        class="p-2 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded-xl border border-slate-200 shadow-xs transition"
                        title="Cluster Hardware Metrics (Alt+M)">
                    <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                </button>

                <button type="button"
                        @click="showFilesModal = true; loadFiles()"
                        class="p-2 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded-xl border border-slate-200 shadow-xs transition"
                        title="Node File Transfer">
                    <i data-lucide="folder-open" class="w-4 h-4"></i>
                </button>

                <button type="button"
                        @click="showJobsDrawer = !showJobsDrawer; loadJobs()"
                        class="p-2 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded-xl border border-slate-200 shadow-xs transition relative"
                        title="Distributed Jobs (Alt+J)">
                    <i data-lucide="workflow" class="w-4 h-4"></i>
                    <span x-show="activeJobsCount > 0" class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                </button>

                <!-- Keyboard Shortcuts Reference -->
                <button type="button"
                        @click="showShortcutsModal = true"
                        class="p-2 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded-xl border border-slate-200 shadow-xs transition"
                        title="Keyboard Shortcuts & Hotkeys (Alt+?)">
                    <i data-lucide="keyboard" class="w-4 h-4"></i>
                </button>

                <button type="button"
                        @click="clearTerminal()"
                        class="p-2 text-slate-600 hover:text-rose-600 hover:bg-slate-100 rounded-xl border border-slate-200 shadow-xs transition"
                        title="Clear Terminal Screen (Ctrl+L)">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>

                <button type="button"
                        @click="showAgentModal = true"
                        class="px-2.5 py-1.5 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl shadow-xs transition flex items-center space-x-1.5"
                        title="Node Setup & Agent Upgrade">
                    <i data-lucide="download-cloud" class="w-3.5 h-3.5 text-indigo-600"></i>
                    <span class="hidden sm:inline">Node Setup</span>
                </button>
            </div>
        </div>

        <!-- Metric Stat Cards (Accurately reporting discrete per-node RAM & CPU) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-4 pt-3 border-t border-[var(--eh-rule)] text-xs">
            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-2.5">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Compute Capacity</span>
                <span class="font-extrabold text-slate-800 text-sm mt-0.5 block" x-text="clusterMetrics.total_cpu_cores + ' Cores Across ' + clusterMetrics.active_nodes + ' Nodes'"></span>
                <span class="text-[10px] text-slate-500" x-text="'Avg CPU Load: ' + clusterMetrics.average_cpu_usage + '%'"></span>
            </div>

            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-2.5">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Partitioned RAM</span>
                <span class="font-extrabold text-slate-800 text-sm mt-0.5 block" x-text="(clusterMetrics.cluster_ram.total_physical_formatted || (clusterMetrics.cluster_ram.total_physical_mb + ' MB')) + ' Physical'"></span>
                <span class="text-[10px] text-emerald-600 font-semibold" x-text="(clusterMetrics.cluster_ram.free_physical_formatted || (clusterMetrics.cluster_ram.free_physical_mb + ' MB')) + ' Free Available'"></span>
            </div>

            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-2.5">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Max Single Task RAM</span>
                <span class="font-extrabold text-indigo-700 text-sm mt-0.5 block" x-text="(clusterMetrics.cluster_ram.largest_single_node_formatted || (clusterMetrics.cluster_ram.largest_single_node_mb + ' MB'))"></span>
                <span class="text-[10px] text-slate-500">Discrete node limit</span>
            </div>

            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-2.5">
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Job Concurrency</span>
                <span class="font-extrabold text-emerald-700 text-sm mt-0.5 block" x-text="clusterMetrics.available_job_slots + ' Slots Available'"></span>
                <span class="text-[10px] text-slate-500" x-text="clusterMetrics.active_jobs_count + ' Running Tasks'"></span>
            </div>
        </div>

        <!-- Real Memory Architecture Disclaimer -->
        <div class="mt-2 text-[10px] text-slate-400 flex items-center space-x-1.5">
            <i data-lucide="info" class="w-3 h-3 text-slate-400 shrink-0"></i>
            <span>Architecture Note: RAM is physically partitioned per node and executed within node memory boundaries. No unified false memory space is presented.</span>
        </div>
    </div>

    <!-- Main Terminal Container & xterm Window (Single or Split Layout) -->
    <div :class="terminalLayout === 'split' ? 'grid grid-cols-1 lg:grid-cols-12 gap-4' : ''">
        <!-- Terminal Column -->
        <div :class="terminalLayout === 'split' ? 'lg:col-span-8' : 'w-full'"
             class="bg-[#0f141c] border border-slate-800 rounded-2xl shadow-xl overflow-hidden flex flex-col transition-all" style="height: 600px;">
            <!-- Terminal Header Toolbar -->
            <div class="bg-[#171d28] border-b border-slate-800/80 px-4 py-2.5 flex items-center justify-between shrink-0">
                <div class="flex items-center space-x-2">
                    <span class="w-3 h-3 rounded-full bg-rose-500/80 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-amber-500/80 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-emerald-500/80 inline-block"></span>

                    <!-- Static View with Name & Pencil Edit Button -->
                    <div x-show="!isEditingName" class="flex items-center space-x-1.5 ml-2">
                        <span class="text-xs font-mono text-slate-400 font-semibold cursor-pointer hover:text-slate-200 transition"
                              @dblclick="startEditingName()"
                              x-text="'ecohost-cluster: ' + sessionName"
                              title="Double click or click pencil to rename"></span>
                        <button type="button"
                                @click="startEditingName()"
                                class="p-1 rounded text-slate-400 hover:text-white hover:bg-slate-800/80 transition"
                                title="Edit terminal name">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                                <path d="m15 5 4 4"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Inline Edit Box -->
                    <div x-show="isEditingName" x-cloak class="flex items-center space-x-1.5 ml-2">
                        <span class="text-xs font-mono text-slate-500 font-semibold">ecohost-cluster:</span>
                        <input type="text"
                               x-ref="nameInput"
                               x-model="editSessionNameInput"
                               @keydown.enter.prevent="saveSessionName()"
                               @keydown.escape.prevent="cancelEditingName()"
                               :disabled="isRenamingSession"
                               maxlength="100"
                               class="bg-[#0f141c] border border-indigo-500 focus:border-indigo-400 focus:ring-1 focus:ring-indigo-400 rounded px-2 py-0.5 text-xs font-mono text-white focus:outline-none w-36 sm:w-52 shadow-inner"
                               placeholder="Session name" />
                        <button type="button"
                                @click="saveSessionName()"
                                :disabled="isRenamingSession"
                                class="p-1 rounded bg-emerald-600/30 text-emerald-400 hover:bg-emerald-600/50 hover:text-emerald-300 transition"
                                title="Save (Enter)">
                            <svg x-show="!isRenamingSession" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <svg x-show="isRenamingSession" class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                            </svg>
                        </button>
                        <button type="button"
                                @click="cancelEditingName()"
                                :disabled="isRenamingSession"
                                class="p-1 rounded bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-white transition"
                                title="Cancel (Esc)">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="6" x2="6" y2="18"/>
                                <line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center space-x-3 text-xs font-mono">
                    <!-- Mode Badge -->
                    <span :class="{
                        'bg-blue-900/60 text-blue-300 border-blue-700': currentMode === 'normal',
                        'bg-indigo-900/60 text-indigo-300 border-indigo-700': currentMode === 'distributed',
                        'bg-emerald-900/60 text-emerald-300 border-emerald-700': currentMode === 'hybrid'
                    }" class="px-2 py-0.5 rounded border text-[11px] font-bold uppercase tracking-wider">
                        <span x-text="'[' + currentMode.toUpperCase() + ']'"></span>
                    </span>

                    <!-- Active Node & Working Dir -->
                    <span class="text-slate-400 hidden sm:inline" x-text="activeNodeName + ' (' + workingDir + ')'"></span>

                    <!-- Quick Switcher Hotkey Badge -->
                    <button type="button" @click="openNodePalette()" class="hidden md:inline-flex items-center space-x-1 px-1.5 py-0.5 rounded bg-slate-800/80 border border-slate-700 text-[10px] text-slate-400 hover:text-white transition" title="Node Switcher (Ctrl+K)">
                        <span>Switch</span>
                        <kbd class="text-[9px] text-slate-300 font-bold">^K</kbd>
                    </button>

                    <button type="button" @click="toggleLayout()" class="text-slate-400 hover:text-white transition" :title="terminalLayout === 'split' ? 'Collapse Split (Alt+L)' : 'Expand Split (Alt+L)'">
                        <i :data-lucide="terminalLayout === 'split' ? 'maximize-2' : 'columns-2'" class="w-3.5 h-3.5"></i>
                    </button>

                    <button type="button" @click="fitTerminal()" class="text-slate-400 hover:text-white transition" title="Refit Terminal">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>

            <!-- xterm.js Rendering Box -->
            <div id="terminal-container"
                 @click="focusTerminal()"
                 class="flex-1 w-full p-2 bg-[#0f141c] overflow-hidden cursor-text"></div>

            <!-- Terminal Command Quick Input & Submit Bar -->
            <div class="bg-[#171d28] border-t border-slate-800/80 px-3 py-2 flex items-center space-x-2 shrink-0">
                <span class="text-emerald-400 font-mono text-xs font-bold pl-1" x-text="promptLabel"></span>
                <input type="text"
                       x-model="commandInput"
                       @input="syncFromBottomInput($event.target.value)"
                       @keydown.enter.prevent="submitCommand()"
                       @keydown.up.prevent="historyPrev()"
                       @keydown.down.prevent="historyNext()"
                       placeholder="Type directly in terminal above, or enter command here ('cluster info', 'cluster nodes', 'help')..."
                       class="flex-1 bg-transparent text-slate-100 font-mono text-xs focus:outline-none placeholder-slate-500 py-1" />

                <button type="button"
                        @click="submitCommand()"
                        :disabled="isExecuting"
                        class="px-3 py-1 bg-indigo-600 hover:bg-indigo-500 disabled:bg-slate-700 text-white font-mono text-xs font-bold rounded-lg transition flex items-center space-x-1.5 shadow-sm">
                    <template x-if="!isExecuting">
                        <span class="flex items-center space-x-1">
                            <span>Run</span>
                            <i data-lucide="corner-down-left" class="w-3 h-3"></i>
                        </span>
                    </template>
                    <template x-if="isExecuting">
                        <span class="flex items-center space-x-1">
                            <i data-lucide="loader" class="w-3 h-3 animate-spin"></i>
                            <span>Executing</span>
                        </span>
                    </template>
                </button>
            </div>
        </div>

        <!-- Split View Side Panel (Only in Split Layout) -->
        <div x-show="terminalLayout === 'split'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-x-4"
             x-transition:enter-end="opacity-100 translate-x-0"
             class="lg:col-span-4 flex flex-col space-y-3 overflow-hidden"
             style="height: 600px; display: none;">

            <!-- Quick Node Jumper Panel -->
            <div class="bg-white border border-slate-200 rounded-2xl p-3 shadow-xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-slate-800 flex items-center space-x-1.5">
                        <i data-lucide="server" class="w-3.5 h-3.5 text-indigo-600"></i>
                        <span>Nodes (<span x-text="nodesList.length"></span>)</span>
                    </span>
                    <button type="button" @click="openNodePalette()" class="text-[10px] text-indigo-600 hover:text-indigo-800 font-bold flex items-center space-x-0.5">
                        <span>Switcher</span>
                        <kbd class="px-1 bg-slate-100 rounded text-[9px] font-mono">^K</kbd>
                    </button>
                </div>
                <div class="space-y-1.5 max-h-44 overflow-y-auto pr-1">
                    <div @click="switchByIndex(0)"
                         :class="selectedNodeId === 'cluster' || !selectedNodeId ? 'bg-indigo-50 border-indigo-300 text-indigo-950 font-bold' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100'"
                         class="px-2.5 py-1.5 rounded-xl border text-xs cursor-pointer flex items-center justify-between transition">
                        <div class="flex items-center space-x-2 truncate">
                            <span>🌐</span>
                            <span class="truncate">Unified Cluster Fabric</span>
                        </div>
                        <kbd class="px-1 bg-white border border-slate-200 rounded text-slate-400 font-mono text-[9px]">Alt+0</kbd>
                    </div>

                    <template x-for="(n, idx) in nodesList" :key="n.id">
                        <div @click="switchByIndex(idx + 1)"
                             :class="selectedNodeId == n.id ? 'bg-indigo-50 border-indigo-300 text-indigo-950 font-bold' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100'"
                             class="px-2.5 py-1.5 rounded-xl border text-xs cursor-pointer flex items-center justify-between transition">
                            <div class="flex items-center space-x-2 truncate">
                                <span class="w-2 h-2 rounded-full shrink-0" :class="n.is_usable ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                <span class="truncate" x-text="n.name"></span>
                                <span class="text-[9px] text-slate-400 uppercase font-mono" x-text="n.os_type"></span>
                            </div>
                            <div class="flex items-center space-x-1 shrink-0 font-mono text-[10px]">
                                <span class="text-slate-500 font-semibold" x-text="n.free_ram_mb + 'MB'"></span>
                                <kbd x-show="idx < 9" class="px-1 bg-white border border-slate-200 rounded text-slate-400 text-[9px]" x-text="'Alt+' + (idx + 1)"></kbd>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Active Distributed Jobs Live Feed -->
            <div class="bg-white border border-slate-200 rounded-2xl p-3 shadow-xs flex-1 flex flex-col overflow-hidden">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-slate-800 flex items-center space-x-1.5">
                        <i data-lucide="workflow" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>Active Tasks &amp; Jobs</span>
                    </span>
                    <button type="button" @click="loadJobs()" class="text-[10px] text-indigo-600 hover:text-indigo-800 font-bold">Refresh</button>
                </div>
                <div class="flex-1 overflow-y-auto space-y-1.5 pr-1">
                    <template x-for="job in distributedJobs" :key="job.id">
                        <div class="p-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <div class="flex items-center justify-between font-mono text-[11px]">
                                <span class="font-bold text-slate-800 truncate" x-text="'#' + job.id + ' ' + (job.command || job.name || 'Task')"></span>
                                <span :class="{
                                    'text-amber-700 bg-amber-50 border-amber-200': job.status === 'running' || job.status === 'pending',
                                    'text-emerald-700 bg-emerald-50 border-emerald-200': job.status === 'completed',
                                    'text-rose-700 bg-rose-50 border-rose-200': job.status === 'failed'
                                }" class="px-1.5 py-0.2 rounded border font-bold uppercase text-[9px]" x-text="job.status"></span>
                            </div>
                            <div class="text-[10px] text-slate-400 mt-1 flex items-center justify-between">
                                <span x-text="(job.tasks ? job.tasks.length : 1) + ' node subtask(s)'"></span>
                                <span class="font-mono text-slate-500" x-text="job.created_at ? new Date(job.created_at).toLocaleTimeString() : ''"></span>
                            </div>
                        </div>
                    </template>
                    <div x-show="distributedJobs.length === 0" class="text-center py-8 text-slate-400 text-xs">
                        No active distributed jobs
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Shortcuts / Command Chips -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="text-slate-500 font-bold text-[11px] uppercase tracking-wider">Quick Commands:</span>
        <button @click="runQuickCommand('cluster info')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-mono hover:border-indigo-400 hover:text-indigo-600 shadow-2xs transition">cluster info</button>
        <button @click="runQuickCommand('free -h')" class="px-2.5 py-1 rounded-lg bg-white border border-emerald-300 text-emerald-700 font-mono hover:border-emerald-500 hover:bg-emerald-50 shadow-2xs transition">free -h</button>
        <button @click="runQuickCommand('df -h')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-mono hover:border-indigo-400 hover:text-indigo-600 shadow-2xs transition">df -h</button>
        <button @click="runQuickCommand('sharded: python ecohost_shard_runner.py --size 4gb')" class="px-2.5 py-1 rounded-lg bg-white border border-purple-300 text-purple-700 font-mono hover:border-purple-500 hover:bg-purple-50 shadow-2xs transition">⚡ Run 4GB Workload</button>
        <button @click="runQuickCommand('cluster nodes')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-mono hover:border-indigo-400 hover:text-indigo-600 shadow-2xs transition">cluster nodes</button>
        <button @click="runQuickCommand('broadcast: uname -a || hostname')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-indigo-700 font-mono hover:border-indigo-400 hover:bg-indigo-50 shadow-2xs transition">broadcast: uname -a</button>
        <button @click="runQuickCommand('python -V || python3 -V')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-mono hover:border-indigo-400 hover:text-indigo-600 shadow-2xs transition">python -V</button>
    </div>

    <!-- Cluster Hardware Metrics Slide-Over Drawer -->
    <div x-show="showMetricsDrawer"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-x-full"
         x-transition:enter-end="opacity-100 translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-x-0"
         x-transition:leave-end="opacity-0 translate-x-full"
         class="fixed inset-y-0 right-0 z-50 w-full sm:w-[480px] bg-white border-l border-slate-200 shadow-2xl p-5 overflow-y-auto"
         style="display: none;">

        <div class="flex items-center justify-between pb-4 border-b border-slate-200">
            <div>
                <h3 class="font-heading font-black text-slate-800 text-base">Cluster Hardware Telemetry</h3>
                <p class="text-xs text-slate-500">Live multi-device resource monitor</p>
            </div>
            <button @click="showMetricsDrawer = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="mt-4 space-y-4">
            <template x-for="n in clusterMetrics.nodes" :key="n.id">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <span :class="n.is_usable ? 'bg-emerald-500' : 'bg-rose-500'" class="w-2.5 h-2.5 rounded-full inline-block"></span>
                            <span class="font-bold text-slate-800 text-sm" x-text="n.name"></span>
                        </div>
                        <span class="text-[10px] font-mono font-bold uppercase px-2 py-0.5 rounded bg-slate-200 text-slate-700" x-text="n.os_type + ' / ' + n.architecture"></span>
                    </div>

                    <!-- RAM Progress Bar -->
                    <div>
                        <div class="flex justify-between text-[11px] font-medium text-slate-600 mb-1">
                            <span>RAM Usage</span>
                            <span x-text="n.ram_used_mb + ' / ' + n.ram_total_mb + ' MB (' + n.ram_free_mb + ' MB free)'"></span>
                        </div>
                        <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-600 rounded-full" :style="'width: ' + n.ram_usage_pct + '%'"></div>
                        </div>
                    </div>

                    <!-- CPU & Latency -->
                    <div class="grid grid-cols-3 gap-2 text-center text-[10px] pt-1 border-t border-slate-200">
                        <div>
                            <span class="text-slate-400 block uppercase">CPU Cores</span>
                            <span class="font-extrabold text-slate-700 text-xs" x-text="n.cpu_cores + ' cores'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block uppercase">CPU Load</span>
                            <span class="font-extrabold text-slate-700 text-xs" x-text="n.cpu_usage + '%'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block uppercase">Ping Latency</span>
                            <span class="font-extrabold text-emerald-600 text-xs" x-text="(n.network_latency_ms ? n.network_latency_ms + 'ms' : 'Local')"></span>
                        </div>
                    </div>

                    <!-- Runtimes -->
                    <div class="text-[10px] text-slate-500 pt-1">
                        <span class="font-bold">Runtimes:</span>
                        <span x-text="n.supported_runtimes.join(', ')"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Distributed Jobs Slide-Over Drawer -->
    <div x-show="showJobsDrawer"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-x-full"
         x-transition:enter-end="opacity-100 translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-x-0"
         x-transition:leave-end="opacity-0 translate-x-full"
         class="fixed inset-y-0 right-0 z-50 w-full sm:w-[500px] bg-white border-l border-slate-200 shadow-2xl p-5 overflow-y-auto"
         style="display: none;">

        <div class="flex items-center justify-between pb-4 border-b border-slate-200">
            <div>
                <h3 class="font-heading font-black text-slate-800 text-base">Distributed Jobs &amp; Tasks</h3>
                <p class="text-xs text-slate-500">Cluster workload execution history</p>
            </div>
            <button @click="showJobsDrawer = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="mt-4 space-y-3">
            <template x-for="j in distributedJobs" :key="j.id">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-800 text-xs truncate max-w-[240px]" x-text="j.name"></span>
                        <span :class="{
                            'bg-emerald-100 text-emerald-800': j.status === 'completed',
                            'bg-blue-100 text-blue-800': j.status === 'running',
                            'bg-rose-100 text-rose-800': j.status === 'failed',
                            'bg-amber-100 text-amber-800': j.status === 'queued'
                        }" class="text-[10px] font-bold px-2 py-0.5 rounded-full capitalize" x-text="j.status"></span>
                    </div>

                    <div class="text-[11px] text-slate-600 font-mono bg-white p-2 rounded border border-slate-200 truncate" x-text="j.raw_command"></div>

                    <div class="flex items-center justify-between text-[10px] text-slate-500">
                        <span x-text="'Tasks: ' + (j.completed_tasks || 0) + ' / ' + (j.total_tasks || 1)"></span>
                        <span x-text="'Strategy: ' + j.batch_strategy"></span>
                    </div>

                    <!-- Tasks List Breakdown -->
                    <template x-if="j.tasks && j.tasks.length > 0">
                        <div class="pt-2 border-t border-slate-200 space-y-1">
                            <template x-for="t in j.tasks" :key="t.id">
                                <div class="flex items-center justify-between text-[10px] font-mono p-1 rounded bg-slate-100">
                                    <span x-text="'Task #' + t.task_index + ' (' + (t.node ? t.node.name : 'any') + ')'"></span>
                                    <span :class="t.exit_code === 0 ? 'text-emerald-600' : 'text-rose-600'" x-text="t.status + ' (' + (t.execution_time_ms ? t.execution_time_ms + 'ms' : '') + ')'"></span>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <!-- Node File Transfer Modal -->
    <div x-show="showFilesModal"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="showFilesModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg p-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                <div class="flex items-center space-x-2">
                    <i data-lucide="folder" class="w-5 h-5 text-indigo-600"></i>
                    <h3 class="font-heading font-black text-slate-800 text-sm">Target Node File Transfer (<span x-text="activeNodeName"></span>)</h3>
                </div>
                <button @click="showFilesModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Upload Box -->
            <div class="mt-4">
                <label class="block text-xs font-bold text-slate-700 mb-1">Upload File to Node Workspace</label>
                <div class="flex items-center gap-2">
                    <input type="file" id="fileUploadInput" class="text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" />
                    <button type="button" @click="uploadFile()" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs rounded-xl shadow-xs transition">
                        Upload
                    </button>
                </div>
            </div>

            <!-- File List -->
            <div class="mt-4">
                <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-2">
                    <span>Remote Files</span>
                    <button @click="loadFiles()" class="text-indigo-600 hover:underline text-[11px]">Refresh</button>
                </div>
                <div class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-48 overflow-y-auto">
                    <template x-for="f in remoteFiles" :key="f.name">
                        <div class="p-2 flex items-center justify-between text-xs hover:bg-slate-50">
                            <span class="font-mono text-slate-800 truncate" x-text="f.name"></span>
                            <a :href="'/terminal/sessions/' + sessionId + '/files/download?path=' + encodeURIComponent(f.name)" class="text-indigo-600 hover:text-indigo-800 p-1" title="Download">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </template>
                    <div x-show="remoteFiles.length === 0" class="p-4 text-center text-xs text-slate-400">
                        No files in remote workspace directory.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Node Agent Setup & Upgrade Modal -->
    <div x-show="showAgentModal"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="showAgentModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl p-6 overflow-hidden">
            <div class="flex items-center justify-between pb-4 border-b border-slate-200">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-200 flex items-center justify-center text-indigo-600">
                        <i data-lucide="cpu" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="font-heading font-black text-slate-900 text-base">Node Agent Setup &amp; Upgrade</h3>
                        <p class="text-xs text-slate-500">Deploy or upgrade the EcoHost agent on any physical machine, VM, or Android device</p>
                    </div>
                </div>
                <button @click="showAgentModal = false" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Platform Tabs -->
            <div class="flex items-center space-x-2 mt-4 p-1 bg-slate-100 rounded-xl border border-slate-200">
                <button type="button"
                        @click="agentTab = 'linux'"
                        :class="agentTab === 'linux' ? 'bg-white text-slate-900 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="flex-1 py-1.5 text-xs rounded-lg transition-all text-center">
                    🐧 Linux / Cloud VMs / VyuhStack
                </button>
                <button type="button"
                        @click="agentTab = 'windows'"
                        :class="agentTab === 'windows' ? 'bg-white text-slate-900 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="flex-1 py-1.5 text-xs rounded-lg transition-all text-center">
                    🪟 Windows (PowerShell)
                </button>
                <button type="button"
                        @click="agentTab = 'termux'"
                        :class="agentTab === 'termux' ? 'bg-white text-slate-900 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="flex-1 py-1.5 text-xs rounded-lg transition-all text-center">
                    📱 Android (Termux)
                </button>
            </div>

            <!-- Copied Notice -->
            <div x-show="agentCopied" x-transition class="mt-3 p-2 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs font-bold flex items-center space-x-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                <span>Command copied to clipboard! Paste it into your node terminal.</span>
            </div>

            <!-- Tab 1: Linux / VyuhStack / Cloud VM -->
            <div x-show="agentTab === 'linux'" class="mt-4 space-y-4">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-slate-700">1-Step Cloud Node Setup &amp; Upgrade (VyuhStack / Ubuntu / Debian)</label>
                        <button type="button" @click="copyAgentCommand('curl -sSL https://raw.githubusercontent.com/abhisheksharma007-cpu/ECO-Host/master/cocalc/setup_vyuhstack_node.sh | bash')" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 flex items-center space-x-1">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span>Copy Command</span>
                        </button>
                    </div>
                    <div class="bg-slate-900 text-slate-100 p-3 rounded-xl font-mono text-xs overflow-x-auto border border-slate-800 select-all">
                        curl -sSL https://raw.githubusercontent.com/abhisheksharma007-cpu/ECO-Host/master/cocalc/setup_vyuhstack_node.sh | bash
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Installs Python 3, PHP-CLI, downloads Cloudflare tunnel, starts the Multi-Runtime &amp; Terminal Daemon on port 9000, and generates your public node URL.
                    </p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-slate-700">Standalone Lightweight Python Daemon (Port 9000)</label>
                        <button type="button" @click="copyAgentCommand('curl -sSL https://raw.githubusercontent.com/abhisheksharma007-cpu/ECO-Host/master/cocalc/deploy_receiver.py -o ~/deploy_receiver.py && nohup python3 -u ~/deploy_receiver.py --port 9000 --secret &quot;YOUR_CLUSTER_SECRET&quot; > ~/receiver.log 2>&1 &')" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 flex items-center space-x-1">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span>Copy Command</span>
                        </button>
                    </div>
                    <div class="bg-slate-900 text-slate-100 p-3 rounded-xl font-mono text-xs overflow-x-auto border border-slate-800 select-all">
                        curl -sSL https://raw.githubusercontent.com/abhisheksharma007-cpu/ECO-Host/master/cocalc/deploy_receiver.py -o ~/deploy_receiver.py &amp;&amp; nohup python3 -u ~/deploy_receiver.py --port 9000 --secret "YOUR_CLUSTER_SECRET" &gt; ~/receiver.log 2&gt;&amp;1 &amp;
                    </div>
                </div>
            </div>

            <!-- Tab 2: Windows -->
            <div x-show="agentTab === 'windows'" class="mt-4 space-y-4" style="display: none;">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-slate-700">PowerShell 7+ / Windows Terminal Command</label>
                        <button type="button" @click="copyAgentCommand('Invoke-WebRequest -Uri &quot;https://raw.githubusercontent.com/abhisheksharma007-cpu/ECO-Host/master/cocalc/deploy_receiver.py&quot; -OutFile &quot;deploy_receiver.py&quot;; python deploy_receiver.py --port 9000 --secret &quot;YOUR_CLUSTER_SECRET&quot;')" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 flex items-center space-x-1">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span>Copy Command</span>
                        </button>
                    </div>
                    <div class="bg-slate-900 text-slate-100 p-3 rounded-xl font-mono text-xs overflow-x-auto border border-slate-800 select-all">
                        Invoke-WebRequest -Uri "https://raw.githubusercontent.com/abhisheksharma007-cpu/ECO-Host/master/cocalc/deploy_receiver.py" -OutFile "deploy_receiver.py"; python deploy_receiver.py --port 9000 --secret "YOUR_CLUSTER_SECRET"
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Utilizes Windows <code class="font-mono text-indigo-600">GlobalMemoryStatusEx</code> ctypes API for authentic physical memory metrics.
                    </p>
                </div>
                <div>
                    <label class="text-xs font-bold text-slate-700 mb-1.5 block">Expose via Cloudflare Tunnel (Windows)</label>
                    <div class="bg-slate-900 text-slate-100 p-3 rounded-xl font-mono text-xs overflow-x-auto border border-slate-800 select-all">
                        .\cloudflared.exe tunnel --url http://localhost:9000
                    </div>
                </div>
            </div>

            <!-- Tab 3: Android Termux -->
            <div x-show="agentTab === 'termux'" class="mt-4 space-y-4" style="display: none;">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-slate-700">Android Termux 1-Line Setup</label>
                        <button type="button" @click="copyAgentCommand('pkg update &amp;&amp; pkg install -y python git curl &amp;&amp; curl -sSL https://raw.githubusercontent.com/abhisheksharma007-cpu/ECO-Host/master/cocalc/deploy_receiver.py -o ~/deploy_receiver.py &amp;&amp; python ~/deploy_receiver.py --port 9000 --secret &quot;YOUR_CLUSTER_SECRET&quot;')" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 flex items-center space-x-1">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span>Copy Command</span>
                        </button>
                    </div>
                    <div class="bg-slate-900 text-slate-100 p-3 rounded-xl font-mono text-xs overflow-x-auto border border-slate-800 select-all">
                        pkg update &amp;&amp; pkg install -y python git curl &amp;&amp; curl -sSL https://raw.githubusercontent.com/abhisheksharma007-cpu/ECO-Host/master/cocalc/deploy_receiver.py -o ~/deploy_receiver.py &amp;&amp; python ~/deploy_receiver.py --port 9000 --secret "YOUR_CLUSTER_SECRET"
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Runs natively on Android via Termux, providing ARM64 compute, /proc/meminfo telemetry, and isolated command execution.
                    </p>
                </div>
            </div>

            <div class="mt-5 pt-4 border-t border-slate-200 flex justify-end">
                <button type="button" @click="showAgentModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Quick Switcher Command Palette Modal (Ctrl+K / Cmd+K) -->
    <div x-show="showNodePalette"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @keydown.escape.window="closeNodePalette()"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-start justify-center pt-16 sm:pt-24 px-4"
         style="display: none;">
        <div @click.away="closeNodePalette()"
             class="w-full max-w-xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform">
            <!-- Search bar -->
            <div class="p-3.5 border-b border-slate-200 flex items-center space-x-2.5 bg-slate-50/50">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 shrink-0"></i>
                <input type="text"
                       x-ref="nodeSearchInput"
                       x-model="nodeSearchQuery"
                       @keydown.arrow-down.prevent="paletteNext()"
                       @keydown.arrow-up.prevent="palettePrev()"
                       @keydown.enter.prevent="paletteSelectCurrent()"
                       placeholder="Switch node or cluster target... (Type to filter, Esc to close)"
                       class="w-full bg-transparent text-sm text-slate-900 placeholder-slate-400 font-medium focus:outline-none" />
                <kbd class="hidden sm:inline-block px-1.5 py-0.5 text-[10px] font-mono text-slate-400 bg-slate-200 rounded font-semibold">ESC</kbd>
            </div>

            <!-- Node Results List -->
            <div class="max-h-80 overflow-y-auto p-2 divide-y divide-slate-100">
                <template x-for="(item, idx) in filteredPaletteNodes" :key="item.id">
                    <div @click="selectPaletteItem(item)"
                         @mouseenter="paletteSelectedIndex = idx"
                         :class="paletteSelectedIndex === idx ? 'bg-indigo-50/80 border-indigo-200 text-indigo-950 font-semibold' : 'text-slate-700 hover:bg-slate-50'"
                         class="p-2.5 rounded-xl transition cursor-pointer flex items-center justify-between border border-transparent">
                        <div class="flex items-center space-x-3">
                            <span :class="item.id === 'cluster' ? 'bg-indigo-600 text-white' : (item.is_usable ? 'bg-emerald-500 text-white' : 'bg-slate-400 text-white')"
                                  class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold shrink-0">
                                <span x-text="item.id === 'cluster' ? '🌐' : (idx > 0 && idx <= 9 ? idx : '#')"></span>
                            </span>
                            <div>
                                <div class="flex items-center space-x-2">
                                    <span class="text-sm font-bold" x-text="item.name"></span>
                                    <span x-show="item.id === selectedNodeId || (item.id === 'cluster' && selectedNodeId === 'cluster')" class="px-1.5 py-0.2 text-[10px] rounded bg-indigo-100 text-indigo-700 font-bold uppercase">Active</span>
                                </div>
                                <div class="text-[11px] text-slate-500 font-mono" x-text="item.subtext"></div>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="text-xs text-slate-400 font-mono font-semibold" x-show="item.hotkey" x-text="'Alt+' + item.hotkey"></span>
                            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300"></i>
                        </div>
                    </div>
                </template>
                <div x-show="filteredPaletteNodes.length === 0" class="p-6 text-center text-xs text-slate-400">
                    No matching nodes found for "<span x-text="nodeSearchQuery"></span>"
                </div>
            </div>

            <!-- Palette Footer -->
            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-500 font-medium">
                <div class="flex items-center space-x-3">
                    <span><kbd class="px-1 bg-white border border-slate-200 rounded font-mono">↑↓</kbd> Navigate</span>
                    <span><kbd class="px-1 bg-white border border-slate-200 rounded font-mono">Enter</kbd> Select</span>
                    <span><kbd class="px-1 bg-white border border-slate-200 rounded font-mono">Alt+1..9</kbd> Jump</span>
                </div>
                <span class="text-indigo-600 font-bold">EcoHost Fast Switch</span>
            </div>
        </div>
    </div>

    <!-- Keyboard Shortcuts Cheatsheet Modal (Alt+?) -->
    <div x-show="showShortcutsModal"
         x-transition
         @keydown.escape.window="showShortcutsModal = false"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         style="display: none;">
        <div @click.away="showShortcutsModal = false"
             class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div class="flex items-center space-x-2">
                    <i data-lucide="keyboard" class="w-5 h-5 text-indigo-600"></i>
                    <h3 class="font-heading font-black text-slate-800 text-sm">Terminal Hotkeys &amp; Layout Controls</h3>
                </div>
                <button type="button" @click="showShortcutsModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-4 space-y-3 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <span class="text-slate-700 font-medium">Node Quick Switcher</span>
                        <kbd class="px-2 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-indigo-700 font-bold shadow-2xs">Ctrl + K</kbd>
                    </div>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <span class="text-slate-700 font-medium">Jump Node 1..9</span>
                        <kbd class="px-2 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-indigo-700 font-bold shadow-2xs">Alt + 1..9</kbd>
                    </div>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <span class="text-slate-700 font-medium">Cluster Fabric Target</span>
                        <kbd class="px-2 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-indigo-700 font-bold shadow-2xs">Alt + 0</kbd>
                    </div>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <span class="text-slate-700 font-medium">Toggle Split Layout</span>
                        <kbd class="px-2 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-indigo-700 font-bold shadow-2xs">Alt + L</kbd>
                    </div>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <span class="text-slate-700 font-medium">Hardware Telemetry</span>
                        <kbd class="px-2 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-indigo-700 font-bold shadow-2xs">Alt + M</kbd>
                    </div>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <span class="text-slate-700 font-medium">Distributed Jobs</span>
                        <kbd class="px-2 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-indigo-700 font-bold shadow-2xs">Alt + J</kbd>
                    </div>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <span class="text-slate-700 font-medium">Clear Screen</span>
                        <kbd class="px-2 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-slate-700 font-bold shadow-2xs">Ctrl + L</kbd>
                    </div>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <span class="text-slate-700 font-medium">Abort Command Input</span>
                        <kbd class="px-2 py-0.5 font-mono text-[11px] bg-white border border-slate-300 rounded text-slate-700 font-bold shadow-2xs">Ctrl + C</kbd>
                    </div>
                </div>

                <div class="mt-3 p-3 bg-indigo-50 border border-indigo-100 rounded-xl text-indigo-900 text-[11px] flex items-start space-x-2">
                    <i data-lucide="info" class="w-4 h-4 text-indigo-600 shrink-0 mt-0.5"></i>
                    <div>
                        <span class="font-bold">Termius &amp; Dokku Style Productivity:</span>
                        <span>Use <code class="font-mono bg-white px-1 py-0.5 rounded text-indigo-700">Alt+1..9</code> to switch servers instantly without touching your mouse, or <code class="font-mono bg-white px-1 py-0.5 rounded text-indigo-700">Alt+L</code> to toggle the side-by-side split layout monitor.</span>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-slate-50 border-t border-slate-200 flex justify-end">
                <button type="button" @click="showShortcutsModal = false" class="px-3 py-1.5 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800 transition">
                    Got it
                </button>
            </div>
        </div>
    </div>

</div>
        @else
            {{-- Terminal locked: no active plan. The terminal itself stays
                 blocked (gating intact) -- this panel is the upgrade path. --}}
            @include('terminal.partials.locked-panel')
        @endif
    </div>

    {{-- Plans & options rail (always visible on this page). --}}
    @include('terminal.partials.plans-panel')
</div>

@if($hasTerminalAccess ?? false)
@php
    $formattedNodesList = $nodesList ?? (isset($nodes) && $nodes instanceof \Illuminate\Support\Collection ? $nodes->map(function($n) {
        return [
            'id' => (string) $n->id,
            'name' => $n->name,
            'os_type' => $n->os_type ?? 'linux',
            'status' => $n->status,
            'free_ram_mb' => round($n->getEstimatedFreeRamMb()),
            'cpu_cores' => $n->cpu_cores ?? 2,
            'is_usable' => $n->isUsableForJobs(),
        ];
    })->values()->all() : []);
@endphp

<script>
function clusterTerminal() {
    return {
        sessionId: {{ $session->id }},
        sessionName: '{{ $session->name }}',
        isEditingName: false,
        editSessionNameInput: '',
        isRenamingSession: false,
        currentMode: '{{ $session->execution_mode ?: "normal" }}',
        selectedNodeId: '{{ $session->active_node_id }}',
        activeNodeName: '{{ $session->node ? $session->node->name : "Cluster" }}',
        workingDir: '{{ $session->working_directory ?: "~" }}',
        clusterMetrics: @json($clusterMetrics),
        distributedJobs: @json($recentJobs),
        activeJobsCount: {{ $clusterMetrics['active_jobs_count'] ?? 0 }},
        nodesList: @json($formattedNodesList),
        terminalLayout: 'single',
        showNodePalette: false,
        nodeSearchQuery: '',
        paletteSelectedIndex: 0,
        showShortcutsModal: false,

        commandInput: '',
        currentLine: '',
        commandHistory: [],
        historyIndex: -1,
        isExecuting: false,

        showMetricsDrawer: false,
        showJobsDrawer: false,
        showFilesModal: false,
        showAgentModal: false,
        agentTab: 'linux',
        agentCopied: false,
        remoteFiles: [],

        term: null,
        fitAddon: null,

        get promptLabel() {
            if (this.currentMode === 'distributed') {
                return '[distributed@cluster:~]$';
            } else if (this.currentMode === 'hybrid') {
                return '[hybrid@scheduler:~]$';
            }
            return '[' + this.activeNodeName.toLowerCase().replace(/[^a-z0-9]/g, '-') + ':' + this.workingDir + ']$';
        },

        initTerminal() {
            const container = document.getElementById('terminal-container');
            if (!container) return;

            // Initialize xterm.js instance with interactive keyboard and high-performance renderer
            this.term = new Terminal({
                theme: {
                    background: '#0f141c',
                    foreground: '#e2e8f0',
                    cursor: '#38bdf8',
                    cursorAccent: '#0f141c',
                    selectionBackground: 'rgba(56, 189, 248, 0.3)',
                    black: '#1e293b',
                    red: '#f43f5e',
                    green: '#10b981',
                    yellow: '#f59e0b',
                    blue: '#3b82f6',
                    magenta: '#a855f7',
                    cyan: '#06b6d4',
                    white: '#f8fafc',
                    brightGreen: '#34d399',
                    brightBlue: '#60a5fa',
                },
                fontFamily: '"JetBrains Mono", Menlo, Consolas, monospace',
                fontSize: 13,
                lineHeight: 1.25,
                cursorBlink: true,
                cursorStyle: 'block',
                cursorWidth: 2,
                convertEol: true
            });

            this.fitAddon = new FitAddon.FitAddon();
            this.term.loadAddon(this.fitAddon);
            if (typeof WebLinksAddon !== 'undefined' && WebLinksAddon.WebLinksAddon) {
                this.term.loadAddon(new WebLinksAddon.WebLinksAddon());
            }

            this.term.open(container);
            this.fitTerminal();

            // Intercept custom hotkeys inside xterm.js so they propagate to the app
            this.term.attachCustomKeyEventHandler((e) => {
                if (e.type === 'keydown') {
                    // Ctrl+K or Cmd+K
                    if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
                        this.openNodePalette();
                        return false;
                    }
                    // Alt+L (Layout toggle)
                    if (e.altKey && (e.key === 'l' || e.key === 'L')) {
                        this.toggleLayout();
                        return false;
                    }
                    // Alt+? or Alt+/ (Cheatsheet)
                    if (e.altKey && (e.key === '?' || e.key === '/')) {
                        this.showShortcutsModal = !this.showShortcutsModal;
                        return false;
                    }
                    // Alt+M (Telemetry)
                    if (e.altKey && (e.key === 'm' || e.key === 'M')) {
                        this.showMetricsDrawer = !this.showMetricsDrawer;
                        return false;
                    }
                    // Alt+J (Jobs)
                    if (e.altKey && (e.key === 'j' || e.key === 'J')) {
                        this.showJobsDrawer = !this.showJobsDrawer;
                        return false;
                    }
                    // Alt+0..9 (Quick node jump)
                    if (e.altKey && e.key >= '0' && e.key <= '9') {
                        this.switchByIndex(parseInt(e.key, 10));
                        return false;
                    }
                }
                return true;
            });

            // Global window keybindings listener
            window.addEventListener('keydown', (e) => this.handleGlobalKeyDown(e));

            // Wire interactive keyboard data listener for direct typing inside terminal
            this.term.onData(data => this.handleTermData(data));

            // Focus terminal on click or initialization
            container.addEventListener('click', () => this.focusTerminal());
            setTimeout(() => this.focusTerminal(), 100);

            window.addEventListener('resize', () => this.fitTerminal());

            // Initial Welcome Banner
            this.term.writeln('\x1b[1;36m=========================================================================\x1b[0m');
            this.term.writeln('\x1b[1;32m      EcoHost Hybrid Distributed Computing & Cluster Web Terminal      \x1b[0m');
            this.term.writeln('\x1b[1;36m=========================================================================\x1b[0m');
            this.term.writeln('\x1b[90mConnected target:\x1b[0m \x1b[1;33m' + this.activeNodeName + '\x1b[0m  \x1b[90mMode:\x1b[0m \x1b[1;35m[' + this.currentMode.toUpperCase() + ']\x1b[0m');
            const totalRamDisplay = this.clusterMetrics.cluster_ram.total_physical_formatted || (this.clusterMetrics.cluster_ram.total_physical_mb + ' MB');
            this.term.writeln('\x1b[90mCluster:\x1b[0m \x1b[1;32m' + this.clusterMetrics.active_nodes + ' Nodes Active\x1b[0m | \x1b[1;34m' + this.clusterMetrics.total_cpu_cores + ' Cores\x1b[0m | \x1b[1;35m' + totalRamDisplay + ' Physical RAM (Partitioned)\x1b[0m');
            this.term.writeln('\x1b[90mSingle System Image:\x1b[0m Type \x1b[1;37mfree -h\x1b[0m\x1b[90m, \x1b[1;37mdf -h\x1b[0m\x1b[90m, \x1b[1;37mlscpu\x1b[0m\x1b[90m, or prefix heavy tasks with \x1b[1;33msharded:\x1b[0m\x1b[90m to split big jobs across nodes.\x1b[0m');
            this.term.writeln('\x1b[90mType \x1b[1;37mcluster info\x1b[0m\x1b[90m, \x1b[1;37mcluster nodes\x1b[0m\x1b[90m, or \x1b[1;37mhelp\x1b[0m\x1b[90m to view cluster commands.\x1b[0m');
            this.term.writeln('');
            this.printPrompt();
        },

        focusTerminal() {
            if (this.term) {
                this.term.focus();
            }
        },

        fitTerminal() {
            if (this.fitAddon) {
                setTimeout(() => {
                    try { this.fitAddon.fit(); } catch(e){}
                }, 50);
            }
        },

        printPrompt() {
            let promptColor = '\x1b[1;32m';
            if (this.currentMode === 'distributed') promptColor = '\x1b[1;35m';
            if (this.currentMode === 'hybrid') promptColor = '\x1b[1;36m';
            this.term.write(promptColor + this.promptLabel + '\x1b[0m ');
        },

        handleTermData(data) {
            if (this.isExecuting) return;

            // Enter key (\r or \n)
            if (data === '\r' || data === '\n') {
                this.term.writeln('');
                const cmd = this.currentLine.trim();
                this.currentLine = '';
                this.commandInput = '';
                if (cmd) {
                    this.executeCommand(cmd);
                } else {
                    this.printPrompt();
                }
                return;
            }

            // Backspace (\x7f or \b or \x08)
            if (data === '\x7f' || data === '\b' || data === '\x08') {
                if (this.currentLine.length > 0) {
                    this.currentLine = this.currentLine.slice(0, -1);
                    this.commandInput = this.currentLine;
                    this.term.write('\b \b');
                }
                return;
            }

            // Ctrl+C (\x03)
            if (data === '\x03') {
                this.term.writeln('^C');
                this.currentLine = '';
                this.commandInput = '';
                this.historyIndex = this.commandHistory.length;
                this.printPrompt();
                return;
            }

            // Ctrl+L (\x0c)
            if (data === '\x0c') {
                this.term.clear();
                this.printPrompt();
                this.term.write(this.currentLine);
                return;
            }

            // Up Arrow (\x1b[A)
            if (data === '\x1b[A') {
                this.historyPrev();
                return;
            }

            // Down Arrow (\x1b[B)
            if (data === '\x1b[B') {
                this.historyNext();
                return;
            }

            // Tab key (\t)
            if (data === '\t') {
                return;
            }

            // Ignore other unhandled escape sequences
            if (data.startsWith('\x1b')) {
                return;
            }

            // Printable characters and pasted strings
            for (let i = 0; i < data.length; i++) {
                const char = data[i];
                const code = char.charCodeAt(0);
                if (code >= 32 && code !== 127) {
                    this.currentLine += char;
                    this.term.write(char);
                }
            }
            this.commandInput = this.currentLine;
        },

        syncFromBottomInput(val) {
            if (this.isExecuting) return;
            while (this.currentLine.length > 0) {
                this.term.write('\b \b');
                this.currentLine = this.currentLine.slice(0, -1);
            }
            this.currentLine = val;
            this.term.write(val);
        },

        setMode(mode) {
            this.currentMode = mode;
            while (this.currentLine.length > 0) {
                this.term.write('\b \b');
                this.currentLine = this.currentLine.slice(0, -1);
            }
            this.commandInput = '';

            fetch('/terminal/sessions/' + this.sessionId + '/mode', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ execution_mode: mode })
            }).then(() => {
                this.term.writeln('\r\n\x1b[1;33m[Mode Switched]\x1b[0m Execution mode set to: \x1b[1m' + mode.toUpperCase() + '\x1b[0m');
                this.printPrompt();
                this.focusTerminal();
            });
        },

        switchNode() {
            while (this.currentLine.length > 0) {
                this.term.write('\b \b');
                this.currentLine = this.currentLine.slice(0, -1);
            }
            this.commandInput = '';

            fetch('/terminal/sessions/' + this.sessionId + '/switch-node', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ node_id: this.selectedNodeId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    this.activeNodeName = data.node.name;
                    this.term.writeln('\r\n\x1b[1;32m[Node Target Switched]\x1b[0m Now targeting: \x1b[1m' + data.node.name + '\x1b[0m (' + data.node.os_type + ', ' + data.node.free_ram_mb + 'MB Free)');
                    this.printPrompt();
                    this.focusTerminal();
                }
            });
        },

        startEditingName() {
            this.editSessionNameInput = this.sessionName;
            this.isEditingName = true;
            this.$nextTick(() => {
                if (this.$refs.nameInput) {
                    this.$refs.nameInput.focus();
                    this.$refs.nameInput.select();
                }
            });
        },

        cancelEditingName() {
            this.isEditingName = false;
            this.editSessionNameInput = '';
            this.focusTerminal();
        },

        saveSessionName() {
            const trimmed = (this.editSessionNameInput || '').trim();
            if (!trimmed) {
                return;
            }
            if (trimmed === this.sessionName) {
                this.isEditingName = false;
                this.focusTerminal();
                return;
            }

            this.isRenamingSession = true;

            fetch('/terminal/sessions/' + this.sessionId + '/rename', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ name: trimmed })
            })
            .then(res => res.json())
            .then(data => {
                this.isRenamingSession = false;
                if (data.status === 'success') {
                    this.sessionName = data.name || trimmed;
                    this.isEditingName = false;
                    if (this.term) {
                        this.term.writeln('\r\n\x1b[1;32m[Session Renamed]\x1b[0m Terminal session is now: \x1b[1;33m' + this.sessionName + '\x1b[0m');
                        this.printPrompt();
                    }
                } else {
                    alert(data.message || 'Failed to rename session.');
                }
                this.focusTerminal();
            })
            .catch(err => {
                this.isRenamingSession = false;
                console.error('Rename error:', err);
                alert('An error occurred while renaming the session.');
                this.focusTerminal();
            });
        },

        submitCommand() {
            if (this.isExecuting) return;
            const cmd = (this.commandInput || this.currentLine).trim();
            if (!cmd) return;

            while (this.currentLine.length > 0) {
                this.term.write('\b \b');
                this.currentLine = this.currentLine.slice(0, -1);
            }
            this.term.writeln(cmd);
            this.commandInput = '';
            this.currentLine = '';
            this.executeCommand(cmd);
        },

        runQuickCommand(cmd) {
            if (this.isExecuting) return;
            while (this.currentLine.length > 0) {
                this.term.write('\b \b');
                this.currentLine = this.currentLine.slice(0, -1);
            }
            this.term.writeln(cmd);
            this.commandInput = '';
            this.currentLine = '';
            this.executeCommand(cmd);
        },

        executeCommand(cmd) {
            if (!cmd || this.isExecuting) return;

            // Direct client shortcut for clear
            if (cmd.toLowerCase() === 'clear') {
                this.term.clear();
                this.printPrompt();
                this.focusTerminal();
                return;
            }

            this.commandHistory.push(cmd);
            this.historyIndex = this.commandHistory.length;
            this.isExecuting = true;

            const payload = {
                command: cmd,
                working_dir: this.workingDir,
                mode_override: this.currentMode
            };

            fetch('/terminal/sessions/' + this.sessionId + '/execute', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                this.isExecuting = false;

                if (data.cwd) {
                    this.workingDir = data.cwd;
                }

                if (data.stdout) {
                    this.term.write(data.stdout.replace(/\n/g, '\r\n'));
                    if (!data.stdout.endsWith('\n')) {
                        this.term.writeln('');
                    }
                }

                if (data.needs_agent_upgrade) {
                    this.showAgentModal = true;
                }

                if (data.stderr) {
                    let cleanStderr = data.stderr;
                    // Strip synthetic exception wrapper prefixes if present so output reflects pure authentic shell stderr
                    cleanStderr = cleanStderr.replace(/^Command execution failed:\s*Command\s+'[^']*'\s+failed with exit code\s+\d+\r?\n(?:Error output:\r?\n)?/i, '');
                    cleanStderr = cleanStderr.replace(/^Execution failed:\s*Command\s+'[^']*'\s+failed with exit code\s+\d+\r?\n(?:Error output:\r?\n)?/i, '');
                    const formattedStderr = cleanStderr.replace(/\r?\n/g, '\r\n');
                    this.term.write(formattedStderr);
                    if (!cleanStderr.endsWith('\n') && !cleanStderr.endsWith('\r\n')) {
                        this.term.writeln('');
                    }
                }

                this.printPrompt();
                this.refreshMetrics();
                this.focusTerminal();
            })
            .catch(err => {
                this.isExecuting = false;
                this.term.writeln('\x1b[1;31mError communicating with backend: ' + err.message + '\x1b[0m');
                this.printPrompt();
                this.focusTerminal();
            });
        },

        clearTerminal() {
            if (this.term) {
                this.currentLine = '';
                this.commandInput = '';
                this.term.clear();
                this.printPrompt();
                this.focusTerminal();
            }
        },

        historyPrev() {
            if (this.isExecuting || this.commandHistory.length === 0) return;
            if (this.historyIndex > 0) {
                this.historyIndex--;
            } else if (this.historyIndex === -1 || this.historyIndex >= this.commandHistory.length) {
                this.historyIndex = this.commandHistory.length - 1;
            }
            while (this.currentLine.length > 0) {
                this.term.write('\b \b');
                this.currentLine = this.currentLine.slice(0, -1);
            }
            const prevCmd = this.commandHistory[this.historyIndex] || '';
            this.currentLine = prevCmd;
            this.commandInput = prevCmd;
            this.term.write(prevCmd);
        },

        historyNext() {
            if (this.isExecuting) return;
            while (this.currentLine.length > 0) {
                this.term.write('\b \b');
                this.currentLine = this.currentLine.slice(0, -1);
            }
            if (this.historyIndex < this.commandHistory.length - 1) {
                this.historyIndex++;
                const nextCmd = this.commandHistory[this.historyIndex] || '';
                this.currentLine = nextCmd;
                this.commandInput = nextCmd;
                this.term.write(nextCmd);
            } else {
                this.historyIndex = this.commandHistory.length;
                this.currentLine = '';
                this.commandInput = '';
            }
        },

        refreshMetrics() {
            fetch('/cluster/status')
                .then(res => res.json())
                .then(data => {
                    this.clusterMetrics = data;
                    this.activeJobsCount = data.active_jobs_count || 0;
                })
                .catch(() => {});
        },

        loadJobs() {
            fetch('/cluster/jobs')
                .then(res => res.json())
                .then(data => {
                    if (data.jobs) {
                        this.distributedJobs = data.jobs;
                    }
                });
        },

        loadFiles() {
            fetch('/terminal/sessions/' + this.sessionId + '/files')
                .then(res => res.json())
                .then(data => {
                    if (data.files) {
                        this.remoteFiles = data.files;
                    }
                })
                .catch(() => {
                    this.remoteFiles = [];
                });
        },

        uploadFile() {
            const fileInput = document.getElementById('fileUploadInput');
            if (!fileInput || !fileInput.files[0]) {
                alert('Please select a file to upload');
                return;
            }

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);

            fetch('/terminal/sessions/' + this.sessionId + '/files/upload', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    alert('File uploaded successfully!');
                    this.loadFiles();
                    fileInput.value = '';
                } else {
                    alert('Upload failed: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => alert('Upload error: ' + err.message));
        },

        copyAgentCommand(text) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text);
            } else {
                const el = document.createElement('textarea');
                el.value = text;
                document.body.appendChild(el);
                el.select();
                document.execCommand('copy');
                document.body.removeChild(el);
            }
            this.agentCopied = true;
            setTimeout(() => { this.agentCopied = false; }, 3000);
        },

        get filteredPaletteNodes() {
            const list = [
                {
                    id: 'cluster',
                    name: 'Cluster Fabric (Multi-Node)',
                    subtext: 'Intelligent multi-node distributed scheduler',
                    hotkey: '0',
                    is_usable: true
                }
            ];

            (this.nodesList || []).forEach((n, idx) => {
                list.push({
                    id: n.id,
                    name: n.name,
                    subtext: n.os_type + ' • ' + n.free_ram_mb + 'MB Free • ' + (n.status || 'active'),
                    hotkey: (idx + 1) <= 9 ? String(idx + 1) : null,
                    is_usable: n.is_usable
                });
            });

            const q = (this.nodeSearchQuery || '').trim().toLowerCase();
            if (!q) return list;
            return list.filter(item =>
                item.name.toLowerCase().includes(q) ||
                item.subtext.toLowerCase().includes(q) ||
                (item.hotkey && ('alt+' + item.hotkey).includes(q))
            );
        },

        toggleLayout() {
            this.terminalLayout = this.terminalLayout === 'single' ? 'split' : 'single';
            this.fitTerminal();
            setTimeout(() => {
                this.fitTerminal();
                this.focusTerminal();
            }, 120);
        },

        openNodePalette() {
            this.showNodePalette = true;
            this.nodeSearchQuery = '';
            this.paletteSelectedIndex = 0;
            setTimeout(() => {
                if (this.$refs.nodeSearchInput) {
                    this.$refs.nodeSearchInput.focus();
                }
            }, 50);
        },

        closeNodePalette() {
            this.showNodePalette = false;
            this.focusTerminal();
        },

        paletteNext() {
            if (this.paletteSelectedIndex < this.filteredPaletteNodes.length - 1) {
                this.paletteSelectedIndex++;
            }
        },

        palettePrev() {
            if (this.paletteSelectedIndex > 0) {
                this.paletteSelectedIndex--;
            }
        },

        paletteSelectCurrent() {
            const item = this.filteredPaletteNodes[this.paletteSelectedIndex];
            if (item) {
                this.selectPaletteItem(item);
            }
        },

        selectPaletteItem(item) {
            if (!item) return;
            const targetId = item.id === 'cluster' ? '' : item.id;
            this.selectedNodeId = targetId;
            this.switchNodeToId(targetId);
            this.closeNodePalette();
        },

        switchByIndex(idx) {
            if (idx === 0) {
                this.selectedNodeId = '';
                this.switchNodeToId('');
                return;
            }
            if (this.nodesList && this.nodesList[idx - 1]) {
                const target = this.nodesList[idx - 1];
                this.selectedNodeId = target.id;
                this.switchNodeToId(target.id);
            }
        },

        switchNodeToId(nodeId) {
            while (this.currentLine.length > 0) {
                this.term.write('\b \b');
                this.currentLine = this.currentLine.slice(0, -1);
            }
            this.commandInput = '';

            fetch('/terminal/sessions/' + this.sessionId + '/switch-node', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ node_id: nodeId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    this.activeNodeName = data.node.name;
                    this.term.writeln('\r\n\x1b[1;32m[Node Target Switched]\x1b[0m Now targeting: \x1b[1m' + data.node.name + '\x1b[0m (' + data.node.os_type + ', ' + data.node.free_ram_mb + 'MB Free)');
                    this.printPrompt();
                    this.focusTerminal();
                }
            })
            .catch(() => {});
        },

        handleGlobalKeyDown(e) {
            if (this.isEditingName) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    this.cancelEditingName();
                    return;
                }
            }

            // Do not trigger hotkeys if user is typing in standard inputs, unless it's Ctrl+K / Escape / Alt hotkeys
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            const isInput = tag === 'input' || tag === 'textarea';

            if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
                e.preventDefault();
                e.stopPropagation();
                if (this.showNodePalette) {
                    this.closeNodePalette();
                } else {
                    this.openNodePalette();
                }
                return;
            }

            if (this.showNodePalette) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    this.closeNodePalette();
                }
                return;
            }

            if (e.altKey && (e.key === 'l' || e.key === 'L')) {
                e.preventDefault();
                e.stopPropagation();
                this.toggleLayout();
                return;
            }

            if (e.altKey && (e.key === '?' || e.key === '/')) {
                e.preventDefault();
                e.stopPropagation();
                this.showShortcutsModal = !this.showShortcutsModal;
                return;
            }

            if (e.altKey && (e.key === 'm' || e.key === 'M')) {
                e.preventDefault();
                e.stopPropagation();
                this.showMetricsDrawer = !this.showMetricsDrawer;
                return;
            }

            if (e.altKey && (e.key === 'j' || e.key === 'J')) {
                e.preventDefault();
                e.stopPropagation();
                this.showJobsDrawer = !this.showJobsDrawer;
                return;
            }

            if (e.altKey && e.key >= '0' && e.key <= '9') {
                e.preventDefault();
                e.stopPropagation();
                this.switchByIndex(parseInt(e.key, 10));
                return;
            }
        }
    };
}
</script>
@endif
@endsection
