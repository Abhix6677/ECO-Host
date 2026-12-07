{{-- Plans & options rail for the Terminal page.
     Shown to every signed-in user on this page. Upgrade cards list ONLY the
     plans the user does not already hold (the controller excludes owned
     slugs). Admins see a full-access note instead of upgrades. --}}
<aside class="space-y-4" id="terminal-upgrade-plans">
    {{-- Your plan --}}
    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 eh-card-shadow">
        <div class="flex items-center space-x-2">
            <i data-lucide="badge-check" class="w-4 h-4 text-[var(--eh-primary)]"></i>
            <h3 class="text-sm font-black text-[var(--eh-ink)] tracking-tight">Your plan</h3>
        </div>
        @if($isAdmin ?? false)
            <p class="mt-2 text-xs text-[var(--eh-text-muted)] font-medium">
                Admin — full access to the terminal, deploys and every plan feature. No upgrade needed.
            </p>
        @elseif(isset($activeOrder) && $activeOrder)
            <p class="mt-2 text-sm font-bold text-[var(--eh-ink)]">{{ $currentPlan['name'] ?? $activeOrder->plan_name }}</p>
            <p class="text-xs text-[var(--eh-text-muted)] font-medium mt-0.5">
                ₹{{ number_format($activeOrder->amount) }}/mo
                @if($activeOrder->ends_at)
                    · active until {{ $activeOrder->ends_at->format('d M Y') }}
                @endif
            </p>
            <a href="{{ route('billing.services') }}" class="mt-3 inline-flex items-center space-x-1.5 text-xs font-bold text-[var(--eh-primary)] hover:text-[var(--eh-primary-dark)]">
                <span>Manage my plan</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        @else
            <p class="mt-2 text-xs text-[var(--eh-text-muted)] font-medium">
                No active plan yet. The terminal, deploys and hosting unlock with any plan below.
            </p>
        @endif
    </div>

    {{-- Upgrade options (only plans not already held) --}}
    @if(!($isAdmin ?? false) && !empty($upgradeGroups ?? []))
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 eh-card-shadow">
            <div class="flex items-center space-x-2">
                <i data-lucide="arrow-up-circle" class="w-4 h-4 text-emerald-600"></i>
                <h3 class="text-sm font-black text-[var(--eh-ink)] tracking-tight">Upgrade your plan</h3>
            </div>
            <p class="mt-1 text-[11px] text-[var(--eh-text-muted)] font-medium">
                Only plans you don't already have are shown. Buying any plan unlocks the terminal.
            </p>

            @foreach($upgradeGroups as $group)
                <p class="mt-4 mb-2 text-[11px] font-black uppercase tracking-wider text-[var(--eh-text-subtle)]">{{ $group['name'] }}</p>
                <div class="space-y-2">
                    @foreach($group['plans'] as $plan)
                        <div class="border border-[var(--eh-card-border)] rounded-xl p-3 hover:border-[var(--eh-primary-3)] transition">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-bold text-[var(--eh-ink)]">{{ $plan['name'] }}</p>
                                    <p class="text-[11px] text-[var(--eh-text-muted)] font-medium">{{ $plan['tagline'] }}</p>
                                </div>
                                <p class="text-sm font-black text-[var(--eh-ink)] whitespace-nowrap">₹{{ number_format($plan['price']) }}<span class="text-[11px] font-semibold text-[var(--eh-text-muted)]">/mo</span></p>
                            </div>
                            <ul class="mt-2 space-y-1">
                                @foreach(array_slice($plan['features'] ?? [], 0, 4) as $feature)
                                    <li class="flex items-start space-x-1.5 text-[11px] text-slate-600 font-medium">
                                        <i data-lucide="check" class="w-3 h-3 text-emerald-500 shrink-0 mt-0.5"></i>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-2 text-[11px] font-semibold text-indigo-700 bg-indigo-50 border border-indigo-100 rounded-lg px-2 py-1">
                                <i data-lucide="terminal" class="w-3 h-3 inline-block"></i>
                                {{ $plan['terminal_note'] }}
                            </p>
                            <a href="{{ route('checkout.show', $plan['slug']) }}"
                               class="mt-2.5 flex items-center justify-center space-x-1.5 w-full px-3 py-2 rounded-xl bg-[var(--eh-primary)] hover:bg-[var(--eh-primary-dark)] text-white text-xs font-bold transition">
                                <span>Upgrade to {{ $plan['name'] }}</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endforeach

            <a href="{{ url('/#pricing') }}" class="mt-3 inline-flex items-center space-x-1.5 text-xs font-bold text-[var(--eh-primary)] hover:text-[var(--eh-primary-dark)]">
                <span>Compare all plans</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        {{-- What each upgrade plan includes (compact comparison) --}}
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 eh-card-shadow">
            <div class="flex items-center space-x-2">
                <i data-lucide="scale" class="w-4 h-4 text-[var(--eh-primary)]"></i>
                <h3 class="text-sm font-black text-[var(--eh-ink)] tracking-tight">Compare upgrade plans</h3>
            </div>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-[11px]">
                    <thead>
                        <tr class="text-[var(--eh-text-subtle)] font-bold border-b border-[var(--eh-rule)]">
                            <th class="py-1.5 pr-2 font-bold">Plan</th>
                            <th class="py-1.5 pr-2 font-bold">Websites</th>
                            <th class="py-1.5 pr-2 font-bold">Storage</th>
                            <th class="py-1.5 font-bold">Terminal</th>
                        </tr>
                    </thead>
                    <tbody class="text-slate-600 font-medium">
                        @foreach($upgradeGroups as $group)
                            @foreach($group['plans'] as $plan)
                                <tr class="border-b border-slate-100 last:border-0">
                                    <td class="py-1.5 pr-2 font-bold text-[var(--eh-ink)] whitespace-nowrap">{{ $plan['name'] }} <span class="text-[var(--eh-text-subtle)] font-semibold">₹{{ number_format($plan['price']) }}/mo</span></td>
                                    <td class="py-1.5 pr-2">{{ $plan['compare']['websites'] }}</td>
                                    <td class="py-1.5 pr-2">{{ $plan['compare']['storage'] }}</td>
                                    <td class="py-1.5">{{ $plan['compare']['terminal'] }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-[11px] text-[var(--eh-text-muted)] font-medium">
                Every plan includes free SSL, 1-click ZIP deployment and daily backups. Terminal access unlocks with any active plan.
            </p>
        </div>
    @endif

    {{-- Quick options --}}
    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 eh-card-shadow">
        <div class="flex items-center space-x-2">
            <i data-lucide="layout-grid" class="w-4 h-4 text-[var(--eh-primary)]"></i>
            <h3 class="text-sm font-black text-[var(--eh-ink)] tracking-tight">Options</h3>
        </div>
        <nav class="mt-2 space-y-1 text-xs sm:text-sm font-semibold">
            <a href="{{ route('websites.index') }}" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)] transition">
                <i data-lucide="globe" class="w-4 h-4 shrink-0"></i><span>My Websites</span>
            </a>
            <a href="{{ route('deployments.index') }}" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)] transition">
                <i data-lucide="rocket" class="w-4 h-4 shrink-0"></i><span>Deployments</span>
            </a>
            <a href="{{ route('billing.services') }}" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)] transition">
                <i data-lucide="credit-card" class="w-4 h-4 shrink-0"></i><span>My Services &amp; Billing</span>
            </a>
            <a href="{{ route('support.tickets.index') }}" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:text-[var(--eh-primary)] hover:bg-[var(--eh-surface)] transition">
                <i data-lucide="life-buoy" class="w-4 h-4 shrink-0"></i><span>Support</span>
            </a>
        </nav>
    </div>
</aside>
