@extends('layouts.app')

@section('title', 'Admin - High-Availability Node Cluster & Failover')

@section('content')
<div x-data="{
    addModalOpen: false,
    deleteModalOpen: false,
    deleteNodeName: '',
    deleteActionUrl: '',
    actionConfirmOpen: false,
    actionConfirmTitle: '',
    actionConfirmMessage: '',
    actionConfirmUrl: '',
    actionConfirmBtnText: 'Confirm',
    actionConfirmType: 'emerald',
    terminalViewerOpen: false,
    currentTerminalUrl: '',
    currentTerminalName: '',
    promptAction(title, message, url, btnText, type = 'emerald') {
        this.actionConfirmTitle = title;
        this.actionConfirmMessage = message;
        this.actionConfirmUrl = url;
        this.actionConfirmBtnText = btnText;
        this.actionConfirmType = type;
        this.actionConfirmOpen = true;
    }
}"
@open-action-confirm.window="
    actionConfirmTitle = $event.detail.title;
    actionConfirmMessage = $event.detail.message;
    actionConfirmUrl = $event.detail.url;
    actionConfirmBtnText = $event.detail.btnText;
    actionConfirmType = $event.detail.type || 'emerald';
    actionConfirmOpen = true;
"
class="space-y-5 sm:space-y-6">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-100 text-[var(--eh-primary)] font-extrabold text-[10px] uppercase tracking-wider mb-1.5">
                <i data-lucide="shield" class="w-3 h-3"></i>
                <span>High-Availability Edge Mesh</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight">Cluster Nodes &amp; Failover</h1>
            <p class="text-xs font-medium text-[var(--eh-text-muted)] mt-0.5">Monitor edge worker nodes, manage high-availability clustering, and manually trigger zero-downtime failovers.</p>
        </div>
        <button @click="addModalOpen = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white text-xs sm:text-sm font-bold rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition-all shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            Connect New Node
        </button>
    </div>

    <!-- Cluster Lifecycle Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-3.5">
        <!-- Total Nodes -->
        <div class="bg-white rounded-xl p-3.5 sm:p-4 border border-[var(--eh-card-border)] shadow-sm hover:border-[var(--eh-primary-3)] hover:shadow-md transition-all duration-300 flex items-center justify-between">
            <div>
                <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-[var(--eh-text-subtle)]">Total Nodes</p>
                <p class="text-xl sm:text-2xl font-heading font-black text-[var(--eh-ink)] mt-0.5 tracking-tight" id="count-total-nodes">{{ $nodes->count() }}</p>
                <p class="text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Registered devices</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-[var(--eh-primary)] shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
            </div>
        </div>

        <!-- Active Node -->
        <div class="bg-white rounded-xl p-3.5 sm:p-4 border border-[var(--eh-card-border)] shadow-sm hover:border-emerald-300 hover:shadow-md transition-all duration-300 flex items-center justify-between">
            <div>
                <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-emerald-600 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Active Node
                </p>
                <p class="text-xl sm:text-2xl font-heading font-black text-emerald-600 mt-0.5 tracking-tight" id="count-active-nodes">{{ $nodes->where('status', 'active')->count() }}</p>
                <p class="text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Serving live traffic</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
            </div>
        </div>

        <!-- Standby Node -->
        <div class="bg-white rounded-xl p-3.5 sm:p-4 border border-[var(--eh-card-border)] shadow-sm hover:border-blue-300 hover:shadow-md transition-all duration-300 flex items-center justify-between">
            <div>
                <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-blue-600 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Standby Node
                </p>
                <p class="text-xl sm:text-2xl font-heading font-black text-blue-600 mt-0.5 tracking-tight" id="count-standby-nodes">{{ $nodes->where('status', 'available')->count() }}</p>
                <p class="text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Instant failover ready</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
            </div>
        </div>

        <!-- Joining Node -->
        <div class="bg-white rounded-xl p-3.5 sm:p-4 border border-[var(--eh-card-border)] shadow-sm hover:border-amber-300 hover:shadow-md transition-all duration-300 flex items-center justify-between">
            <div>
                <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-amber-600 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Joining / Sync
                </p>
                <p class="text-xl sm:text-2xl font-heading font-black text-amber-600 mt-0.5 tracking-tight" id="count-joining-nodes">{{ $nodes->where('status', 'joining')->count() }}</p>
                <p class="text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Synchronizing sites</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
            </div>
        </div>

        <!-- Offline Node -->
        <div class="bg-white rounded-xl p-3.5 sm:p-4 border border-[var(--eh-card-border)] shadow-sm hover:border-rose-300 hover:shadow-md transition-all duration-300 flex items-center justify-between col-span-2 sm:col-span-1">
            <div>
                <p class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-rose-600 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Offline / Down
                </p>
                <p class="text-xl sm:text-2xl font-heading font-black text-rose-600 mt-0.5 tracking-tight" id="count-offline-nodes">{{ $nodes->whereIn('status', ['offline', 'drained', 'paused'])->count() }}</p>
                <p class="text-[10px] text-[var(--eh-text-muted)] font-medium mt-0.5">Unreachable / Inactive</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Cluster Nodes Table Card -->
    <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] shadow-sm overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3.5 sm:p-4 border-b border-[var(--eh-rule)]">
            <div>
                <h2 class="text-sm sm:text-base font-heading font-black text-[var(--eh-ink)] flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[var(--eh-primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Cluster Nodes &amp; Live Hardware Telemetry
                </h2>
                <p class="text-[11px] text-[var(--eh-text-muted)] font-medium mt-0.5">Live health probes and hardware telemetry streamed every 5 seconds</p>
            </div>
            <div class="flex items-center gap-1.5 flex-wrap">
                <span id="live-polling-badge" class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-[11px] font-bold rounded-full border border-emerald-200 shadow-sm transition-all duration-300">
                    <span id="live-polling-dot" class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span id="live-polling-text">Live Polling Active (5s)</span>
                </span>
                <span id="live-sync-timestamp" class="text-[10px] text-slate-500 font-mono bg-slate-100 px-2 py-0.5 rounded-full border border-slate-200">
                    Syncing...
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-[var(--eh-rule)] text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Node / Identity</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Endpoint &amp; SSH</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Cluster State</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4 min-w-[210px] sm:min-w-[230px]">
                            <div class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                </svg>
                                <span>Hardware Telemetry</span>
                            </div>
                        </th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Health Probe</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4 text-right">Failover Controls</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                    @forelse($nodes as $node)
                        <tr class="hover:bg-slate-50/60 transition" id="node-row-{{ $node->id }}">
                            <!-- Node / Identity -->
                            <td class="py-3 px-3 sm:px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center text-slate-500 font-semibold text-xs border border-slate-200/60 shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                                        </svg>
                                    </div>
                                    <div x-data="{
                                        isEditing: false,
                                        nodeName: '{{ addslashes($node->name) }}',
                                        editInput: '{{ addslashes($node->name) }}',
                                        isSaving: false,
                                        errorMessage: '',
                                        startEdit() {
                                            this.isEditing = true;
                                            this.editInput = this.nodeName;
                                            this.errorMessage = '';
                                            this.$nextTick(() => {
                                                if (this.$refs.nameInput) {
                                                    this.$refs.nameInput.focus();
                                                    this.$refs.nameInput.select();
                                                }
                                            });
                                        },
                                        cancelEdit() {
                                            this.isEditing = false;
                                            this.editInput = this.nodeName;
                                            this.errorMessage = '';
                                        },
                                        async saveName() {
                                            const trimmed = this.editInput.trim();
                                            if (!trimmed) {
                                                this.errorMessage = 'Name cannot be empty';
                                                return;
                                            }
                                            if (trimmed === this.nodeName) {
                                                this.isEditing = false;
                                                return;
                                            }
                                            this.isSaving = true;
                                            this.errorMessage = '';
                                            try {
                                                const res = await fetch('{{ route('admin.nodes.rename', $node) }}', {
                                                    method: 'POST',
                                                    headers: {
                                                        'Content-Type': 'application/json',
                                                        'Accept': 'application/json',
                                                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                        'X-Requested-With': 'XMLHttpRequest'
                                                    },
                                                    body: JSON.stringify({ name: trimmed })
                                                });
                                                const data = await res.json();
                                                if (res.ok && data.status === 'success') {
                                                    this.nodeName = data.name || trimmed;
                                                    this.isEditing = false;
                                                } else {
                                                    this.errorMessage = data.message || 'Failed to rename node';
                                                }
                                            } catch (err) {
                                                this.errorMessage = 'Network error while renaming';
                                            } finally {
                                                this.isSaving = false;
                                            }
                                        }
                                    }">
                                        <!-- Normal View: Name + #ID + Pencil Icon Button -->
                                        <div x-show="!isEditing" class="font-semibold text-slate-800 flex items-center gap-1.5 text-xs sm:text-sm">
                                            <span x-text="nodeName" id="node-name-label-{{ $node->id }}" @dblclick="startEdit()" class="cursor-pointer hover:text-indigo-600 transition" title="Double click or click pencil to rename">{{ $node->name }}</span>
                                            <span class="text-[9px] font-mono font-medium px-1.5 py-0.2 bg-slate-100 text-slate-600 rounded">#{{ $node->id }}</span>
                                            <button type="button"
                                                    @click="startEdit()"
                                                    class="p-1 rounded text-slate-400 hover:text-indigo-600 hover:bg-slate-100 transition inline-flex items-center justify-center"
                                                    title="Edit node name">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                                                    <path d="m15 5 4 4"/>
                                                </svg>
                                            </button>
                                        </div>

                                        <!-- Edit View: Input Box + Save Button (Checkmark) + Cancel Button (X) -->
                                        <div x-show="isEditing" x-cloak class="flex items-center gap-1.5 my-0.5">
                                            <input type="text"
                                                   x-ref="nameInput"
                                                   x-model="editInput"
                                                   @keydown.enter.prevent="saveName()"
                                                   @keydown.escape.prevent="cancelEdit()"
                                                   :disabled="isSaving"
                                                   maxlength="100"
                                                   class="px-2 py-0.5 text-xs font-semibold text-slate-800 bg-white border border-indigo-500 rounded focus:ring-1 focus:ring-indigo-500 focus:outline-none w-28 sm:w-44 shadow-xs"
                                                   placeholder="Node name" />
                                            <button type="button"
                                                    @click="saveName()"
                                                    :disabled="isSaving"
                                                    class="p-1 rounded bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:text-emerald-700 transition"
                                                    title="Save (Enter)">
                                                <svg x-show="!isSaving" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="20 6 9 17 4 12"/>
                                                </svg>
                                                <svg x-show="isSaving" class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                                                </svg>
                                            </button>
                                            <button type="button"
                                                    @click="cancelEdit()"
                                                    :disabled="isSaving"
                                                    class="p-1 rounded bg-slate-100 text-slate-400 hover:bg-slate-200 hover:text-slate-700 transition"
                                                    title="Cancel (Esc)">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <line x1="18" y1="6" x2="6" y2="18"/>
                                                    <line x1="6" y1="6" x2="18" y2="18"/>
                                                </svg>
                                            </button>
                                        </div>
                                        <div x-show="errorMessage" x-text="errorMessage" class="text-[10px] text-rose-500 font-medium"></div>

                                        <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                                            <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            <span id="node-last-seen-{{ $node->id }}">
                                                {{ $node->last_heartbeat_at ? $node->last_heartbeat_at->diffForHumans() : ($node->last_online_at ? $node->last_online_at->diffForHumans() : 'Never seen') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Endpoint & SSH -->
                            <td class="py-3 px-3 sm:px-4 font-mono text-xs">
                                <div class="space-y-1"
                                     x-data="{
                                         isEditingEndpoint: false,
                                         endpointInput: '{{ addslashes($node->base_url ?? '') }}',
                                         currentEndpoint: '{{ addslashes($node->base_url ?? '') }}',
                                         isSavingEndpoint: false,
                                         endpointError: '',
                                         startEditEndpoint() {
                                             this.isEditingEndpoint = true;
                                             this.endpointInput = this.currentEndpoint;
                                             this.endpointError = '';
                                             this.$nextTick(() => {
                                                 if (this.$refs.endpointInput) {
                                                     this.$refs.endpointInput.focus();
                                                     this.$refs.endpointInput.select();
                                                 }
                                             });
                                         },
                                         cancelEditEndpoint() {
                                             this.isEditingEndpoint = false;
                                             this.endpointInput = this.currentEndpoint;
                                             this.endpointError = '';
                                         },
                                         async saveEndpoint() {
                                             const trimmed = this.endpointInput.trim();
                                             if (!trimmed) {
                                                 this.endpointError = 'URL cannot be empty';
                                                 return;
                                             }
                                             if (trimmed === this.currentEndpoint) {
                                                 this.isEditingEndpoint = false;
                                                 return;
                                             }
                                             this.isSavingEndpoint = true;
                                             this.endpointError = '';
                                             try {
                                                 const res = await fetch('{{ route('admin.nodes.update-endpoint', $node) }}', {
                                                     method: 'POST',
                                                     headers: {
                                                         'Content-Type': 'application/json',
                                                         'Accept': 'application/json',
                                                         'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                         'X-Requested-With': 'XMLHttpRequest'
                                                     },
                                                     body: JSON.stringify({ base_url: trimmed })
                                                 });
                                                 const data = await res.json();
                                                 if (res.ok && data.status === 'success') {
                                                     this.currentEndpoint = data.base_url || trimmed;
                                                     this.isEditingEndpoint = false;
                                                 } else {
                                                     this.endpointError = data.message || 'Failed to update endpoint';
                                                 }
                                             } catch (err) {
                                                 this.endpointError = 'Network error while updating endpoint';
                                             } finally {
                                                 this.isSavingEndpoint = false;
                                             }
                                         },
                                         get displayEndpoint() {
                                             if (!this.currentEndpoint) return 'No endpoint configured';
                                             return this.currentEndpoint.length > 28 ? this.currentEndpoint.substring(0, 28) + '...' : this.currentEndpoint;
                                         }
                                     }">
                                    <!-- Normal View: Connected Link + Pencil Icon Button -->
                                    <div x-show="!isEditingEndpoint" class="flex items-center gap-1.5 flex-wrap">
                                        <template x-if="currentEndpoint">
                                            <a :href="currentEndpoint" target="_blank" @dblclick="startEditEndpoint()" class="text-indigo-600 hover:text-indigo-800 hover:underline inline-flex items-center gap-1 max-w-[190px] sm:max-w-[240px] truncate" :title="'Open: ' + currentEndpoint + ' (Double click to edit)'">
                                                <span x-text="displayEndpoint" id="node-endpoint-label-{{ $node->id }}">{{ \Illuminate\Support\Str::limit($node->base_url ?? $node->ip_address, 28) }}</span>
                                                <svg class="w-2.5 h-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                                </svg>
                                            </a>
                                        </template>
                                        <template x-if="!currentEndpoint">
                                            <span class="text-slate-400 italic text-[11px]" id="node-endpoint-label-{{ $node->id }}" @dblclick="startEditEndpoint()">No endpoint</span>
                                        </template>
                                        <button type="button"
                                                @click="startEditEndpoint()"
                                                class="p-1 rounded text-slate-400 hover:text-indigo-600 hover:bg-slate-100 transition inline-flex items-center justify-center shrink-0"
                                                title="Edit endpoint / tunnel URL">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                                                <path d="m15 5 4 4"/>
                                            </svg>
                                        </button>
                                    </div>

                                    <!-- Edit View: Input Box + Save Button (Checkmark) + Cancel Button (X) -->
                                    <div x-show="isEditingEndpoint" x-cloak class="flex items-center gap-1.5 my-0.5">
                                        <input type="url"
                                               x-ref="endpointInput"
                                               x-model="endpointInput"
                                               @keydown.enter.prevent="saveEndpoint()"
                                               @keydown.escape.prevent="cancelEditEndpoint()"
                                               :disabled="isSavingEndpoint"
                                               class="px-2 py-0.5 text-xs font-mono text-slate-800 bg-white border border-indigo-500 rounded focus:ring-1 focus:ring-indigo-500 focus:outline-none w-48 sm:w-64 shadow-xs"
                                               placeholder="https://xxxx.trycloudflare.com" />
                                        <button type="button"
                                                @click="saveEndpoint()"
                                                :disabled="isSavingEndpoint"
                                                class="p-1 rounded bg-emerald-50 text-emerald-600 hover:bg-emerald-100 hover:text-emerald-700 transition shrink-0"
                                                title="Save (Enter)">
                                            <svg x-show="!isSavingEndpoint" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                            <svg x-show="isSavingEndpoint" class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                                            </svg>
                                        </button>
                                        <button type="button"
                                                @click="cancelEditEndpoint()"
                                                :disabled="isSavingEndpoint"
                                                class="p-1 rounded bg-slate-100 text-slate-400 hover:bg-slate-200 hover:text-slate-700 transition shrink-0"
                                                title="Cancel (Esc)">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="18" y1="6" x2="6" y2="18"/>
                                                <line x1="6" y1="6" x2="18" y2="18"/>
                                            </svg>
                                        </button>
                                    </div>
                                    <div x-show="endpointError" x-text="endpointError" class="text-[10px] text-rose-500 font-medium"></div>

                                    @if($node->sshx_url)
                                        <div>
                                            <button type="button"
                                                    @click="currentTerminalUrl = '{{ $node->sshx_url }}'; currentTerminalName = '{{ $node->name }}'; terminalViewerOpen = true;"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-mono font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition">
                                                <span>>_</span> Web Terminal
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <!-- Cluster State -->
                            <td class="py-3 px-3 sm:px-4" id="node-state-cell-{{ $node->id }}">
                                @if($node->status === 'active')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        ACTIVE PRIMARY
                                    </span>
                                @elseif($node->status === 'available')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                        STANDBY
                                    </span>
                                @elseif($node->status === 'joining')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-spin"></span>
                                        JOINING
                                    </span>
                                @elseif($node->status === 'paused')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                        <svg class="w-2.5 h-2.5 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zM7 8a1 1 0 012 0v4a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v4a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                        </svg>
                                        PAUSED
                                    </span>
                                @elseif($node->status === 'drained')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        DRAINED
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        OFFLINE
                                    </span>
                                @endif
                            </td>

                            <!-- Hardware Telemetry (Real-time dynamic) -->
                            <td class="py-3 px-3 sm:px-4 min-w-[210px] sm:min-w-[230px]">
                                <div class="bg-slate-50/80 border border-slate-200/70 rounded-lg p-2 space-y-1.5">
                                    <!-- CPU Row -->
                                    <div class="flex items-center justify-between gap-1.5 text-xs">
                                        <div class="flex items-center gap-1 w-12 shrink-0">
                                            <div class="w-3.5 h-3.5 rounded bg-indigo-100/80 flex items-center justify-center text-indigo-600">
                                                <svg class="w-2 h-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M3 9h2m-2 6h2m16-6h2m-2 6h2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
                                                </svg>
                                            </div>
                                            <span class="text-[10px] font-semibold text-slate-600">CPU</span>
                                        </div>
                                        <div class="flex-1 bg-slate-200/80 rounded-full h-1.5 overflow-hidden">
                                            <div id="node-cpu-bar-{{ $node->id }}" class="bg-indigo-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ min(100, max(0, $node->cpu_usage ?? 0)) }}%"></div>
                                        </div>
                                        <span id="node-cpu-{{ $node->id }}" class="font-mono text-[10px] font-semibold text-slate-700 w-11 text-right">
                                            {{ $node->cpu_usage !== null ? number_format($node->cpu_usage, 1).'%' : '0.0%' }}
                                        </span>
                                    </div>

                                    <!-- RAM Row -->
                                    <div class="flex items-center justify-between gap-1.5 text-xs">
                                        <div class="flex items-center gap-1 w-12 shrink-0">
                                            <div class="w-3.5 h-3.5 rounded bg-sky-100/80 flex items-center justify-center text-sky-600">
                                                <svg class="w-2 h-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                                </svg>
                                            </div>
                                            <span class="text-[10px] font-semibold text-slate-600">RAM</span>
                                        </div>
                                        <div class="flex-1 bg-slate-200/80 rounded-full h-1.5 overflow-hidden">
                                            @php
                                                $ramPct = ($node->ram_total && $node->ram_used !== null && $node->ram_total > 0)
                                                    ? min(100, max(0, round(($node->ram_used / $node->ram_total) * 100)))
                                                    : min(100, max(0, $node->ram_usage ?? 0));
                                            @endphp
                                            <div id="node-ram-bar-{{ $node->id }}" class="bg-sky-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $ramPct }}%"></div>
                                        </div>
                                        <span id="node-ram-{{ $node->id }}" class="font-mono text-[10px] font-semibold text-slate-700 whitespace-nowrap text-right">
                                            @if($node->ram_total && $node->ram_used !== null)
                                                {{ number_format(max(0, $node->ram_total - $node->ram_used), 2) }} / {{ number_format($node->ram_total, 2) }} GB
                                            @elseif($node->ram_usage !== null)
                                                {{ number_format($node->ram_usage, 1) }}%
                                            @else
                                                N/A
                                            @endif
                                        </span>
                                    </div>

                                    <!-- DISK / STORAGE Row -->
                                    <div class="flex items-center justify-between gap-1.5 text-xs">
                                        <div class="flex items-center gap-1 w-12 shrink-0">
                                            <div class="w-3.5 h-3.5 rounded bg-emerald-100/80 flex items-center justify-center text-emerald-600">
                                                <svg class="w-2 h-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                                                </svg>
                                            </div>
                                            <span class="text-[10px] font-semibold text-slate-600">DISK</span>
                                        </div>
                                        <div class="flex-1 bg-slate-200/80 rounded-full h-1.5 overflow-hidden">
                                            @php
                                                $diskPct = ($node->disk_total && $node->disk_used !== null && $node->disk_total > 0)
                                                    ? min(100, max(0, round(($node->disk_used / $node->disk_total) * 100)))
                                                    : min(100, max(0, $node->disk_usage ?? 0));
                                            @endphp
                                            <div id="node-disk-bar-{{ $node->id }}" class="bg-emerald-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $diskPct }}%"></div>
                                        </div>
                                        <span id="node-disk-{{ $node->id }}" class="font-mono text-[10px] font-semibold text-slate-700 whitespace-nowrap text-right">
                                            @if($node->disk_total && $node->disk_used !== null)
                                                {{ number_format(max(0, $node->disk_total - $node->disk_used), 2) }} / {{ number_format($node->disk_total, 2) }} GB
                                            @elseif($node->disk_usage !== null)
                                                {{ number_format($node->disk_usage, 1) }}%
                                            @else
                                                N/A
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <!-- Health Probe -->
                            <td class="py-3 px-3 sm:px-4" id="node-health-cell-{{ $node->id }}">
                                @if($node->isHealthy())
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Healthy
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Degraded
                                    </span>
                                @endif
                            </td>

                            <!-- Failover Controls -->
                            <td class="py-3 px-3 sm:px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <div class="inline-flex items-center gap-1.5 flex-wrap justify-end" id="node-action-buttons-{{ $node->id }}" data-current-status="{{ $node->status }}" data-node-name="{{ $node->name }}">
                                        @if($node->status === 'paused')
                                            <button type="button"
                                                    @click="promptAction('Resume Node from Maintenance', 'Resume node <strong class=\'text-slate-800\'>{{ $node->name }}</strong>? It will rejoin the cluster and accept deployments.', '{{ route('admin.nodes.resume', $node) }}', 'Resume Node', 'emerald')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-semibold shadow-xs transition">
                                                <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                Resume
                                            </button>
                                        @else
                                            @if($node->status === 'available')
                                                <button type="button"
                                                        @click="promptAction('Promote Node to Active', 'Promote node <strong class=\'text-slate-800\'>{{ $node->name }}</strong> to <strong>ACTIVE primary</strong>? Live traffic will immediately route through this node.', '{{ route('admin.nodes.promote', $node) }}', 'Make Active', 'emerald')"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 rounded-lg text-xs font-semibold shadow-xs transition">
                                                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                                    </svg>
                                                    Make Active
                                                </button>
                                            @elseif($node->isActive())
                                                <button type="button"
                                                        @click="promptAction('Drain Node Traffic', 'Drain node <strong class=\'text-slate-800\'>{{ $node->name }}</strong>? Traffic will be stopped from routing to this node.', '{{ route('admin.nodes.drain', $node) }}', 'Drain Node', 'amber')"
                                                        class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg shadow-xs transition">
                                                    <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                                                    </svg>
                                                    Drain
                                                </button>

                                                <button type="button"
                                                        @click="promptAction('Trigger Cluster Failover', 'Trigger emergency failover away from <strong class=\'text-slate-800\'>{{ $node->name }}</strong>? Traffic will switch to a healthy standby node.', '{{ route('admin.nodes.failover', $node) }}', 'Trigger Failover', 'rose')"
                                                        class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg shadow-xs transition">
                                                    <svg class="w-3 h-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                                    </svg>
                                                    Failover
                                                </button>
                                            @elseif($node->status === 'drained' || $node->status === 'offline')
                                                <button type="button"
                                                        @click="promptAction('Recover Node to Standby', 'Recover node <strong class=\'text-slate-800\'>{{ $node->name }}</strong> back into the available standby pool?', '{{ route('admin.nodes.recover', $node) }}', 'Recover Node', 'emerald')"
                                                        class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg shadow-xs transition">
                                                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                                    </svg>
                                                    Recover
                                                </button>
                                                <button type="button"
                                                        @click="promptAction('Promote Node to Active', 'Promote node <strong class=\'text-slate-800\'>{{ $node->name }}</strong> directly to <strong>ACTIVE primary</strong>? Live traffic will route through this node.', '{{ route('admin.nodes.promote', $node) }}', 'Make Active', 'emerald')"
                                                        class="inline-flex items-center gap-1 px-2 py-1 bg-emerald-600 text-white hover:bg-emerald-700 rounded-lg text-xs font-semibold shadow-xs transition">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                                    </svg>
                                                    Make Active
                                                </button>
                                            @endif

                                            {{-- Pause Button for temporary node maintenance --}}
                                            <button type="button"
                                                    @click="promptAction('Pause Node for Maintenance', 'Pause node <strong class=\'text-slate-800\'>{{ $node->name }}</strong>? The node will enter temporary maintenance mode and won\'t receive new traffic or deployments.', '{{ route('admin.nodes.pause', $node) }}', 'Pause Node', 'purple')"
                                                    class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-purple-700 bg-purple-50 hover:bg-purple-100 border border-purple-200 rounded-lg shadow-xs transition">
                                                <svg class="w-3 h-3 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                Pause
                                            </button>
                                        @endif
                                    </div>

                                    <button type="button"
                                            @click="deleteNodeName = '{{ $node->name }}'; deleteActionUrl = '{{ route('admin.nodes.destroy', $node) }}'; deleteModalOpen = true;"
                                            class="p-1 text-slate-400 hover:text-rose-600 rounded-md hover:bg-rose-50 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-xs text-slate-400">
                                No nodes currently registered in the failover cluster. Click "Connect New Node" above.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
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
                <p class="text-[11px] text-[var(--eh-text-muted)] font-medium mt-0.5">Immutable audit log of failover events, state promotions, and automatic recoveries</p>
            </div>
            @php $logsCollection = $failoverLogs ?? $recentLogs ?? collect(); @endphp
            <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 text-[11px] font-bold rounded-full border border-slate-200" id="failover-logs-count">
                {{ $logsCollection->count() }} Recent Events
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
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Reason</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4">Downtime</th>
                        <th class="py-2.5 sm:py-3 px-3 sm:px-4 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-mono" id="failover-logs-body">
                    @forelse($logsCollection as $log)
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
                            <td class="py-2.5 px-3 sm:px-4 font-semibold text-slate-700">{{ $log->fromNode ? $log->fromNode->name : ($log->nodeFrom ? $log->nodeFrom->name : 'N/A') }}</td>
                            <td class="py-2.5 px-3 sm:px-4 font-semibold text-slate-700">{{ $log->toNode ? $log->toNode->name : ($log->nodeTo ? $log->nodeTo->name : 'N/A') }}</td>
                            <td class="py-2.5 px-3 sm:px-4 font-sans text-slate-600">{{ $log->reason }}</td>
                            <td class="py-2.5 px-3 sm:px-4 text-slate-600">{{ ($log->downtime_ms ?? $log->downtime_duration_ms) ? ($log->downtime_ms ?? $log->downtime_duration_ms).'ms' : '-' }}</td>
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
                            <td colspan="7" class="py-6 text-center text-slate-400 font-sans text-xs">
                                No failover events recorded yet. Cluster is running stably.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Connect New Node Modal -->
    <div x-show="addModalOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="addModalOpen = false" class="relative bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-800">Connect New Worker Node</h3>
                <button @click="addModalOpen = false" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <form action="{{ route('admin.nodes.store') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Node Name</label>
                    <input type="text" name="name" required placeholder="e.g. CoCalc-VM-01, VyuhStack-US" class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Node Receiver URL (Ngrok / Cloudflare / IP)</label>
                    <input type="url" name="base_url" required placeholder="https://xxxx-xx.ngrok-free.dev" class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <p class="text-xs text-slate-400 mt-1">Direct URL to the receiver endpoint running on port 8001</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Web Terminal URL (SSHX, Optional)</label>
                    <input type="url" name="sshx_url" placeholder="https://sshx.io/s/xxxx#xxxx" class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <p class="text-xs text-slate-400 mt-1">Generated by running <code class="bg-slate-100 px-1 py-0.5 rounded">sshx</code> in your remote VM terminal</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Initial Cluster Role</label>
                    <select name="status" class="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="available">Standby (Available for Failover)</option>
                        <option value="active">Active (Primary Ingress Node)</option>
                    </select>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-slate-800">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-sm transition">Register & Connect</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div x-show="deleteModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="deleteModalOpen = false" class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
            <div class="flex items-center gap-3 text-rose-600 mb-3">
                <div class="w-10 h-10 rounded-xl bg-rose-50 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-800">Remove Cluster Node</h3>
            </div>

            <p class="text-sm text-slate-600 mb-5">
                Are you sure you want to remove <strong x-text="deleteNodeName" class="text-slate-800"></strong> from the cluster? If this node is currently active, a graceful drain/failover will be executed first.
            </p>

            <div class="flex items-center justify-end gap-3">
                <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-slate-800">Cancel</button>
                <form :action="deleteActionUrl" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 text-sm font-medium bg-rose-600 hover:bg-rose-700 text-white rounded-xl shadow-sm transition">Yes, Remove Node</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modern Cluster Action Confirmation Modal -->
    <div x-show="actionConfirmOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="actionConfirmOpen = false" class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
            <div class="flex items-center gap-3 mb-3">
                <template x-if="actionConfirmType === 'emerald'">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 border border-emerald-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                </template>
                <template x-if="actionConfirmType === 'amber'">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                </template>
                <template x-if="actionConfirmType === 'rose'">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0 border border-rose-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </template>
                <template x-if="actionConfirmType === 'purple'">
                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 border border-purple-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </template>
                <div>
                    <h3 class="text-base font-bold text-slate-800" x-text="actionConfirmTitle">Confirm Action</h3>
                    <p class="text-xs text-slate-500">Cluster Lifecycle Control</p>
                </div>
            </div>

            <p class="text-sm text-slate-600 mb-5 leading-relaxed" x-html="actionConfirmMessage"></p>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                <button type="button" @click="actionConfirmOpen = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-slate-800">
                    Cancel
                </button>
                <form :action="actionConfirmUrl" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 text-sm font-medium text-white rounded-xl shadow-sm transition inline-flex items-center gap-1.5"
                            :class="{
                                'bg-emerald-600 hover:bg-emerald-700': actionConfirmType === 'emerald',
                                'bg-amber-600 hover:bg-amber-700': actionConfirmType === 'amber',
                                'bg-rose-600 hover:bg-rose-700': actionConfirmType === 'rose',
                                'bg-purple-600 hover:bg-purple-700': actionConfirmType === 'purple'
                            }">
                        <span x-text="actionConfirmBtnText">Confirm</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Terminal Viewer Modal -->
    <div x-show="terminalViewerOpen" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.away="terminalViewerOpen = false" class="relative bg-slate-950 rounded-2xl max-w-5xl w-full h-[80vh] flex flex-col shadow-2xl border border-slate-800 overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 bg-slate-900 border-b border-slate-800">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-rose-500 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-emerald-500 inline-block"></span>
                    <span class="ml-2 font-mono text-xs text-slate-300 flex items-center gap-1.5">
                        <span class="text-indigo-400">node:</span><span x-text="currentTerminalName"></span> (sshx live session)
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <a :href="currentTerminalUrl" target="_blank" class="text-xs text-indigo-400 hover:text-indigo-300 font-mono px-2 py-1 bg-indigo-950/50 rounded border border-indigo-800/50 flex items-center gap-1">
                        Open in New Tab
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                        </svg>
                    </a>
                    <button @click="terminalViewerOpen = false" class="text-slate-400 hover:text-white p-1 rounded">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="flex-1 w-full bg-black relative">
                <iframe :src="currentTerminalUrl" class="w-full h-full border-0" allow="clipboard-read; clipboard-write"></iframe>
            </div>
        </div>
    </div>

