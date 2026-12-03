{{--
    Real latency tester. Calls GET /api/latency and displays the measured
    values it returns — the time to compute live cluster metrics, the time
    for a real round trip to this app's own /up endpoint, and a timed
    probe of each cluster node. No random numbers are generated here or
    in the endpoint; a probe that does not answer shows as unavailable.
--}}
<div x-data="{
    latency: null,
    latencyLoading: false,
    latencyError: null,
    async runLatencyTest() {
        this.latencyLoading = true;
        this.latencyError = null;
        try {
            const response = await fetch('/api/latency', { headers: { 'Accept': 'application/json' } });
            if (!response.ok) throw new Error('Request failed with status ' + response.status);
            this.latency = await response.json();
        } catch (e) {
            this.latencyError = 'Could not measure latency right now. Please try again.';
            this.latency = null;
        } finally {
            this.latencyLoading = false;
        }
    }
}" class="pt-2">
    <button @click="runLatencyTest()"
            :disabled="latencyLoading"
            class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-[var(--eh-primary)] text-white text-xs font-bold transition shadow-md disabled:opacity-60">
        <i data-lucide="radio" class="w-4 h-4 text-emerald-400" :class="latencyLoading ? 'animate-spin' : ''"></i>
        <span x-text="latencyLoading ? 'Measuring…' : 'Test Live Server Latency'"></span>
    </button>

    <p class="text-xs text-[var(--eh-text-muted)] mt-3" x-show="latencyError" x-text="latencyError"></p>

    <div x-show="latency" x-cloak class="mt-5 max-w-3xl mx-auto text-left">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] p-4">
                <p class="text-[11px] font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider">App response</p>
                <p class="font-mono text-lg font-bold text-[var(--eh-ink)] mt-1"><span x-text="latency.app_ms"></span> ms</p>
                <p class="text-xs text-[var(--eh-text-muted)] mt-0.5">Measured time to compute live cluster metrics.</p>
            </div>
            <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] p-4">
                <p class="text-[11px] font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider">Health endpoint (/up)</p>
                <p class="font-mono text-lg font-bold text-[var(--eh-ink)] mt-1">
                    <template x-if="latency.up_ms !== null"><span x-text="latency.up_ms + ' ms'"></span></template>
                    <template x-if="latency.up_ms === null"><span>Unavailable</span></template>
                </p>
                <p class="text-xs text-[var(--eh-text-muted)] mt-0.5">Measured round trip to this app's own health endpoint.</p>
            </div>
        </div>

        <div class="mt-3 bg-white rounded-2xl border border-[var(--eh-card-border)] p-4">
            <p class="text-[11px] font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider mb-2">
                Cluster nodes (<span x-text="latency.active_nodes"></span> active of <span x-text="latency.total_nodes"></span>)
            </p>
            <template x-if="!latency.nodes || latency.nodes.length === 0">
                <p class="text-sm text-[var(--eh-text-muted)]">No nodes registered yet.</p>
            </template>
            <ul class="divide-y divide-slate-100">
                <template x-for="node in latency.nodes" :key="node.id">
                    <li class="py-2 flex items-center justify-between gap-3">
                        <span class="text-sm font-semibold text-[var(--eh-ink)]" x-text="node.name"></span>
                        <span class="font-mono text-sm font-bold" :class="node.probe_ms !== null ? 'text-emerald-700' : 'text-rose-600'">
                            <template x-if="node.probe_ms !== null"><span x-text="node.probe_ms + ' ms'"></span></template>
                            <template x-if="node.probe_ms === null"><span>Unreachable</span></template>
                        </span>
                    </li>
                </template>
            </ul>
            <p class="text-[11px] text-[var(--eh-text-subtle)] mt-2">Measured just now — run the test again for a fresh reading.</p>
        </div>
    </div>
</div>
