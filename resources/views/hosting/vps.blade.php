<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VPS Hosting from ₹449/mo — EcoHost</title>
    <meta name="description" content="KVM virtual servers in Mumbai with dedicated CPU slices, full root access and low-latency access across India. VPS from ₹449/mo.">

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    {{-- Frontend assets bundled locally via Vite (Tailwind v4, Alpine.js, Lucide) — no CDNs. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --eh-ground: #FFFFFF;
            --eh-surface: #EEF2FF;
            --eh-card: #FFFFFF;
            --eh-card-border: #E6E8F4;
            --eh-rule: #E4E6F2;
            --eh-ink: #1E1B4B;
            --eh-text: #1B1B30;
            --eh-text-muted: #5A5B77;
            --eh-text-subtle: #6A6B85;
            --eh-primary: #4F46E5;
            --eh-primary-2: #6366F1;
            --eh-primary-3: #818CF8;
            --eh-primary-dark: #4338CA;
            --eh-mint: #10B981;
            --eh-star: #F59E0B;
        }
        .eh-gradient-text {
            background: linear-gradient(92deg, var(--eh-primary) 0%, var(--eh-primary-2) 58%, var(--eh-primary-3) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .eh-glow-button { box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.35); }
        .eh-card-shadow { box-shadow: 0 10px 30px -5px rgba(30, 27, 75, 0.06), 0 4px 6px -2px rgba(30, 27, 75, 0.02); }
        .eh-card-hover { transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1); }
        .eh-card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -10px rgba(79, 70, 229, 0.12), 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            border-color: rgba(99, 102, 241, 0.4);
        }
    </style>