</div>

<!-- Real-time Telemetry & Health Polling Script -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    function formatBytes(bytes) {
        if (!bytes || bytes === 0) return '0.00GB';
        const gb = bytes / (1024 * 1024 * 1024);
        return gb.toFixed(2) + 'GB';
    }

    function triggerActionModal(title, message, url, btnText, type) {
        window.dispatchEvent(new CustomEvent('open-action-confirm', {
            detail: { title, message, url, btnText, type }
        }));
    }
    window.triggerActionModal = triggerActionModal;

    function renderActionButtons(nodeId, nodeName, status) {
        const safeName = (nodeName || '').replace(/'/g, "\\'");

        if (status === 'paused') {
            return `
                <button type="button"
                        onclick="triggerActionModal('Resume Node from Maintenance', 'Resume node <strong class=\\'text-slate-800\\'>${safeName}</strong>? It will rejoin the cluster and accept deployments.', '/admin/nodes/${nodeId}/resume', 'Resume Node', 'emerald')"
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-semibold shadow-xs transition">
                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Resume
                </button>
            `;
        }

        const pauseBtn = `
            <button type="button"
                    onclick="triggerActionModal('Pause Node for Maintenance', 'Pause node <strong class=\\'text-slate-800\\'>${safeName}</strong>? The node will enter temporary maintenance mode and won\\'t receive new traffic or deployments.', '/admin/nodes/${nodeId}/pause', 'Pause Node', 'purple')"
                    class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-purple-700 bg-purple-50 hover:bg-purple-100 border border-purple-200 rounded-lg shadow-xs transition">
                <svg class="w-3 h-3 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Pause
            </button>
        `;

        if (status === 'available') {
            return `
                <button type="button"
                        onclick="triggerActionModal('Promote Node to Active', 'Promote node <strong class=\\'text-slate-800\\'>${safeName}</strong> to <strong>ACTIVE primary</strong>? Live traffic will immediately route through this node.', '/admin/nodes/${nodeId}/promote', 'Make Active', 'emerald')"
                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 rounded-lg text-xs font-semibold shadow-xs transition">
                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    Make Active
                </button>
                ${pauseBtn}
            `;
        } else if (status === 'active') {
            return `
                <button type="button"
                        onclick="triggerActionModal('Drain Node Traffic', 'Drain node <strong class=\\'text-slate-800\\'>${safeName}</strong>? Traffic will be safely stopped from routing here.', '/admin/nodes/${nodeId}/drain', 'Drain Node', 'amber')"
                        class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg shadow-xs transition">
                    <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                    </svg>
                    Drain
                </button>
                <button type="button"
                        onclick="triggerActionModal('Trigger Cluster Failover', 'Trigger emergency failover away from <strong class=\\'text-slate-800\\'>${safeName}</strong>? Traffic will switch to a healthy standby node.', '/admin/nodes/${nodeId}/failover', 'Trigger Failover', 'rose')"
                        class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg shadow-xs transition">
                    <svg class="w-3 h-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    Failover
                </button>
                ${pauseBtn}
            `;
        } else if (status === 'drained' || status === 'offline') {
            return `
                <button type="button"
                        onclick="triggerActionModal('Recover Node to Standby', 'Recover node <strong class=\\'text-slate-800\\'>${safeName}</strong> back into the available standby pool?', '/admin/nodes/${nodeId}/recover', 'Recover Node', 'emerald')"
                        class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg shadow-xs transition">
                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Recover
                </button>
                <button type="button"
                        onclick="triggerActionModal('Promote Node to Active', 'Promote node <strong class=\\'text-slate-800\\'>${safeName}</strong> directly to <strong>ACTIVE primary</strong>? Live traffic will route through this node.', '/admin/nodes/${nodeId}/promote', 'Make Active', 'emerald')"
                        class="inline-flex items-center gap-1 px-2 py-1 bg-emerald-600 text-white hover:bg-emerald-700 rounded-lg text-xs font-semibold shadow-xs transition">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    Make Active
                </button>
                ${pauseBtn}
            `;
        }
        return pauseBtn;
    }

    async function pollNodeHealth() {
        try {
            const response = await fetch('{{ route('admin.nodes.health') }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) return;

            const data = await response.json();

            // Support both dictionary format { [id]: { ... } } and array format { nodes: [...] }
            let nodesList = [];
            if (Array.isArray(data.nodes)) {
                nodesList = data.nodes;
            } else if (Array.isArray(data)) {
                nodesList = data;
            } else if (data && typeof data === 'object') {
                nodesList = Object.entries(data).map(([id, info]) => ({ id, ...info }));
            }

            // Update live sync timestamp & visual heartbeat indicator
            const syncTimeEl = document.getElementById('live-sync-timestamp');
            if (syncTimeEl) {
                const now = new Date();
                const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                syncTimeEl.innerText = `Last probe: ${timeStr}`;
                syncTimeEl.classList.add('bg-emerald-100', 'text-emerald-800');
                setTimeout(() => {
                    syncTimeEl.classList.remove('bg-emerald-100', 'text-emerald-800');
                }, 1000);
            }

            // Real-time dynamic recalculation of summary card counters
            let activeCount = 0;
            let standbyCount = 0;
            let joiningCount = 0;
            let offlineCount = 0;
            const totalCount = nodesList.length;

            nodesList.forEach(node => {
                if (node.status === 'active') activeCount++;
                else if (node.status === 'available') standbyCount++;
                else if (node.status === 'joining') joiningCount++;
                else offlineCount++;

                // Update CPU
                const cpuEl = document.getElementById(`node-cpu-${node.id}`);
                const cpuBar = document.getElementById(`node-cpu-bar-${node.id}`);
                const cpuVal = (node.cpu_usage !== undefined && node.cpu_usage !== null) ? parseFloat(node.cpu_usage) : 0;
                if (cpuEl) {
                    cpuEl.innerText = `${cpuVal.toFixed(1)}%`;
                }
                if (cpuBar) {
                    cpuBar.style.width = `${Math.min(100, Math.max(0, cpuVal))}%`;
                }

                // Update RAM
                const ramEl = document.getElementById(`node-ram-${node.id}`);
                const ramBar = document.getElementById(`node-ram-bar-${node.id}`);
                if (ramEl) {
                    if (node.ram_available !== undefined && node.ram_available !== null && node.ram_total) {
                        ramEl.innerText = `${parseFloat(node.ram_available).toFixed(2)} / ${parseFloat(node.ram_total).toFixed(2)} GB`;
                    } else if (node.ram_display && node.ram_display !== 'N/A') {
                        ramEl.innerText = node.ram_display;
                    } else if (node.ram_usage !== undefined && node.ram_usage !== null && node.ram_usage > 0) {
                        ramEl.innerText = `${parseFloat(node.ram_usage).toFixed(1)}%`;
                    } else {
                        ramEl.innerText = 'N/A';
                    }
                }
                if (ramBar) {
                    const ramPct = (node.ram_percent !== undefined && node.ram_percent !== null)
                        ? parseFloat(node.ram_percent)
                        : (node.ram_usage ? parseFloat(node.ram_usage) : 0);
                    ramBar.style.width = `${Math.min(100, Math.max(0, ramPct))}%`;
                }

                // Update Storage / Disk
                const diskEl = document.getElementById(`node-disk-${node.id}`);
                const diskBar = document.getElementById(`node-disk-bar-${node.id}`);
                if (diskEl) {
                    if (node.disk_available !== undefined && node.disk_available !== null && node.disk_total) {
                        diskEl.innerText = `${parseFloat(node.disk_available).toFixed(2)} / ${parseFloat(node.disk_total).toFixed(2)} GB`;
                    } else if (node.storage_display && node.storage_display !== 'N/A') {
                        diskEl.innerText = node.storage_display;
                    } else if (node.disk_usage !== undefined && node.disk_usage !== null && node.disk_usage > 0) {
                        diskEl.innerText = `${parseFloat(node.disk_usage).toFixed(1)}%`;
                    } else {
                        diskEl.innerText = 'N/A';
                    }
                }
                if (diskBar) {
                    const diskPct = (node.disk_percent !== undefined && node.disk_percent !== null)
                        ? parseFloat(node.disk_percent)
                        : (node.disk_usage ? parseFloat(node.disk_usage) : 0);
                    diskBar.style.width = `${Math.min(100, Math.max(0, diskPct))}%`;
                }

                // Update Last Seen
                const lastSeenEl = document.getElementById(`node-last-seen-${node.id}`);
                if (lastSeenEl) {
                    if (node.last_heartbeat) {
                        lastSeenEl.innerText = node.last_heartbeat;
                    } else if (node.last_heartbeat_at) {
                        lastSeenEl.innerText = 'Just now';
                    }
                }

                // Update State Badge
                const stateCell = document.getElementById(`node-state-cell-${node.id}`);
                if (stateCell && node.status) {
                    if (node.status === 'active') {
                        stateCell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            ACTIVE PRIMARY
                        </span>`;
                    } else if (node.status === 'available') {
                        stateCell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            STANDBY (AVAILABLE)
                        </span>`;
                    } else if (node.status === 'joining') {
                        stateCell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-spin"></span>
                            JOINING / SYNC
                        </span>`;
                    } else if (node.status === 'paused') {
                        stateCell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-purple-50 text-purple-700 border border-purple-200">
                            <svg class="w-3 h-3 text-purple-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zM7 8a1 1 0 012 0v4a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v4a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                            PAUSED (MAINTENANCE)
                        </span>`;
                    } else if (node.status === 'drained') {
                        stateCell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                            DRAINED
                        </span>`;
                    } else {
                        stateCell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200">
                            OFFLINE
                        </span>`;
                    }
                }

                // Update Health Cell
                const healthCell = document.getElementById(`node-health-cell-${node.id}`);
                if (healthCell) {
                    const isHealthy = (node.healthy !== undefined) ? node.healthy : node.is_healthy;
                    if (isHealthy) {
                        healthCell.innerHTML = `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Healthy
                        </span>`;
                    } else {
                        healthCell.innerHTML = `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Degraded
                        </span>`;
                    }
                }

                // Dynamic Action Buttons: update if node status changed or empty
                const actionBox = document.getElementById(`node-action-buttons-${node.id}`);
                if (actionBox && node.status) {
                    const prevStatus = actionBox.getAttribute('data-current-status');
                    if (prevStatus !== node.status || actionBox.children.length === 0) {
                        const nodeName = actionBox.getAttribute('data-node-name') || '';
                        actionBox.innerHTML = renderActionButtons(node.id, nodeName, node.status);
                        actionBox.setAttribute('data-current-status', node.status);
                    }
                }
            });

            // Update top 5 summary cards
            const elTotal = document.getElementById('count-total-nodes');
            if (elTotal) elTotal.innerText = totalCount;
            const elActive = document.getElementById('count-active-nodes');
            if (elActive) elActive.innerText = activeCount;
            const elStandby = document.getElementById('count-standby-nodes');
            if (elStandby) elStandby.innerText = standbyCount;
            const elJoining = document.getElementById('count-joining-nodes');
            if (elJoining) elJoining.innerText = joiningCount;
            const elOffline = document.getElementById('count-offline-nodes');
            if (elOffline) elOffline.innerText = offlineCount;

        } catch (e) {
            console.debug('Health check poll error:', e);
        }
    }

    async function pollFailoverLogs() {
        try {
            const response = await fetch('{{ route('admin.failover.logs') }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) return;

            const data = await response.json();
            const logs = Array.isArray(data) ? data : (data.data || []);
            const logsBody = document.getElementById('failover-logs-body');
            const logsBadge = document.getElementById('failover-logs-count');

            if (logsBadge) {
                logsBadge.innerText = `${logs.length} Recent Events`;
            }

            if (logsBody && logs.length > 0) {
                logsBody.innerHTML = logs.map(log => {
                    const fromName = log.from_node ? log.from_node.name : (log.fromNode ? log.fromNode.name : 'N/A');
                    const toName = log.to_node ? log.to_node.name : (log.toNode ? log.toNode.name : 'N/A');
                    const eventType = (log.event_type || '').toUpperCase();
                    const status = (log.status || '').toUpperCase();
                    const downtime = (log.downtime_ms !== null && log.downtime_ms !== undefined) ? `${log.downtime_ms}ms` : '-';
                    const createdAt = log.created_at ? new Date(log.created_at).toISOString().replace('T', ' ').substring(0, 19) : '';

                    let badgeColor = 'bg-slate-100 text-slate-700';
                    if (log.event_type === 'failover') badgeColor = 'bg-rose-50 text-rose-700 border border-rose-200';
                    else if (log.event_type === 'recovery') badgeColor = 'bg-blue-50 text-blue-700 border border-blue-200';
                    else if (log.event_type === 'pause') badgeColor = 'bg-purple-50 text-purple-700 border border-purple-200';
                    else if (log.event_type === 'resume') badgeColor = 'bg-emerald-50 text-emerald-700 border border-emerald-200';

                    let statusColor = 'bg-amber-50 text-amber-700';
                    if (log.status === 'completed') statusColor = 'bg-emerald-50 text-emerald-700';
                    else if (log.status === 'failed') statusColor = 'bg-rose-50 text-rose-700';

                    return `
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-6 text-slate-600">${createdAt}</td>
                            <td class="py-3.5 px-6">
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold ${badgeColor}">
                                    ${eventType}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 font-semibold text-slate-700">${fromName}</td>
                            <td class="py-3.5 px-6 font-semibold text-slate-700">${toName}</td>
                            <td class="py-3.5 px-6 font-sans text-slate-600">${log.reason || ''}</td>
                            <td class="py-3.5 px-6 text-slate-600">${downtime}</td>
                            <td class="py-3.5 px-6 text-right">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold ${statusColor}">
                                    ${status}
                                </span>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
        } catch (e) {
            console.debug('Logs poll error:', e);
        }
    }

    // Poll health every 5 seconds & logs every 10 seconds
    setInterval(pollNodeHealth, 5000);
    setInterval(pollFailoverLogs, 10000);
});
</script>
@endsection
