{{--
    Hosting-range tabs (Shared / Business / Cloud / VPS / Enterprise /
    Reseller / Dedicated). Each tab links to its real product page under
    /hosting/* (built by W2). Prices are shown only where the homepage
    already publishes them (Shared / Business from ₹39, VPS from ₹449,
    Enterprise from ₹149, Reseller from ₹875, Dedicated from ₹4,999)
    and are rendered through App\Support\Currency so the currency
    selector converts them.
--}}
<section class="py-20 lg:py-28 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" x-data="{ rangeTab: 'shared' }">
        <div class="text-center max-w-3xl mx-auto space-y-4 mb-12">
            <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-indigo-50 px-3.5 py-1.5 rounded-full border border-indigo-100">
                Hosting Range
            </span>
            <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">
                Hosting for <span class="eh-gradient-text">every stage</span>
            </h2>
            <p class="text-[var(--eh-text-muted)] text-base sm:text-lg">
                From a first personal site to a business that needs its own room to grow — pick a range and see the plans.
            </p>
        </div>

        {{-- Tab buttons --}}
        <div class="flex flex-wrap items-center justify-center gap-2 mb-10" role="tablist" aria-label="Hosting ranges">
            @php
                $ranges = [
                    ['slug' => 'shared', 'label' => 'Shared'],
                    ['slug' => 'business', 'label' => 'Business'],
                    ['slug' => 'cloud', 'label' => 'Cloud'],
                    ['slug' => 'vps', 'label' => 'VPS'],
                    ['slug' => 'enterprise', 'label' => 'Enterprise'],
                    ['slug' => 'reseller', 'label' => 'Reseller'],
                    ['slug' => 'dedicated', 'label' => 'Dedicated'],
                ];
            @endphp
            @foreach ($ranges as $range)
                <button type="button" role="tab"
                        @click="rangeTab = '{{ $range['slug'] }}'"
                        :class="rangeTab === '{{ $range['slug'] }}' ? 'bg-[var(--eh-primary)] text-white shadow-md shadow-indigo-500/25' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="px-4 sm:px-5 py-2.5 rounded-xl text-sm font-bold transition">
                    {{ $range['label'] }}
                </button>
            @endforeach
        </div>

        {{-- Shared --}}
        <div x-show="rangeTab === 'shared'" x-cloak class="max-w-3xl mx-auto text-center">
            <h3 class="font-heading text-2xl font-extrabold text-[var(--eh-ink)]">Shared Hosting</h3>
            <p class="text-[var(--eh-text-muted)] mt-2 leading-relaxed">Fast NVMe hosting for personal websites, portfolios, and blogs — with free automatic SSL and 1-click ZIP deployment.</p>
            <p class="font-heading text-xl font-black text-[var(--eh-ink)] mt-4">from {{ \App\Support\Currency::formatMonthly(39) }}</p>
            <a href="/hosting/shared" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 bg-slate-900 hover:bg-[var(--eh-primary)] text-white font-bold text-sm rounded-xl transition">View Shared plans <span>→</span></a>
        </div>

        {{-- Business --}}
        <div x-show="rangeTab === 'business'" x-cloak class="max-w-3xl mx-auto text-center">
            <h3 class="font-heading text-2xl font-extrabold text-[var(--eh-ink)]">Business Hosting</h3>
            <p class="text-[var(--eh-text-muted)] mt-2 leading-relaxed">More room and more resources for small business sites — weekly automated backups, free SSL, and the deploy engine included.</p>
            <p class="font-heading text-xl font-black text-[var(--eh-ink)] mt-4">from {{ \App\Support\Currency::formatMonthly(39) }}</p>
            <a href="/hosting/business" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 bg-slate-900 hover:bg-[var(--eh-primary)] text-white font-bold text-sm rounded-xl transition">View Business plans <span>→</span></a>
        </div>

        {{-- Cloud --}}
        <div x-show="rangeTab === 'cloud'" x-cloak class="max-w-3xl mx-auto text-center">
            <h3 class="font-heading text-2xl font-extrabold text-[var(--eh-ink)]">Cloud Hosting</h3>
            <p class="text-[var(--eh-text-muted)] mt-2 leading-relaxed">Cloud hosting that scales with your traffic, running on the EcoHost cluster with automatic failover between nodes.</p>
            <p class="font-heading text-xl font-black text-[var(--eh-ink)] mt-4">Flexible cloud plans</p>
            <a href="/hosting/cloud" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 bg-slate-900 hover:bg-[var(--eh-primary)] text-white font-bold text-sm rounded-xl transition">View Cloud plans <span>→</span></a>
        </div>

        {{-- VPS --}}
        <div x-show="rangeTab === 'vps'" x-cloak class="max-w-3xl mx-auto text-center">
            <h3 class="font-heading text-2xl font-extrabold text-[var(--eh-ink)]">VPS Hosting</h3>
            <p class="text-[var(--eh-text-muted)] mt-2 leading-relaxed">KVM virtual servers in Mumbai with dedicated CPU slices, full root access, and low-latency access across India.</p>
            <p class="font-heading text-xl font-black text-[var(--eh-ink)] mt-4">from {{ \App\Support\Currency::formatMonthly(449) }}</p>
            <a href="/hosting/vps" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 bg-slate-900 hover:bg-[var(--eh-primary)] text-white font-bold text-sm rounded-xl transition">View VPS plans <span>→</span></a>
        </div>

        {{-- Enterprise --}}
        <div x-show="rangeTab === 'enterprise'" x-cloak class="max-w-3xl mx-auto text-center">
            <h3 class="font-heading text-2xl font-extrabold text-[var(--eh-ink)]">Enterprise Hosting</h3>
            <p class="text-[var(--eh-text-muted)] mt-2 leading-relaxed">Dedicated capacity on the EcoHost cluster for high-traffic sites and teams — with failover, a web terminal, and priority support handling.</p>
            <p class="font-heading text-xl font-black text-[var(--eh-ink)] mt-4">from {{ \App\Support\Currency::formatMonthly(149) }}</p>
            <a href="/hosting/enterprise" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 bg-slate-900 hover:bg-[var(--eh-primary)] text-white font-bold text-sm rounded-xl transition">View Enterprise plans <span>→</span></a>
        </div>

        {{-- Reseller --}}
        <div x-show="rangeTab === 'reseller'" x-cloak class="max-w-3xl mx-auto text-center">
            <h3 class="font-heading text-2xl font-extrabold text-[var(--eh-ink)]">Reseller Hosting</h3>
            <p class="text-[var(--eh-text-muted)] mt-2 leading-relaxed">Host your own customers' websites on EcoHost — one dashboard, separate sites, and the same ZIP deploy engine for each one.</p>
            <p class="font-heading text-xl font-black text-[var(--eh-ink)] mt-4">from {{ \App\Support\Currency::formatMonthly(875) }}</p>
            <a href="/hosting/reseller" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 bg-slate-900 hover:bg-[var(--eh-primary)] text-white font-bold text-sm rounded-xl transition">View Reseller plans <span>→</span></a>
        </div>

        {{-- Dedicated --}}
        <div x-show="rangeTab === 'dedicated'" x-cloak class="max-w-3xl mx-auto text-center">
            <h3 class="font-heading text-2xl font-extrabold text-[var(--eh-ink)]">Dedicated Servers</h3>
            <p class="text-[var(--eh-text-muted)] mt-2 leading-relaxed">A whole physical machine, yours alone — dedicated CPU, RAM and NVMe storage with full root access and no neighbours.</p>
            <p class="font-heading text-xl font-black text-[var(--eh-ink)] mt-4">from {{ \App\Support\Currency::formatMonthly(4999) }}</p>
            <a href="/hosting/dedicated" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 bg-slate-900 hover:bg-[var(--eh-primary)] text-white font-bold text-sm rounded-xl transition">View Dedicated servers <span>→</span></a>
        </div>
    </div>
</section>
