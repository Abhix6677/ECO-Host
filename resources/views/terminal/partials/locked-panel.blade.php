{{-- Terminal locked panel -- shown on the Terminal page when the signed-in
     user has no active plan (and is not admin). The terminal itself stays
     blocked; this panel is the upgrade path, NOT a redirect. --}}
<div class="bg-[#0f141c] border border-slate-800 rounded-2xl shadow-xl overflow-hidden">
    <div class="bg-[#171d28] border-b border-slate-800/80 px-4 py-2.5 flex items-center justify-between">
        <div class="flex items-center space-x-2">
            <span class="w-3 h-3 rounded-full bg-rose-500/80 inline-block"></span>
            <span class="w-3 h-3 rounded-full bg-amber-500/80 inline-block"></span>
            <span class="w-3 h-3 rounded-full bg-emerald-500/80 inline-block"></span>
            <span class="text-xs font-mono text-slate-400 font-semibold ml-2">ecohost-cluster: locked</span>
        </div>
        <span class="px-2 py-0.5 rounded border text-[11px] font-bold uppercase tracking-wider bg-slate-800 text-slate-300 border-slate-700">Locked</span>
    </div>
    <div class="p-6 sm:p-8 text-center">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-indigo-300">
            <i data-lucide="lock" class="w-6 h-6"></i>
        </div>
        <h3 class="mt-4 text-lg font-black text-white tracking-tight">Terminal is locked</h3>
        <p class="mt-2 text-sm text-slate-400 max-w-md mx-auto">
            The web terminal unlocks with any active hosting plan. Choose a plan
            from the panel beside this terminal — your terminal, deployments and
            hosting unlock as soon as your payment is confirmed.
        </p>
        <div class="mt-5 flex flex-col sm:flex-row items-center justify-center gap-2">
            <a href="#terminal-upgrade-plans"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition shadow-sm">
                <span>Choose a plan</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
            <a href="{{ route('billing.services') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition border border-slate-700">
                <span>View my services</span>
            </a>
        </div>
        <div class="mt-6 mx-auto max-w-lg rounded-xl bg-black/40 border border-slate-800 px-4 py-3 text-left font-mono text-xs text-slate-500">
            <p><span class="text-emerald-400 font-bold">$</span> ecohost deploy --source=website.zip</p>
            <p class="mt-1 text-slate-600"># Unlock the terminal to run deploys, manage files and use the cluster.</p>
        </div>
    </div>
</div>