</head>
<body class="bg-[var(--eh-ground)] text-[var(--eh-text)] antialiased font-sans selection:bg-indigo-500 selection:text-white"
      x-data="{ mobileMenuOpen: false }">

    {{-- Header --}}
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16">
            <a href="{{ url('/') }}" class="flex items-center space-x-2.5">
                <span class="w-9 h-9 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center overflow-hidden">
                    <img src="{{ asset('favicon.svg') }}" alt="EcoHost Logo" class="w-full h-full object-contain">
                </span>
                <span class="font-heading font-black text-lg text-[var(--eh-ink)] tracking-tight">EcoHost</span>
            </a>
            <nav class="hidden md:flex items-center space-x-7 text-sm font-semibold text-slate-600">
                <a href="{{ route('hosting.shared') }}" class="text-[var(--eh-primary)]">Shared</a>
                <a href="{{ route('hosting.business') }}" class="hover:text-[var(--eh-primary)] transition">Business</a>
                <a href="{{ route('hosting.cloud') }}" class="hover:text-[var(--eh-primary)] transition">Cloud</a>
                <a href="{{ route('hosting.vps') }}" class="hover:text-[var(--eh-primary)] transition">VPS</a>
                <a href="{{ route('hosting.enterprise') }}" class="hover:text-[var(--eh-primary)] transition">Enterprise</a>
                <a href="{{ route('hosting.reseller') }}" class="hover:text-[var(--eh-primary)] transition">Reseller</a>
                <a href=\"{{ route('hosting.dedicated') }}\" class=\"hover:text-[var(--eh-primary)] transition\">Dedicated</a>
            </nav>
            <div class="flex items-center space-x-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-[var(--eh-primary)] hover:bg-[var(--eh-primary-dark)] text-white font-bold text-sm rounded-xl shadow-sm transition">Console</a>
                @else
                    <a href="{{ route('login') }}" class="hidden sm:block text-sm font-semibold text-slate-700 hover:text-[var(--eh-primary)] px-2 py-1.5 transition">Sign In</a>
                    <a href="{{ route('register') }}" class="px-4 py-2 bg-[var(--eh-primary)] hover:bg-[var(--eh-primary-dark)] text-white font-bold text-sm rounded-xl shadow-sm transition">Get Started</a>
                @endauth
                <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden p-2 text-slate-600 hover:text-[var(--eh-primary)] rounded-lg">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
            </div>
        </div>
        <div x-show="mobileMenuOpen" class="md:hidden bg-white border-b border-slate-100 px-5 pt-3 pb-6 space-y-3 shadow-xl">
            <a href="{{ route('hosting.shared') }}" @click="mobileMenuOpen = false" class="block py-2 text-sm font-semibold text-[var(--eh-primary)] border-b border-slate-50">Shared Hosting</a>
            <a href="{{ route('hosting.business') }}" @click="mobileMenuOpen = false" class="block py-2 text-sm font-semibold text-slate-700 border-b border-slate-50">Business Hosting</a>
            <a href="{{ route('hosting.cloud') }}" @click="mobileMenuOpen = false" class="block py-2 text-sm font-semibold text-slate-700 border-b border-slate-50">Cloud Hosting</a>
            <a href="{{ route('hosting.vps') }}" @click="mobileMenuOpen = false" class="block py-2 text-sm font-semibold text-slate-700 border-b border-slate-50">VPS Hosting</a>
            <a href="{{ route('hosting.enterprise') }}" @click="mobileMenuOpen = false" class="block py-2 text-sm font-semibold text-slate-700 border-b border-slate-50">Enterprise Hosting</a>
            <a href=\"{{ route('hosting.reseller') }}\" @click=\"mobileMenuOpen = false\" class=\"block py-2 text-sm font-semibold text-slate-700 border-b border-slate-50\">Reseller Hosting</a>
            <a href=\"{{ route('hosting.dedicated') }}\" @click=\"mobileMenuOpen = false\" class=\"block py-2 text-sm font-semibold text-slate-700\">Dedicated Servers</a>
        </div>
    </header>

    <main>
        {{-- Hero --}}
        <section class="relative overflow-hidden bg-[var(--eh-surface)] pt-14 pb-16 md:pt-20 md:pb-24">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
                <span class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50/70 px-3.5 py-1.5 text-xs font-bold text-[var(--eh-primary)] shadow-sm">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-70"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                    </span>
                    <span>VPS Hosting · KVM · Mumbai · Full Root Access</span>
                </span>
                <h1 class="font-heading text-4xl sm:text-5xl font-black text-[var(--eh-ink)] tracking-tight mt-6">
                    A virtual server <span class="eh-gradient-text">that is actually yours</span>
                </h1>
                <p class="text-[var(--eh-text-muted)] text-base sm:text-lg max-w-2xl mx-auto mt-4">{{ $product['description'] }}</p>
                <div class="flex flex-wrap items-center justify-center gap-2 mt-6">
                    @foreach ($product['hero_points'] as $point)
                        <span class="inline-flex items-center gap-1.5 bg-white border border-[var(--eh-card-border)] rounded-full px-3 py-1.5 text-xs font-bold text-[var(--eh-text)] shadow-sm">
                            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500 stroke-[3]"></i>{{ $point }}
                        </span>
                    @endforeach
                </div>
                <p class="text-sm font-semibold text-[var(--eh-text-muted)] mt-6">VPS hosting from <strong class="text-[var(--eh-ink)]">₹449/mo</strong> · Full root access · 7-day money-back guarantee</p>
            </div>
        </section>

        {{-- Plans --}}
        <section id="plans" class="py-16 lg:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <h2 class="font-heading text-3xl sm:text-4xl font-black text-[var(--eh-ink)] tracking-tight">Pick your VPS</h2>
                    <p class="text-[var(--eh-text-muted)] mt-3">Five KVM sizes in Mumbai, yours alone — pick the size that fits your workload.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-stretch">
                    @foreach ($plans as $plan)
                        <div class="bg-white rounded-3xl p-8 border {{ $plan['popular'] ? 'border-2 border-[var(--eh-primary)] relative lg:-translate-y-3' : 'border-[var(--eh-card-border)]' }} eh-card-shadow eh-card-hover flex flex-col justify-between">
                            @if ($plan['popular'])
                                <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] text-white text-xs font-black uppercase tracking-wider px-4 py-1 rounded-full shadow-lg whitespace-nowrap">Most Popular Choice</div>
                            @endif
                            <div>
                                <div class="flex items-center justify-between mb-4 {{ $plan['popular'] ? 'mt-2' : '' }}">
                                    <h3 class="font-heading font-extrabold text-2xl text-[var(--eh-ink)]">{{ $plan['name'] }}</h3>
                                    <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">{{ $product['name'] }}</span>
                                </div>
                                <p class="text-sm text-[var(--eh-text-muted)] mb-6">{{ $plan['tagline'] }}</p>
                                <div class="mb-6">
                                    <div class="flex items-baseline space-x-1">
                                        <span class="font-heading text-5xl font-black text-[var(--eh-ink)]">₹{{ $plan['price'] }}</span>
                                        <span class="text-sm font-semibold text-[var(--eh-text-muted)]">/mo</span>
                                    </div>
                                    @if ($plan['renewal_price'])
                                        <p class="text-xs text-[var(--eh-text-subtle)] mt-2">billed monthly · renews at ₹{{ $plan['renewal_price'] }}/mo · cancel anytime</p>
                                    @else
                                        <p class="text-xs text-[var(--eh-text-subtle)] mt-2">billed monthly · cancel anytime</p>
                                    @endif
                                </div>
                                <a href="{{ route('checkout.show', $plan['slug']) }}"
                                   class="w-full py-3.5 px-4 {{ $plan['popular'] ? 'bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] text-white font-extrabold shadow-lg shadow-indigo-600/30' : 'bg-slate-900 text-white font-bold' }} hover:bg-[var(--eh-primary)] rounded-xl text-sm transition-all text-center block shadow-sm">
                                    Get started
                                </a>
                                <ul class="space-y-3.5 text-sm text-[var(--eh-text)] font-medium mt-8 border-t border-[var(--eh-rule)] pt-6">
                                    @foreach ($plan['features'] as $feature)
                                        <li class="flex items-start space-x-3">
                                            <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3] mt-0.5"></i>
                                            <span>{{ $feature }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="mt-6 pt-4 border-t border-[var(--eh-rule)] text-center text-xs text-[var(--eh-text-subtle)]">7-day money-back guarantee</div>
                        </div>
                    @endforeach
                </div>

                <p class="text-center text-xs text-[var(--eh-text-muted)] mt-12 font-medium">Prices exclude applicable taxes. 7-day money-back guarantee on all hosting purchases.</p>
                <p class="text-center text-sm text-[var(--eh-text-muted)] mt-4">Need something bigger than VPS Ultra? <a href="mailto:support@ecohost.in" class="font-bold text-[var(--eh-primary)] hover:underline">Talk to sales</a> — we will size a server for your workload.</p>
            </div>
        </section>

        {{-- Why VPS on EcoHost --}}
        <section class="py-16 bg-[var(--eh-ground)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white rounded-3xl p-7 border border-[var(--eh-card-border)] eh-card-shadow">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center mb-5"><i data-lucide="cpu" class="w-6 h-6"></i></div>
                        <h3 class="font-heading font-extrabold text-lg text-[var(--eh-ink)] mb-2">Dedicated CPU slices</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">Your CPU is yours. No noisy neighbours, no throttling because someone else's site went viral — the slice you pay for is the slice you get.</p>
                    </div>
                    <div class="bg-white rounded-3xl p-7 border border-[var(--eh-card-border)] eh-card-shadow">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center mb-5"><i data-lucide="terminal" class="w-6 h-6"></i></div>
                        <h3 class="font-heading font-extrabold text-lg text-[var(--eh-ink)] mb-2">Full root access</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">SSH and the web terminal give you complete control: install any stack, run any service, tune the server exactly how your app needs it.</p>
                    </div>
                    <div class="bg-white rounded-3xl p-7 border border-[var(--eh-card-border)] eh-card-shadow">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center mb-5"><i data-lucide="zap" class="w-6 h-6"></i></div>
                        <h3 class="font-heading font-extrabold text-lg text-[var(--eh-ink)] mb-2">Low latency across India</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">Hosted in Mumbai on Enterprise NVMe, so your server answers Indian visitors fast. Measure the live latency anytime from the Network section on the homepage.</p>
                    </div>

                </div>
            </div>
        </section>

        {{-- FAQ --}}
        <section id="faq" class="py-16 lg:py-20 bg-[var(--eh-ground)]">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="font-heading text-3xl font-black text-[var(--eh-ink)] tracking-tight text-center mb-10">VPS hosting, answered</h2>
                <div class="space-y-3">
                    @foreach ($product['faqs'] as $faq)
                        <details class="bg-white border border-[var(--eh-card-border)] rounded-2xl px-5 py-4 eh-card-shadow group">
                            <summary class="font-bold text-sm sm:text-base text-[var(--eh-ink)] cursor-pointer list-none flex items-center justify-between gap-4">
                                <span>{{ $faq['q'] }}</span>
                                <i data-lucide="chevron-down" class="w-4 h-4 shrink-0 text-[var(--eh-text-subtle)] group-open:rotate-180 transition"></i>
                            </summary>
                            <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed mt-3">{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Final CTA --}}
        <section class="py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rounded-3xl bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] px-6 py-12 sm:px-12 text-center text-white eh-card-shadow">
                    <h2 class="font-heading text-3xl sm:text-4xl font-black tracking-tight">Get a server that answers to you</h2>
                    <p class="text-indigo-100 mt-3 max-w-xl mx-auto">Start with VPS from ₹449/month. No setup fees, free migration, 7-day money-back guarantee.</p>
                    <a href="#plans" class="inline-block mt-7 px-7 py-3.5 bg-white text-[var(--eh-primary)] font-extrabold text-sm rounded-xl shadow-lg transition transform active:scale-95">See VPS from ₹449/mo</a>
                </div>
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="border-t border-slate-100 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-[var(--eh-text-muted)]">
            <a href="{{ url('/') }}" class="flex items-center space-x-2">
                <span class="w-7 h-7 rounded-lg bg-indigo-50 border border-indigo-100 flex items-center justify-center overflow-hidden">
                    <img src="{{ asset('favicon.svg') }}" alt="EcoHost Logo" class="w-full h-full object-contain">
                </span>
                <span class="font-heading font-black text-[var(--eh-ink)]">EcoHost</span>
            </a>
            <p class="text-xs">Fast, affordable &amp; reliable web hosting in India · Prices exclude applicable taxes · 7-day money-back guarantee</p>
            <a href="mailto:support@ecohost.in" class="text-xs font-bold text-[var(--eh-primary)] hover:underline">support@ecohost.in</a>
        </div>
    </footer>
</body>
</html>
