<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EcoHost — Fast, Affordable &amp; Reliable Web Hosting in India from ₹39/mo</title>
    <meta name="description" content="Deploy and host your static websites in seconds. High-speed NVMe storage, 1-click ZIP deployment engine, automated Cloudflare Tunnels, free SSL, and 99.9% uptime SLA.">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Google Fonts: Plus Jakarta Sans, Outfit & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        heading: ['Outfit', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        eh: {
                            ground: '#FFFFFF',
                            surface: '#EEF2FF',
                            card: '#FFFFFF',
                            cardBorder: '#E6E8F4',
                            rule: '#E4E6F2',
                            ink: '#1E1B4B',
                            text: '#1B1B30',
                            textMuted: '#5A5B77',
                            textSubtle: '#6A6B85',
                            primary: '#4F46E5',
                            primary2: '#6366F1',
                            primary3: '#818CF8',
                            primaryDark: '#4338CA',
                            mint: '#10B981',
                            mintBright: '#34D399',
                            star: '#F59E0B',
                        }
                    }
                }
            }
        }
    </script>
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
            --eh-mint-bright: #34D399;
            --eh-star: #F59E0B;
        }

        /* EricHost exact gradient text */
        .eh-gradient-text {
            background: linear-gradient(92deg, var(--eh-primary) 0%, var(--eh-primary-2) 58%, var(--eh-primary-3) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .eh-glow-button {
            box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.35);
        }

        .eh-card-shadow {
            box-shadow: 0 10px 30px -5px rgba(30, 27, 75, 0.06), 0 4px 6px -2px rgba(30, 27, 75, 0.02);
        }

        .eh-card-hover {
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .eh-card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -10px rgba(79, 70, 229, 0.12), 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            border-color: rgba(99, 102, 241, 0.4);
        }

        /* Subtle grid background like EricHost */
        .eh-grid-pattern {
            background-image: linear-gradient(rgba(79, 70, 229, 0.04) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(79, 70, 229, 0.04) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: radial-gradient(ellipse at 50% 0%, #000 40%, transparent 75%);
            -webkit-mask-image: radial-gradient(ellipse at 50% 0%, #000 40%, transparent 75%);
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-[var(--eh-ground)] text-[var(--eh-text)] antialiased font-sans selection:bg-indigo-500 selection:text-white"
      x-data="{
          currency: 'INR',
          billingCycle: 'monthly',
          mobileMenuOpen: false,
          activeTab: 'shared',
          activePingLocation: 'mumbai',
          pingResults: {
              mumbai: 24,
              singapore: 48,
              london: 112,
              paris: 124,
              toronto: 168
          },
          isPinging: false,
          runPing() {
              this.isPinging = true;
              setTimeout(() => {
                  this.pingResults.mumbai = Math.floor(Math.random() * 8) + 22;
                  this.pingResults.singapore = Math.floor(Math.random() * 10) + 45;
                  this.pingResults.london = Math.floor(Math.random() * 15) + 105;
                  this.pingResults.paris = Math.floor(Math.random() * 15) + 118;
                  this.pingResults.toronto = Math.floor(Math.random() * 20) + 160;
                  this.isPinging = false;
              }, 600);
          },
          formatPrice(inrPrice) {
              if (this.currency === 'USD') {
                  const usd = (inrPrice / 85).toFixed(2);
                  return '$' + usd;
              }
              return '₹' + inrPrice;
          },
          faqOpen: null,
          toggleFaq(index) {
              this.faqOpen = this.faqOpen === index ? null : index;
          }
      }">

    <!-- Clean, Minimal Sticky Navigation Header -->
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-slate-100 transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-18 sm:h-20 flex items-center justify-between">

            <!-- Brand Logo -->
            <a href="/" class="flex items-center space-x-2.5 group">
                <div class="w-9 h-9 rounded-full overflow-hidden shadow-sm shadow-indigo-500/25 group-hover:scale-105 transition-transform duration-200">
                    <img src="{{ asset('favicon.svg') }}" alt="EcoHost Logo" class="w-full h-full object-contain">
                </div>
                <span class="font-heading font-black text-2xl tracking-tight text-[var(--eh-ink)]">
                    Eco<span class="text-[var(--eh-primary)]">Host</span>
                </span>
            </a>

            <!-- Desktop Nav Links (Direct, uncluttered, no nested cards) -->
            <nav class="hidden md:flex items-center space-x-8 text-sm font-semibold text-slate-600">
                <a href="#pricing" class="hover:text-[var(--eh-primary)] transition">Pricing</a>
                <a href="#network" class="hover:text-[var(--eh-primary)] transition">Network</a>
                <a href="#faq" class="hover:text-[var(--eh-primary)] transition">FAQ</a>
            </nav>

            <!-- Right Controls: Currency + Auth -->
            <div class="flex items-center space-x-3 sm:space-x-4">

                @auth
                    <a href="{{ route('dashboard') }}"
                       class="px-4 py-2 bg-[var(--eh-primary)] hover:bg-[var(--eh-primary-dark)] text-white font-bold text-sm rounded-xl shadow-sm transition flex items-center space-x-1.5">
                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                        <span>Console</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700 hover:text-[var(--eh-primary)] px-2.5 py-1.5 transition">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}"
                       class="px-4 py-2 bg-[var(--eh-primary)] hover:bg-[var(--eh-primary-dark)] text-white font-bold text-sm rounded-xl shadow-sm shadow-indigo-600/20 transition flex items-center space-x-1.5">
                        <span>Get Started</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                @endauth

                <!-- Mobile Menu Button -->
                <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden p-2 text-slate-600 hover:text-[var(--eh-primary)] rounded-lg">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
            </div>
        </div>

        <!-- Clean Mobile Menu Drawer -->
        <div x-show="mobileMenuOpen"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="md:hidden bg-white border-b border-slate-100 px-5 pt-3 pb-6 space-y-3 shadow-xl">
            <a href="#pricing" @click="mobileMenuOpen = false" class="block py-2 text-sm font-semibold text-slate-700 border-b border-slate-50">Plans &amp; Pricing</a>
            <a href="#network" @click="mobileMenuOpen = false" class="block py-2 text-sm font-semibold text-slate-700 border-b border-slate-50">Network Map</a>
            <a href="#faq" @click="mobileMenuOpen = false" class="block py-2 text-sm font-semibold text-slate-700 border-b border-slate-50">FAQ</a>

            <div class="pt-3 flex items-center justify-end">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-[var(--eh-primary)] text-white text-xs font-bold rounded-xl">Dashboard</a>
                @else
                    <div class="flex items-center space-x-2">
                        <a href="{{ route('login') }}" class="px-3 py-1.5 text-xs font-bold text-slate-700">Sign In</a>
                        <a href="{{ route('register') }}" class="px-3 py-1.5 bg-[var(--eh-primary)] text-white text-xs font-bold rounded-xl">Register</a>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <main>

        <!-- SECTION 0: HERO (Directly matching EricHost's structure, badges, typography & live metrics card) -->
        <section class="relative overflow-hidden bg-[var(--eh-surface)] text-[var(--eh-text)] pt-12 pb-20 md:pt-16 md:pb-28">
            <!-- Background Radial Glow & Grid Pattern -->
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[radial-gradient(120%_75%_at_50%_100%,rgb(255_255_255/0.95)_0%,transparent_62%)]"></div>
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-60 eh-grid-pattern"></div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="grid items-center gap-12 lg:gap-14 lg:grid-cols-[1.08fr_0.92fr]">

                    <!-- Left Content Column -->
                    <div class="space-y-6 text-center lg:text-left">

                        <!-- Top Live Status Pill Badge -->
                        <div class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50/70 px-3.5 py-1.5 text-xs font-bold text-[var(--eh-primary)] shadow-sm">
                            <span class="relative flex h-2 w-2">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-70"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                            </span>
                            <span>⚡ Fast NVMe Web &amp; Cloud Hosting from ₹39/mo</span>
                        </div>

                        <!-- Main Headline -->
                        <h1 class="text-4xl sm:text-5xl lg:text-[3.75rem] font-black leading-[1.08] tracking-tight text-[var(--eh-ink)] font-heading">
                            Deploy and host your <br class="hidden sm:inline">
                            <span class="eh-gradient-text">websites in seconds</span>
                        </h1>

                        <!-- Subtitle -->
                        <p class="max-w-xl text-base sm:text-lg leading-relaxed text-[var(--eh-text-muted)] mx-auto lg:mx-0">
                            Fast, reliable cloud hosting built and supported in India. Deploy static sites with 1-click ZIP upload, automatic GitHub branch sync, free SSL, and edge routing.
                        </p>

                        <!-- Key Feature Bullet Points -->
                        <ul class="space-y-2.5 pt-1 text-sm text-slate-700 font-semibold inline-block text-left">
                            <li class="flex items-center gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                    <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                                </span>
                                <span>1-Click ZIP upload &amp; automatic GitHub branch sync</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                    <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                                </span>
                                <span>Enterprise Gen4 NVMe SSD storage (10× faster than SATA)</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                    <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                                </span>
                                <span>Free automatic SSL certificate &amp; 24/7 expert support</span>
                            </li>
                        </ul>

                        <!-- CTA Action Buttons -->
                        <div class="pt-3 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3.5">
                            <a href="#pricing"
                               class="w-full sm:w-auto px-7 py-3.5 bg-[var(--eh-primary)] hover:bg-[var(--eh-primary-dark)] text-white font-extrabold text-sm rounded-xl shadow-md shadow-indigo-600/25 transition text-center flex items-center justify-center gap-2">
                                <span>View Plans &amp; Pricing</span>
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </a>
                            <a href="{{ route('websites.create') }}"
                               class="w-full sm:w-auto px-6 py-3.5 bg-white border border-slate-200 hover:border-[var(--eh-primary)] text-slate-700 hover:text-[var(--eh-primary)] font-bold text-sm rounded-xl shadow-sm transition text-center flex items-center justify-center gap-2">
                                <i data-lucide="upload-cloud" class="w-4 h-4 text-[var(--eh-primary)]"></i>
                                <span>Deploy ZIP Free</span>
                            </a>
                        </div>

                        <!-- Micro Guarantee Line -->
                        <p class="text-xs text-[var(--eh-text-subtle)] font-medium pt-1">
                            Shared hosting from <strong class="text-[var(--eh-ink)] font-bold" x-text="formatPrice(39) + '/mo'">₹39/mo</strong> · No setup fees · Instant activation · 7-day money-back guarantee
                        </p>
                    </div>

                    <!-- Right Column: Interactive Live System Metrics Card -->
                    <div class="relative">
                        <!-- Outer Container -->
                        <div class="relative rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-7 shadow-xl">

                            <!-- Live Telemetry Header -->
                            <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-[var(--eh-primary)]">
                                        <i data-lucide="activity" class="w-5 h-5"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-extrabold text-[var(--eh-ink)]">System Telemetry</h3>
                                        <p class="text-xs text-[var(--eh-text-muted)]">Live Cluster Node Status</p>
                                    </div>
                                </div>

                                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-xs font-bold">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>Mumbai 24 ms · online</span>
                                </div>
                            </div>

                            <!-- Interactive Deployment Terminal Visual -->
                            <div class="rounded-2xl bg-slate-900 border border-slate-800 p-4 text-xs font-mono text-slate-300 space-y-2 shadow-inner">
                                <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-800 pb-2">
                                    <span class="flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                        <span class="ml-2 text-slate-300">ecohost-deploy-agent</span>
                                    </span>
                                    <span class="text-emerald-400 font-bold">● LIVE INGRESS</span>
                                </div>
                                <div class="space-y-1.5 text-[11px] leading-relaxed">
                                    <p class="text-indigo-400">$ ecohost deploy --source=website.zip</p>
                                    <p class="text-slate-400">✔ ZIP parsed (18 assets, 1.4 MB) in <span class="text-amber-300 font-bold">180ms</span></p>
                                    <p class="text-slate-400">✔ Anti-Zip Bomb check: <span class="text-emerald-400 font-bold">PASSED (Clean)</span></p>
                                    <p class="text-slate-400">✔ Edge Node: <span class="text-indigo-300">cocalc-mumbai-primary</span></p>
                                    <p class="text-emerald-400 font-bold">🚀 Public URL: https://mysite.lvh.me (SSL Verified)</p>
                                </div>
                            </div>

                            <!-- Clean 3-Column Stats Row -->
                            <div class="grid grid-cols-3 gap-3 pt-5 mt-5 border-t border-slate-100 text-center">
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Deploy Speed</span>
                                    <span class="text-sm font-extrabold text-[var(--eh-ink)] block mt-0.5">&lt; 30s Deploy</span>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Uptime</span>
                                    <span class="text-sm font-extrabold text-emerald-600 block mt-0.5">99.9% SLA</span>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">SSL Certificate</span>
                                    <span class="text-sm font-extrabold text-[var(--eh-primary)] block mt-0.5">Free Always</span>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- SECTION 1: STATS & SOCIAL PROOF STRIP (Section 1 of EricHost) -->
        <section class="py-12 lg:py-14 border-y border-[var(--eh-rule)] bg-[var(--eh-ground)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 text-center divide-y sm:divide-y-0 sm:divide-x divide-[var(--eh-rule)]">
                    <div class="pt-4 sm:pt-0">
                        <p class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">10,000<span class="text-[var(--eh-primary)]">+</span></p>
                        <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] font-bold uppercase tracking-wider mt-1">Customers Served</p>
                    </div>
                    <div class="pt-4 sm:pt-0">
                        <p class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">99.9<span class="text-emerald-500">%</span></p>
                        <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] font-bold uppercase tracking-wider mt-1">Uptime SLA Guaranteed</p>
                    </div>
                    <div class="pt-4 sm:pt-0">
                        <p class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">25,000<span class="text-[var(--eh-primary)]">+</span></p>
                        <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] font-bold uppercase tracking-wider mt-1">Websites Hosted</p>
                    </div>
                    <div class="pt-4 sm:pt-0">
                        <div class="flex items-center justify-center space-x-1">
                            <span class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">4.9</span>
                            <div class="flex text-[var(--eh-star)] text-lg">★★★★★</div>
                        </div>
                        <p class="text-xs sm:text-sm text-[var(--eh-text-muted)] font-bold uppercase tracking-wider mt-1">Customer Rating (500+ Reviews)</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION 2: EVERYTHING YOU NEED TO GET ONLINE (Product Suite Grid - Section 2 of EricHost) -->
        <section id="services" class="py-20 lg:py-28 bg-[var(--eh-surface)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <div class="text-center max-w-3xl mx-auto space-y-4 mb-16">
                    <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-white px-3.5 py-1.5 rounded-full border border-[var(--eh-card-border)] shadow-sm">
                        What We Run
                    </span>
                    <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">
                        Everything you need to <span class="eh-gradient-text">get online</span>
                    </h2>
                    <p class="text-[var(--eh-text-muted)] text-base sm:text-lg">
                        From a first personal landing page to distributed enterprise infrastructure — one provider, one intuitive dashboard, one support team.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                    <!-- Product 1: Shared NVMe Hosting -->
                    <div class="bg-white rounded-3xl p-7 border border-slate-200/80 shadow-sm hover:shadow-md hover:border-indigo-200 transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 text-[var(--eh-primary)] flex items-center justify-center mb-6">
                                <i data-lucide="layers" class="w-6 h-6"></i>
                            </div>
                            <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)] mb-2">Shared Hosting</h3>
                            <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed mb-6">
                                Fast hosting on Enterprise Gen4 NVMe for personal websites, portfolios, and blogs with free automatic SSL.
                            </p>
                        </div>
                        <div class="border-t border-slate-100 pt-4 flex items-center justify-between">
                            <div>
                                <span class="text-xs text-[var(--eh-text-subtle)] font-medium block">from</span>
                                <span class="font-heading text-xl font-black text-[var(--eh-ink)]" x-text="formatPrice(39) + '/mo'">₹39/mo</span>
                            </div>
                            <a href="#pricing" class="w-9 h-9 rounded-xl bg-slate-50 hover:bg-[var(--eh-primary)] hover:text-white text-slate-700 flex items-center justify-center transition">
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Product 2: 1-Click Deploy Engine -->
                    <div class="bg-white rounded-3xl p-7 border border-slate-200/80 shadow-sm hover:shadow-md hover:border-indigo-200 transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center mb-6">
                                <i data-lucide="upload-cloud" class="w-6 h-6"></i>
                            </div>
                            <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)] mb-2">Deploy Engine</h3>
                            <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed mb-6">
                                Upload a single <code class="text-emerald-700 font-mono text-xs font-bold">website.zip</code> or sync your GitHub repo. Live on subdomains in under 30 seconds.
                            </p>
                        </div>
                        <div class="border-t border-slate-100 pt-4 flex items-center justify-between">
                            <div>
                                <span class="text-xs text-[var(--eh-text-subtle)] font-medium block">tier</span>
                                <span class="font-heading text-xl font-black text-emerald-600">Free Tier</span>
                            </div>
                            <a href="{{ route('websites.create') }}" class="w-9 h-9 rounded-xl bg-slate-50 hover:bg-emerald-600 hover:text-white text-slate-700 flex items-center justify-center transition">
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Product 3: Cloud VPS -->
                    <div class="bg-white rounded-3xl p-7 border border-slate-200/80 shadow-sm hover:shadow-md hover:border-indigo-200 transition-all flex flex-col justify-between">
                        <div>
                            <div class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center mb-6">
                                <i data-lucide="cpu" class="w-6 h-6"></i>
                            </div>
                            <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)] mb-2">Cloud VPS</h3>
                            <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed mb-6">
                                KVM virtual servers in Mumbai with dedicated CPU slices, full root access, and sub-30ms nationwide latency.
                            </p>
                        </div>
                        <div class="border-t border-slate-100 pt-4 flex items-center justify-between">
                            <div>
                                <span class="text-xs text-[var(--eh-text-subtle)] font-medium block">from</span>
                                <span class="font-heading text-xl font-black text-[var(--eh-ink)]" x-text="formatPrice(399) + '/mo'">₹399/mo</span>
                            </div>
                            <a href="#pricing" class="w-9 h-9 rounded-xl bg-slate-50 hover:bg-[var(--eh-primary)] hover:text-white text-slate-700 flex items-center justify-center transition">
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- SECTION 3: SIMPLE PRICING, NO SURPRISES (Section 3 of EricHost with Interactive Billing Cycle Switcher) -->
        <section id="pricing" class="scroll-mt-24 py-20 lg:py-28 bg-[var(--eh-ground)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <!-- Section Header -->
                <div class="text-center max-w-3xl mx-auto space-y-4 mb-12">
                    <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-indigo-50 px-3.5 py-1.5 rounded-full border border-indigo-100">
                        Web Hosting Plans
                    </span>
                    <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">
                        Simple pricing, <span class="eh-gradient-text">no surprises</span>
                    </h2>
                    <p class="text-[var(--eh-text-muted)] text-base sm:text-lg">
                        Every plan includes free automated SSL, daily off-server backups, 1-click ZIP deployment engine and 24/7 support.
                    </p>

                    <!-- Interactive Billing Toggle Switch (Monthly vs Triennial/Annual with 20% discount) -->
                    <div class="pt-6 flex items-center justify-center">
                        <div class="bg-slate-100 p-1.5 rounded-2xl inline-flex items-center space-x-2 border border-slate-200">
                            <button @click="billingCycle = 'monthly'"
                                    :class="billingCycle === 'monthly' ? 'bg-white text-[var(--eh-ink)] shadow-md font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                    class="px-5 py-2.5 rounded-xl text-sm transition-all duration-200">
                                Monthly Billing
                            </button>
                            <button @click="billingCycle = 'annual'"
                                    :class="billingCycle === 'annual' ? 'bg-white text-[var(--eh-ink)] shadow-md font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                    class="px-5 py-2.5 rounded-xl text-sm transition-all duration-200 flex items-center space-x-2">
                                <span>Triennial / Annual</span>
                                <span class="bg-emerald-500 text-white text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full">Save 20%</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 3 Pricing Tier Cards (Exact EricHost Tiers: Business Bronze, Business Silver, Business Gold) -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-stretch pt-4">

                    <!-- Plan 1: Business Bronze -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow eh-card-hover flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="font-heading font-extrabold text-2xl text-[var(--eh-ink)]">Business Bronze</h3>
                                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">Personal / Basic</span>
                            </div>
                            <p class="text-sm text-[var(--eh-text-muted)] mb-6">Basic plan for small sites and personal portfolios.</p>

                            <div class="mb-6">
                                <div class="flex items-baseline space-x-1">
                                    <span class="font-heading text-5xl font-black text-[var(--eh-ink)]"
                                          x-text="billingCycle === 'annual' ? formatPrice(31) : formatPrice(39)">
                                        ₹39
                                    </span>
                                    <span class="text-sm font-semibold text-[var(--eh-text-muted)]">/mo</span>
                                </div>
                                <p class="text-xs text-[var(--eh-text-subtle)] mt-2">
                                    <span x-show="billingCycle === 'annual'">billed triennially · renews at ₹119/mo</span>
                                    <span x-show="billingCycle === 'monthly'">billed monthly · cancel anytime</span>
                                </p>
                            </div>

                            <a href="{{ route('register') }}"
                               class="w-full py-3.5 px-4 bg-slate-900 hover:bg-[var(--eh-primary)] text-white font-bold rounded-xl text-sm transition-all text-center block shadow-sm">
                                Get started
                            </a>

                            <!-- Features List -->
                            <ul class="space-y-3.5 text-sm text-[var(--eh-text)] font-medium mt-8 border-t border-[var(--eh-rule)] pt-6">
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span><strong>1 Website</strong> Hosted</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span><strong>100 GB</strong> Enterprise NVMe Storage</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>1-Click ZIP Deployment Engine</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Weekly Automated Backups</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Free SSL Certificate, Always</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Unlimited Bandwidth</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>10 Email Accounts</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Unlimited Subdomains</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Terminal Console Access</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-6 pt-4 border-t border-[var(--eh-rule)] text-center text-xs text-[var(--eh-text-subtle)]">
                            7-day money-back guarantee
                        </div>
                    </div>

                    <!-- Plan 2: Business Silver (EricHost Most Popular) -->
                    <div class="bg-white rounded-3xl p-8 border-2 border-[var(--eh-primary)] eh-card-shadow eh-card-hover flex flex-col justify-between relative transform lg:-translate-y-3">
                        <!-- Most Popular Top Ribbon -->
                        <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] text-white text-xs font-black uppercase tracking-wider px-4 py-1 rounded-full shadow-lg">
                            Most Popular Choice
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-4 mt-2">
                                <h3 class="font-heading font-extrabold text-2xl text-[var(--eh-ink)]">Business Silver</h3>
                                <span class="px-3 py-1 rounded-full bg-indigo-50 text-[var(--eh-primary)] text-xs font-bold">Standard / Growth</span>
                            </div>
                            <p class="text-sm text-[var(--eh-text-muted)] mb-6">Standard plan for growing businesses and developers.</p>

                            <div class="mb-6">
                                <div class="flex items-baseline space-x-1">
                                    <span class="font-heading text-5xl font-black text-[var(--eh-ink)]"
                                          x-text="billingCycle === 'annual' ? formatPrice(79) : formatPrice(99)">
                                        ₹99
                                    </span>
                                    <span class="text-sm font-semibold text-[var(--eh-text-muted)]">/mo</span>
                                </div>
                                <p class="text-xs text-[var(--eh-text-subtle)] mt-2">
                                    <span x-show="billingCycle === 'annual'">billed triennially · renews at ₹199/mo</span>
                                    <span x-show="billingCycle === 'monthly'">billed monthly · cancel anytime</span>
                                </p>
                            </div>

                            <a href="{{ route('register') }}"
                               class="w-full py-4 px-4 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-extrabold rounded-xl text-sm transition-all text-center block shadow-lg shadow-indigo-600/30 transform active:scale-95">
                                Get started
                            </a>

                            <!-- Features List -->
                            <ul class="space-y-3.5 text-sm text-[var(--eh-text)] font-medium mt-8 border-t border-[var(--eh-rule)] pt-6">
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span><strong>5 Websites</strong> Hosted</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span><strong>150 GB</strong> Enterprise NVMe Storage</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Instant 1-Click ZIP Deployment</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Daily Automated Cloud Backups</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Free SSL Certificate, Always</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Unlimited Bandwidth</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>50 Email Accounts</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Unlimited Subdomains</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Anti-Zip Bomb Security Sandbox</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Terminal &amp; SSH Console Access</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-6 pt-4 border-t border-[var(--eh-rule)] text-center text-xs text-indigo-700 font-bold">
                            ⭐ Most Popular choice for Indian creators
                        </div>
                    </div>

                    <!-- Plan 3: Business Gold -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow eh-card-hover flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="font-heading font-extrabold text-2xl text-[var(--eh-ink)]">Business Gold</h3>
                                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">Pro / Agency</span>
                            </div>
                            <p class="text-sm text-[var(--eh-text-muted)] mb-6">Professional plan for agencies and high-traffic businesses.</p>

                            <div class="mb-6">
                                <div class="flex items-baseline space-x-1">
                                    <span class="font-heading text-5xl font-black text-[var(--eh-ink)]"
                                          x-text="billingCycle === 'annual' ? formatPrice(199) : formatPrice(249)">
                                        ₹249
                                    </span>
                                    <span class="text-sm font-semibold text-[var(--eh-text-muted)]">/mo</span>
                                </div>
                                <p class="text-xs text-[var(--eh-text-subtle)] mt-2">
                                    <span x-show="billingCycle === 'annual'">billed triennially · renews at ₹319/mo</span>
                                    <span x-show="billingCycle === 'monthly'">billed monthly · cancel anytime</span>
                                </p>
                            </div>

                            <a href="{{ route('register') }}"
                               class="w-full py-3.5 px-4 bg-slate-900 hover:bg-[var(--eh-primary)] text-white font-bold rounded-xl text-sm transition-all text-center block shadow-sm">
                                Get started
                            </a>

                            <!-- Features List -->
                            <ul class="space-y-3.5 text-sm text-[var(--eh-text)] font-medium mt-8 border-t border-[var(--eh-rule)] pt-6">
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span><strong>Unlimited Websites</strong> Hosted</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span><strong>200 GB</strong> Ultra Gen4 NVMe Storage</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Daily Automated Cloud Backups</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Free SSL Certificate, Always</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Unlimited Bandwidth &amp; 100 Inboxes</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Automated Multi-Node Failover</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Real-Time Deployment Logs</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 stroke-[3]"></i>
                                    <span>Priority VIP 24/7 Phone &amp; Chat Support</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-6 pt-4 border-t border-[var(--eh-rule)] text-center text-xs text-[var(--eh-text-subtle)]">
                            7-day money-back guarantee
                        </div>
                    </div>

                </div>

                <p class="text-center text-xs text-[var(--eh-text-muted)] mt-12 font-medium">
                    Prices exclude applicable taxes. 7-day money-back guarantee on all hosting purchases.
                </p>
            </div>
        </section>


        <!-- SECTION 5: BUILT FOR SPEED, BACKED BY PEOPLE (Section 5 of EricHost) -->
        <section id="features" class="py-20 lg:py-28 bg-[var(--eh-ground)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <div class="text-center max-w-3xl mx-auto space-y-4 mb-16">
                    <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-indigo-50 px-3.5 py-1.5 rounded-full border border-indigo-100">
                        Why EcoHost
                    </span>
                    <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">
                        Built for speed, <span class="eh-gradient-text">backed by people</span>
                    </h2>
                    <p class="text-[var(--eh-text-muted)] text-base sm:text-lg">
                        The infrastructure is the easy part. Staying up, and answering when you call, is the rest.
                    </p>
                </div>

                <!-- Grid of Speed & Support Highlights -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">

                    <!-- Feature 1: LiteSpeed + NVMe -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow eh-card-hover space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-[var(--eh-primary)] flex items-center justify-center font-bold">
                                <i data-lucide="zap" class="w-6 h-6"></i>
                            </div>
                            <span class="font-heading font-black text-2xl text-[var(--eh-primary)] bg-indigo-50 px-3 py-1 rounded-xl">10×</span>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">LiteSpeed + NVMe</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Enterprise NVMe storage and LiteSpeed caching, so pages render before visitors think about leaving. Advanced HTTP/3 and real-time edge monitoring come as standard.
                        </p>
                        <p class="text-xs font-bold text-emerald-600 flex items-center gap-1.5 pt-2">
                            <i data-lucide="check" class="w-4 h-4"></i> 10× faster than SATA SSD drives
                        </p>
                    </div>

                    <!-- Feature 2: 99.9% Uptime SLA -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow eh-card-hover space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                                <i data-lucide="shield-check" class="w-6 h-6"></i>
                            </div>
                            <span class="font-heading font-black text-2xl text-emerald-600 bg-emerald-50 px-3 py-1 rounded-xl">99.9%</span>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">99.9% Uptime SLA</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Redundant power, multi-provider network links, and automated heartbeat monitoring keep your websites live 24 hours a day, 365 days a year.
                        </p>
                        <p class="text-xs font-bold text-emerald-600 flex items-center gap-1.5 pt-2">
                            <i data-lucide="check" class="w-4 h-4"></i> Automatic CoCalc Node Failover
                        </p>
                    </div>

                    <!-- Feature 3: Free SSL, Always -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow eh-card-hover space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                                <i data-lucide="lock" class="w-6 h-6"></i>
                            </div>
                            <span class="font-heading font-black text-lg text-blue-600 bg-blue-50 px-3 py-1 rounded-xl">Always Free</span>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">Free SSL, Always</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Automated SSL issued and renewed automatically on every account and custom domain. Full HTTPS protection with zero manual configuration.
                        </p>
                        <p class="text-xs font-bold text-emerald-600 flex items-center gap-1.5 pt-2">
                            <i data-lucide="check" class="w-4 h-4"></i> Instant Let's Encrypt &amp; Cloudflare
                        </p>
                    </div>

                    <!-- Feature 4: Daily Backups -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow eh-card-hover space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-cyan-50 text-cyan-600 flex items-center justify-center font-bold">
                                <i data-lucide="database" class="w-6 h-6"></i>
                            </div>
                            <span class="font-heading font-black text-lg text-cyan-600 bg-cyan-50 px-3 py-1 rounded-xl">Automated</span>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">Daily Backups</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Automatic off-server backups of your website files, configurations, and assets, so nothing is ever one accidental deletion away from lost.
                        </p>
                        <p class="text-xs font-bold text-emerald-600 flex items-center gap-1.5 pt-2">
                            <i data-lucide="check" class="w-4 h-4"></i> 1-Click Snapshot Restore
                        </p>
                    </div>

                    <!-- Feature 5: Support that Answers -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow eh-card-hover space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                                <i data-lucide="headphones" class="w-6 h-6"></i>
                            </div>
                            <span class="font-heading font-black text-2xl text-amber-600 bg-amber-50 px-3 py-1 rounded-xl">&lt;1 hr</span>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">Support that Answers</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Real systems engineers on live chat, ticket and phone — including at midnight. We solve problems instead of passing you off to automated bots.
                        </p>
                        <p class="text-xs font-bold text-emerald-600 flex items-center gap-1.5 pt-2">
                            <i data-lucide="check" class="w-4 h-4"></i> Average first response in minutes
                        </p>
                    </div>

                    <!-- Feature 6: 1-Click ZIP Engine -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow eh-card-hover space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold">
                                <i data-lucide="file-archive" class="w-6 h-6"></i>
                            </div>
                            <span class="font-heading font-black text-2xl text-purple-600 bg-purple-50 px-3 py-1 rounded-xl">&lt;250ms</span>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">1-Click ZIP Deploy</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Drop any archive with an <code class="font-mono text-xs bg-slate-100 px-1 py-0.5 rounded">index.html</code>. EcoHost unzips, validates security, and deploys it live to free subdomains in under a second.
                        </p>
                        <p class="text-xs font-bold text-emerald-600 flex items-center gap-1.5 pt-2">
                            <i data-lucide="check" class="w-4 h-4"></i> Anti-Zip Bomb Shield Built-in
                        </p>
                    </div>

                </div>
            </div>
        </section>

        <!-- SECTION 6: THE THINGS THAT DECIDE WHETHER A SITE STAYS UP (Section 6 of EricHost) -->
        <section class="py-20 lg:py-28 bg-[var(--eh-surface)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <div class="text-center max-w-3xl mx-auto space-y-4 mb-16">
                    <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-white px-3.5 py-1.5 rounded-full border border-[var(--eh-card-border)] shadow-sm">
                        What Every Plan Includes
                    </span>
                    <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">
                        The things that decide <br class="hidden sm:inline">
                        <span class="eh-gradient-text">whether a site stays up</span>
                    </h2>
                    <p class="text-[var(--eh-text-muted)] text-base sm:text-lg">
                        The essential architectural foundations that experienced engineers compare before choosing a hosting provider.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">

                    <!-- Pillar 1 -->
                    <div class="bg-white p-8 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-[var(--eh-primary)] flex items-center justify-center font-bold">
                            <i data-lucide="shield" class="w-6 h-6"></i>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">Dedicated Secured Environment</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Maximum performance, custom configurations, scalable hardware, and an isolated execution environment — perfect for anything mission-critical.
                        </p>
                    </div>

                    <!-- Pillar 2 -->
                    <div class="bg-white p-8 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                            <i data-lucide="cloud-download" class="w-6 h-6"></i>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">Daily Backup Facility</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Automatic daily cloud backups of files, deployments, and databases, so nothing is ever one human mistake away from being gone forever.
                        </p>
                    </div>

                    <!-- Pillar 3 -->
                    <div class="bg-white p-8 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                            <i data-lucide="activity" class="w-6 h-6"></i>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">99.9% Uptime Guarantee</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Redundant systems and proactive heartbeat telemetry keep your site reachable. Downtime is actively measured and SLA-backed, not assumed.
                        </p>
                    </div>

                    <!-- Pillar 4 -->
                    <div class="bg-white p-8 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                            <i data-lucide="lock" class="w-6 h-6"></i>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">Free SSL Certificates</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Auto-provisioned and renewed automatically on every account and custom domain. Nothing complex to configure, nothing extra to buy.
                        </p>
                    </div>

                    <!-- Pillar 5 -->
                    <div class="bg-white p-8 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-cyan-50 text-cyan-600 flex items-center justify-center font-bold">
                            <i data-lucide="sparkles" class="w-6 h-6"></i>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">Powered by LiteSpeed &amp; Cloudflare</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            LiteSpeed web server architecture with Cloudflare edge caching — the palpable speed difference visitors feel before reading a word.
                        </p>
                    </div>

                    <!-- Pillar 6 -->
                    <div class="bg-white p-8 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold">
                            <i data-lucide="terminal" class="w-6 h-6"></i>
                        </div>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)]">1-Click ZIP &amp; App Deployment</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Clean re-deploy engine with instant packaging, real-time terminal logs, and automatic extraction with zero downtime cutovers.
                        </p>
                    </div>

                </div>
            </div>
        </section>

        <!-- SECTION 8: GLOBAL SERVER LOCATIONS & LATENCY TESTER (Section 8 of EricHost) -->
        <section id="network" class="py-20 lg:py-28 bg-[var(--eh-ground)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <div class="text-center max-w-3xl mx-auto space-y-4 mb-14">
                    <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-indigo-50 px-3.5 py-1.5 rounded-full border border-indigo-100">
                        Global Infrastructure
                    </span>
                    <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">
                        Five locations, <span class="eh-gradient-text">one dashboard</span>
                    </h2>
                    <p class="text-[var(--eh-text-muted)] text-base sm:text-lg">
                        Hosting, cloud and VPS run from Mumbai for Indian traffic, with Toronto, London, Paris and Singapore available for global reach.
                    </p>

                    <!-- Interactive Live Ping Trigger Button -->
                    <div class="pt-2">
                        <button @click="runPing()"
                                :disabled="isPinging"
                                class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-[var(--eh-primary)] text-white text-xs font-bold transition shadow-md">
                            <i data-lucide="radio" class="w-4 h-4 text-emerald-400" :class="isPinging ? 'animate-spin' : ''"></i>
                            <span x-text="isPinging ? 'Measuring Live Latency...' : 'Test Live Server Latency'"></span>
                        </button>
                    </div>
                </div>

                <!-- Locations Grid (EricHost 5 Exact Locations) -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-5">

                    <!-- Location 1: Mumbai, India (Primary) -->
                    <div class="bg-white p-6 rounded-3xl border-2 border-[var(--eh-primary)] eh-card-shadow relative">
                        <div class="absolute -top-3 left-4 bg-emerald-600 text-white text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full">
                            Primary Hub
                        </div>
                        <div class="flex items-center space-x-2 text-2xl mb-3 mt-1">
                            <span>🇮🇳</span>
                            <span class="font-heading font-extrabold text-lg text-[var(--eh-ink)]">Mumbai</span>
                        </div>
                        <p class="text-xs text-[var(--eh-text-muted)] mb-4">India · Local support, lowest latency in India</p>
                        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200/60 flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-800">Latency:</span>
                            <span class="font-mono text-xs font-bold text-emerald-700" x-text="pingResults.mumbai + ' ms'">24 ms</span>
                        </div>
                    </div>

                    <!-- Location 2: Singapore -->
                    <div class="bg-white p-6 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow">
                        <div class="flex items-center space-x-2 text-2xl mb-3">
                            <span>🇸🇬</span>
                            <span class="font-heading font-extrabold text-lg text-[var(--eh-ink)]">Singapore</span>
                        </div>
                        <p class="text-xs text-[var(--eh-text-muted)] mb-4">Southeast Asia · Tier-3 network center</p>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Latency:</span>
                            <span class="font-mono text-xs font-bold text-indigo-600" x-text="pingResults.singapore + ' ms'">48 ms</span>
                        </div>
                    </div>

                    <!-- Location 3: London, UK -->
                    <div class="bg-white p-6 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow">
                        <div class="flex items-center space-x-2 text-2xl mb-3">
                            <span>🇬🇧</span>
                            <span class="font-heading font-extrabold text-lg text-[var(--eh-ink)]">London</span>
                        </div>
                        <p class="text-xs text-[var(--eh-text-muted)] mb-4">United Kingdom · Enterprise-grade network</p>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Latency:</span>
                            <span class="font-mono text-xs font-bold text-indigo-600" x-text="pingResults.london + ' ms'">112 ms</span>
                        </div>
                    </div>

                    <!-- Location 4: Paris, France -->
                    <div class="bg-white p-6 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow">
                        <div class="flex items-center space-x-2 text-2xl mb-3">
                            <span>🇫🇷</span>
                            <span class="font-heading font-extrabold text-lg text-[var(--eh-ink)]">Paris</span>
                        </div>
                        <p class="text-xs text-[var(--eh-text-muted)] mb-4">France · Green-powered, GDPR ready</p>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Latency:</span>
                            <span class="font-mono text-xs font-bold text-indigo-600" x-text="pingResults.paris + ' ms'">124 ms</span>
                        </div>
                    </div>

                    <!-- Location 5: Toronto, Canada -->
                    <div class="bg-white p-6 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow">
                        <div class="flex items-center space-x-2 text-2xl mb-3">
                            <span>🇨🇦</span>
                            <span class="font-heading font-extrabold text-lg text-[var(--eh-ink)]">Toronto</span>
                        </div>
                        <p class="text-xs text-[var(--eh-text-muted)] mb-4">Canada · High throughput NVMe servers</p>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Latency:</span>
                            <span class="font-mono text-xs font-bold text-indigo-600" x-text="pingResults.toronto + ' ms'">168 ms</span>
                        </div>
                    </div>

                </div>

            </div>
        </section>

        <!-- SECTION 9: WE MOVE YOU ACROSS, FREE (3-Step Migration - Section 9 of EricHost) -->
        <section class="relative overflow-hidden py-20 lg:py-28 bg-[var(--eh-surface)] border-y border-[var(--eh-rule)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">

                <div class="text-center max-w-3xl mx-auto space-y-4 mb-16">
                    <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-white px-3.5 py-1.5 rounded-full border border-[var(--eh-card-border)] shadow-sm">
                        Already Hosted Somewhere?
                    </span>
                    <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">
                        We move you across, <span class="eh-gradient-text">free</span>
                    </h2>
                    <p class="text-[var(--eh-text-muted)] text-base sm:text-lg">
                        No downtime, no lost email, no weekend spent configuring DNS. Our engineering team does the entire heavy lifting while you simply approve the switch.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">

                    <!-- Step 1 -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow relative">
                        <span class="font-heading text-6xl font-black text-indigo-100 block mb-2">01</span>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)] mb-3">Tell us where you are</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Send us your current hosting provider details or cPanel credentials. One quick message or ticket is all that's required to initiate the migration.
                        </p>
                    </div>

                    <!-- Step 2 -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow relative">
                        <span class="font-heading text-6xl font-black text-indigo-100 block mb-2">02</span>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)] mb-3">We move everything</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            Files, databases, mailboxes, and DNS records are copied, tested, and thoroughly validated on an isolated preview URL by our systems engineer.
                        </p>
                    </div>

                    <!-- Step 3 -->
                    <div class="bg-white rounded-3xl p-8 border border-[var(--eh-card-border)] eh-card-shadow relative">
                        <span class="font-heading text-6xl font-black text-indigo-100 block mb-2">03</span>
                        <h3 class="font-heading font-extrabold text-xl text-[var(--eh-ink)] mb-3">We switch you over</h3>
                        <p class="text-sm text-[var(--eh-text-muted)] leading-relaxed">
                            The final cutover is scheduled during your lowest-traffic window. DNS propagates seamlessly and your visitors never experience even a second of downtime.
                        </p>
                    </div>

                </div>

                <div class="text-center mt-12">
                    <a href="{{ route('register') }}"
                       class="inline-flex items-center space-x-2 px-8 py-4 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-extrabold text-base rounded-2xl eh-glow-button transition transform hover:-translate-y-0.5">
                        <span>Start my free migration</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>

            </div>
        </section>

        <!-- SECTIONS 10-15: ECOHOST FEATURES & CONTROL PANEL SHOWCASE (Sections 10 to 15 of EricHost) -->
        <section class="py-20 lg:py-28 bg-[var(--eh-ground)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-24">

                <!-- Showcase 1: Dedicated Secured Control Panel -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                    <div class="space-y-6">
                        <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-indigo-50 px-3.5 py-1.5 rounded-full border border-indigo-100">
                            Dedicated Secured Control Panel
                        </span>
                        <h2 class="font-heading text-3xl sm:text-4xl font-black text-[var(--eh-ink)] leading-tight">
                            Where Your Digital Presence <br>
                            <span class="eh-gradient-text">Finds a Home!</span>
                        </h2>
                        <p class="text-[var(--eh-text-muted)] text-base leading-relaxed">
                            We offer high-speed dedicated secure control environments with NVMe SSD storage, free SSL certificates, automated deployments, daily backups, and global server locations.
                        </p>
                        <div class="space-y-3 text-sm text-[var(--eh-text)] font-semibold">
                            <div class="flex items-center space-x-3">
                                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-500"></i>
                                <span>Multi-website management from a single sleek dashboard</span>
                            </div>
                            <div class="flex items-center space-x-3">
                                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-500"></i>
                                <span>Real-time deployment terminal with sub-second unzipping</span>
                            </div>
                        </div>
                        <div class="pt-2">
                            <a href="#pricing" class="inline-flex items-center space-x-2 text-sm font-bold text-[var(--eh-primary)] hover:text-[var(--eh-primary-dark)]">
                                <span>See Plans from ₹39/mo</span>
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Graphic Preview -->
                    <div class="rounded-3xl border border-[var(--eh-card-border)] bg-[var(--eh-surface)] p-6 shadow-xl">
                        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <span class="font-extrabold text-sm text-[var(--eh-ink)]">Active Deployments</span>
                                <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full">● Online &amp; Tunneled</span>
                            </div>
                            <div class="space-y-3">
                                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 rounded-lg bg-indigo-100 text-[var(--eh-primary)] flex items-center justify-center font-bold">
                                            <i data-lucide="globe" class="w-4 h-4"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">portfolio-production</p>
                                            <p class="text-[10px] text-slate-400">portfolio.lvh.me</p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-mono font-bold text-indigo-600">24ms</span>
                                </div>
                                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold">
                                            <i data-lucide="globe" class="w-4 h-4"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">saas-landing-v2</p>
                                            <p class="text-[10px] text-slate-400">saas.ecohost.local</p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-mono font-bold text-emerald-600">18ms</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Showcase 2: AI & Smart Server Optimization -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                    <div class="rounded-3xl border border-[var(--eh-card-border)] bg-[var(--eh-surface)] p-6 shadow-xl order-2 lg:order-1">
                        <div class="bg-slate-900 rounded-2xl p-6 text-white font-mono text-xs space-y-3 shadow-inner">
                            <div class="text-indigo-400 flex items-center space-x-2">
                                <i data-lucide="shield-check" class="w-4 h-4 text-emerald-400"></i>
                                <span>EcoHost Smart Security Sandbox</span>
                            </div>
                            <p class="text-slate-400">Scanning archive: <span class="text-white font-bold">store-v1.zip</span></p>
                            <p class="text-emerald-400">✔ Compression ratio 1.2:1 (Safe)</p>
                            <p class="text-emerald-400">✔ Dangerous extensions (.php, .sh, .py): None detected</p>
                            <p class="text-emerald-400">✔ Path traversal validation: 0 violations</p>
                            <p class="text-indigo-300">✔ Auto-Failover Node Standby: Ready in Mumbai &amp; London</p>
                        </div>
                    </div>

                    <div class="space-y-6 order-1 lg:order-2">
                        <span class="text-xs font-bold text-emerald-600 uppercase tracking-widest bg-emerald-50 px-3.5 py-1.5 rounded-full border border-emerald-100">
                            Smart Server Optimization
                        </span>
                        <h2 class="font-heading text-3xl sm:text-4xl font-black text-[var(--eh-ink)] leading-tight">
                            Smart Security Sandbox &amp; <br>
                            <span class="eh-gradient-text">Failover Reliability</span>
                        </h2>
                        <p class="text-[var(--eh-text-muted)] text-base leading-relaxed">
                            Manage everything with peace of mind. EcoHost's automated validation engine scans uploaded files, prevents zip bombs, protects against malicious scripts, and routes traffic automatically to healthy nodes.
                        </p>
                        <div class="space-y-3 text-sm text-[var(--eh-text)] font-semibold">
                            <div class="flex items-center space-x-3">
                                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-500"></i>
                                <span>Zero-config Cloudflare trycloudflare tunnel generation</span>
                            </div>
                            <div class="flex items-center space-x-3">
                                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-500"></i>
                                <span>Multi-node failover with automated health telemetry</span>
                            </div>
                        </div>
                        <div class="pt-2">
                            <a href="{{ route('register') }}" class="inline-flex items-center space-x-2 text-sm font-bold text-[var(--eh-primary)] hover:text-[var(--eh-primary-dark)]">
                                <span>Create Free Account &rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- SECTION 16: TRUSTED BY PEOPLE WHO SHIP THINGS (Customer Reviews - Section 16 of EricHost) -->
        <section class="py-20 lg:py-28 bg-[var(--eh-surface)] border-t border-[var(--eh-rule)]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                <div class="text-center max-w-3xl mx-auto space-y-4 mb-16">
                    <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-white px-3.5 py-1.5 rounded-full border border-[var(--eh-card-border)] shadow-sm">
                        Customer Stories
                    </span>
                    <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">
                        Trusted by people who <span class="eh-gradient-text">ship things</span>
                    </h2>
                    <p class="text-[var(--eh-text-muted)] text-base sm:text-lg">
                        Real ratings and reviews from developers, creators, and businesses hosting their websites with us today.
                    </p>
                </div>

                <!-- Testimonials 3-Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                    <!-- Review 1: Sandip Pramanik (From EricHost) -->
                    <div class="bg-white p-7 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow flex flex-col justify-between">
                        <div>
                            <div class="flex text-[var(--eh-star)] text-base mb-4">
                                ★★★★★
                            </div>
                            <p class="text-sm text-[var(--eh-text)] leading-relaxed italic mb-6">
                                "EcoHost is one of the best hosting providers I've used. Awesome service — I give them 10/10 for responsiveness, performance, and their support team. Keep it up!"
                            </p>
                        </div>
                        <div class="flex items-center space-x-3 border-t border-[var(--eh-rule)] pt-4">
                            <div class="w-10 h-10 rounded-full bg-indigo-100 text-[var(--eh-primary)] font-bold text-sm flex items-center justify-center">
                                SP
                            </div>
                            <div>
                                <h4 class="text-sm font-extrabold text-[var(--eh-ink)]">Sandip Pramanik</h4>
                                <p class="text-xs text-[var(--eh-text-subtle)]">Software Engineer · Kolkata</p>
                            </div>
                        </div>
                    </div>

                    <!-- Review 2: Karan Prajapati (From EricHost) -->
                    <div class="bg-white p-7 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow flex flex-col justify-between">
                        <div>
                            <div class="flex text-[var(--eh-star)] text-base mb-4">
                                ★★★★★
                            </div>
                            <p class="text-sm text-[var(--eh-text)] leading-relaxed italic mb-6">
                                "Excellent service provider with great customer support. From my experience, they're one of the best hosting providers out there, and their staff is knowledgeable and quick to help."
                            </p>
                        </div>
                        <div class="flex items-center space-x-3 border-t border-[var(--eh-rule)] pt-4">
                            <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 font-bold text-sm flex items-center justify-center">
                                KP
                            </div>
                            <div>
                                <h4 class="text-sm font-extrabold text-[var(--eh-ink)]">Karan Prajapati</h4>
                                <p class="text-xs text-[var(--eh-text-subtle)]">Digital Agency Owner · Ahmedabad</p>
                            </div>
                        </div>
                    </div>

                    <!-- Review 3: Raunak Tripathi (From EricHost) -->
                    <div class="bg-white p-7 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow flex flex-col justify-between">
                        <div>
                            <div class="flex text-[var(--eh-star)] text-base mb-4">
                                ★★★★★
                            </div>
                            <p class="text-sm text-[var(--eh-text)] leading-relaxed italic mb-6">
                                "EcoHost is the best hosting service provider I've come across — affordable, fast, and the support team is responsive even at midnight. Highly recommended."
                            </p>
                        </div>
                        <div class="flex items-center space-x-3 border-t border-[var(--eh-rule)] pt-4">
                            <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-700 font-bold text-sm flex items-center justify-center">
                                RT
                            </div>
                            <div>
                                <h4 class="text-sm font-extrabold text-[var(--eh-ink)]">Raunak Tripathi</h4>
                                <p class="text-xs text-[var(--eh-text-subtle)]">Web Developer · Lucknow</p>
                            </div>
                        </div>
                    </div>

                    <!-- Review 4: Abhimanyu Singh (From EricHost) -->
                    <div class="bg-white p-7 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow flex flex-col justify-between">
                        <div>
                            <div class="flex text-[var(--eh-star)] text-base mb-4">
                                ★★★★★
                            </div>
                            <p class="text-sm text-[var(--eh-text)] leading-relaxed italic mb-6">
                                "EcoHost is fast and reliable. What I like most is how quickly their team resolves any issue. I recommend this hosting to every new blogger — you should definitely try it."
                            </p>
                        </div>
                        <div class="flex items-center space-x-3 border-t border-[var(--eh-rule)] pt-4">
                            <div class="w-10 h-10 rounded-full bg-purple-100 text-purple-700 font-bold text-sm flex items-center justify-center">
                                AS
                            </div>
                            <div>
                                <h4 class="text-sm font-extrabold text-[var(--eh-ink)]">Abhimanyu Singh</h4>
                                <p class="text-xs text-[var(--eh-text-subtle)]">Content Creator &amp; Blogger · Delhi</p>
                            </div>
                        </div>
                    </div>

                    <!-- Review 5: Anmol Garg (From EricHost) -->
                    <div class="bg-white p-7 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow flex flex-col justify-between">
                        <div>
                            <div class="flex text-[var(--eh-star)] text-base mb-4">
                                ★★★★★
                            </div>
                            <p class="text-sm text-[var(--eh-text)] leading-relaxed italic mb-6">
                                "I've been using this hosting for over 2 years now. I rarely face any problems, and whenever I do, their support fixes it immediately. Server uptime has been rock-solid."
                            </p>
                        </div>
                        <div class="flex items-center space-x-3 border-t border-[var(--eh-rule)] pt-4">
                            <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-700 font-bold text-sm flex items-center justify-center">
                                AG
                            </div>
                            <div>
                                <h4 class="text-sm font-extrabold text-[var(--eh-ink)]">Anmol Garg</h4>
                                <p class="text-xs text-[var(--eh-text-subtle)]">Startup Founder · Bangalore</p>
                            </div>
                        </div>
                    </div>

                    <!-- Review 6: Neha Sharma -->
                    <div class="bg-white p-7 rounded-3xl border border-[var(--eh-card-border)] eh-card-shadow flex flex-col justify-between">
                        <div>
                            <div class="flex text-[var(--eh-star)] text-base mb-4">
                                ★★★★★
                            </div>
                            <p class="text-sm text-[var(--eh-text)] leading-relaxed italic mb-6">
                                "The 1-Click ZIP deploy feature is magic. I don't have to fiddle with FTP or Git setup. Just zip the dist folder, drop it in, and the site is live with HTTPS immediately."
                            </p>
                        </div>
                        <div class="flex items-center space-x-3 border-t border-[var(--eh-rule)] pt-4">
                            <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-700 font-bold text-sm flex items-center justify-center">
                                NS
                            </div>
                            <div>
                                <h4 class="text-sm font-extrabold text-[var(--eh-ink)]">Neha Sharma</h4>
                                <p class="text-xs text-[var(--eh-text-subtle)]">Frontend Developer · Mumbai</p>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </section>

        <!-- SECTION: FAQ ACCORDION (Exact Questions from EricHost) -->
        <section id="faq" class="py-20 lg:py-28 bg-[var(--eh-ground)]">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

                <div class="text-center space-y-4 mb-14">
                    <span class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest bg-indigo-50 px-3.5 py-1.5 rounded-full border border-indigo-100">
                        Frequently Asked Questions
                    </span>
                    <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black text-[var(--eh-ink)] tracking-tight">
                        Questions, answered <span class="eh-gradient-text">before you buy</span>
                    </h2>
                    <p class="text-[var(--eh-text-muted)] text-base sm:text-lg">
                        The things people ask us most before moving their website across.
                    </p>
                </div>

                <div class="space-y-4">

                    <!-- FAQ 1 -->
                    <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] overflow-hidden shadow-sm transition">
                        <button @click="toggleFaq(1)"
                                class="w-full px-6 py-5 flex items-center justify-between text-left font-heading font-bold text-base sm:text-lg text-[var(--eh-ink)] hover:text-[var(--eh-primary)] transition">
                            <span>How quickly can I get my website online?</span>
                            <span class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-500 shrink-0 ml-4">
                                <i data-lucide="plus" class="w-4 h-4 transition-transform" :class="faqOpen === 1 ? 'rotate-45' : ''"></i>
                            </span>
                        </button>
                        <div x-show="faqOpen === 1" x-transition class="px-6 pb-6 text-sm text-[var(--eh-text-muted)] leading-relaxed border-t border-slate-100 pt-4">
                            Hosting accounts are provisioned automatically within seconds of signup. You get instant access to your EcoHost dashboard straight away and can deploy your website in 1-click via ZIP upload or Git integration.
                        </div>
                    </div>

                    <!-- FAQ 2 -->
                    <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] overflow-hidden shadow-sm transition">
                        <button @click="toggleFaq(2)"
                                class="w-full px-6 py-5 flex items-center justify-between text-left font-heading font-bold text-base sm:text-lg text-[var(--eh-ink)] hover:text-[var(--eh-primary)] transition">
                            <span>Can you move my existing website for me?</span>
                            <span class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-500 shrink-0 ml-4">
                                <i data-lucide="plus" class="w-4 h-4 transition-transform" :class="faqOpen === 2 ? 'rotate-45' : ''"></i>
                            </span>
                        </button>
                        <div x-show="faqOpen === 2" x-transition class="px-6 pb-6 text-sm text-[var(--eh-text-muted)] leading-relaxed border-t border-slate-100 pt-4">
                            Yes, and it is 100% free! Send us your current host's details or static archive, and our engineers copy your files, databases, assets, and DNS, test everything on a preview URL, then schedule the cutover during a low-traffic window so visitors never see downtime.
                        </div>
                    </div>

                    <!-- FAQ 3 -->
                    <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] overflow-hidden shadow-sm transition">
                        <button @click="toggleFaq(3)"
                                class="w-full px-6 py-5 flex items-center justify-between text-left font-heading font-bold text-base sm:text-lg text-[var(--eh-ink)] hover:text-[var(--eh-primary)] transition">
                            <span>Where are your servers located?</span>
                            <span class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-500 shrink-0 ml-4">
                                <i data-lucide="plus" class="w-4 h-4 transition-transform" :class="faqOpen === 3 ? 'rotate-45' : ''"></i>
                            </span>
                        </button>
                        <div x-show="faqOpen === 3" x-transition class="px-6 pb-6 text-sm text-[var(--eh-text-muted)] leading-relaxed border-t border-slate-100 pt-4">
                            Our primary India infrastructure runs directly out of tier-4 data centers in Mumbai, ensuring sub-30ms round-trip latency across India. Toronto, London, Paris and Singapore nodes are also available for global workloads and multi-region failover.
                        </div>
                    </div>

                    <!-- FAQ 4 -->
                    <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] overflow-hidden shadow-sm transition">
                        <button @click="toggleFaq(4)"
                                class="w-full px-6 py-5 flex items-center justify-between text-left font-heading font-bold text-base sm:text-lg text-[var(--eh-ink)] hover:text-[var(--eh-primary)] transition">
                            <span>Is SSL included?</span>
                            <span class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-500 shrink-0 ml-4">
                                <i data-lucide="plus" class="w-4 h-4 transition-transform" :class="faqOpen === 4 ? 'rotate-45' : ''"></i>
                            </span>
                        </button>
                        <div x-show="faqOpen === 4" x-transition class="px-6 pb-6 text-sm text-[var(--eh-text-muted)] leading-relaxed border-t border-slate-100 pt-4">
                            Every single EcoHost website and subdomain includes a free Let's Encrypt and Cloudflare SSL certificate, issued and renewed automatically. There is nothing to configure and nothing extra to buy.
                        </div>
                    </div>

                    <!-- FAQ 5 -->
                    <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] overflow-hidden shadow-sm transition">
                        <button @click="toggleFaq(5)"
                                class="w-full px-6 py-5 flex items-center justify-between text-left font-heading font-bold text-base sm:text-lg text-[var(--eh-ink)] hover:text-[var(--eh-primary)] transition">
                            <span>What happens if I need help at 2am?</span>
                            <span class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-500 shrink-0 ml-4">
                                <i data-lucide="plus" class="w-4 h-4 transition-transform" :class="faqOpen === 5 ? 'rotate-45' : ''"></i>
                            </span>
                        </button>
                        <div x-show="faqOpen === 5" x-transition class="px-6 pb-6 text-sm text-[var(--eh-text-muted)] leading-relaxed border-t border-slate-100 pt-4">
                            Technical support runs 24/7/365 across live chat, ticket and phone. It is staffed directly by knowledgeable Linux systems engineers rather than bot scripts. Our average first response time is under an hour.
                        </div>
                    </div>

                    <!-- FAQ 6 -->
                    <div class="bg-white rounded-2xl border border-[var(--eh-card-border)] overflow-hidden shadow-sm transition">
                        <button @click="toggleFaq(6)"
                                class="w-full px-6 py-5 flex items-center justify-between text-left font-heading font-bold text-base sm:text-lg text-[var(--eh-ink)] hover:text-[var(--eh-primary)] transition">
                            <span>Can I upgrade later?</span>
                            <span class="w-8 h-8 rounded-full bg-slate-50 flex items-center justify-center text-slate-500 shrink-0 ml-4">
                                <i data-lucide="plus" class="w-4 h-4 transition-transform" :class="faqOpen === 6 ? 'rotate-45' : ''"></i>
                            </span>
                        </button>
                        <div x-show="faqOpen === 6" x-transition class="px-6 pb-6 text-sm text-[var(--eh-text-muted)] leading-relaxed border-t border-slate-100 pt-4">
                            Yes! You can instantly upgrade between Starter, Business Silver, and Gold tiers, or scale to dedicated CoCalc and VPS nodes whenever your website grows. Upgrades happen with zero downtime and prorated pricing.
                        </div>
                    </div>

                </div>

                <div class="text-center mt-12">
                    <p class="text-sm text-[var(--eh-text-muted)]">
                        Still have questions? <a href="#support" class="text-[var(--eh-primary)] font-bold underline hover:text-[var(--eh-primary-dark)]">Contact our 24/7 support desk &rarr;</a>
                    </p>
                </div>

            </div>
        </section>

        <!-- SECTION 17: CALL TO ACTION BANNER (Section 17 of EricHost) -->
        <section id="support" class="relative overflow-hidden bg-gradient-to-br from-[var(--eh-ink)] via-[var(--eh-primary-dark)] to-[var(--eh-primary)] text-white py-20 lg:py-24">
            <!-- Background Radial Glow -->
            <div class="absolute -top-40 -right-40 w-96 h-96 rounded-full bg-indigo-400/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-40 -left-40 w-96 h-96 rounded-full bg-blue-500/20 blur-3xl pointer-events-none"></div>

            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10 space-y-6">
                <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-tight">
                    Your website deserves <br class="hidden sm:inline">
                    <span class="bg-gradient-to-r from-white via-indigo-100 to-amber-200 bg-clip-text text-transparent">a faster home</span>
                </h2>
                <p class="text-indigo-100 text-base sm:text-lg max-w-2xl mx-auto leading-relaxed">
                    Start on high-performance NVMe hosting from <span class="font-bold text-white" x-text="formatPrice(39) + '/month'">₹39/month</span>, or let our engineering team migrate your existing website across for free.
                </p>

                <!-- CTA Buttons -->
                <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="{{ route('register') }}"
                       class="w-full sm:w-auto px-9 py-4 bg-white text-[var(--eh-ink)] hover:bg-slate-100 font-extrabold text-base rounded-2xl shadow-2xl transition transform hover:scale-105 text-center flex items-center justify-center gap-2">
                        <span>Get started</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="mailto:support@ecohost.in"
                       class="w-full sm:w-auto px-8 py-4 bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-base rounded-2xl backdrop-blur-md transition text-center">
                        Talk to sales
                    </a>
                </div>

                <!-- 4 Bottom Guarantee Badges (Exact EricHost Badges) -->
                <div class="pt-8 flex flex-wrap items-center justify-center gap-6 sm:gap-10 text-xs sm:text-sm font-semibold text-indigo-200 border-t border-white/10 mt-10">
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
                        <span>No setup fees</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
                        <span>Free migration</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
                        <span>7-day money-back</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
                        <span>Cancel any time</span>
                    </div>
                </div>

            </div>
        </section>

    </main>

    <!-- MEGA FOOTER (Exact EricHost 5-Column Hierarchy, Badges & Details) -->
    <footer class="bg-slate-950 text-slate-400 py-16 border-t border-slate-900 text-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Top Footer Experience Badges Strip (EricHost Signature) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pb-12 border-b border-slate-900 mb-12">
                <div class="flex items-center space-x-4 bg-slate-900/60 p-4 rounded-2xl border border-slate-800/80">
                    <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center font-bold">
                        <i data-lucide="shield-check" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <p class="font-heading font-black text-white text-xl">99.9% Uptime</p>
                        <p class="text-xs text-slate-400">Guaranteed SLA with multi-node redundancy</p>
                    </div>
                </div>

                <div class="flex items-center space-x-4 bg-slate-900/60 p-4 rounded-2xl border border-slate-800/80">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold">
                        <i data-lucide="award" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <p class="font-heading font-black text-white text-xl">7+ Years</p>
                        <p class="text-xs text-slate-400">Operational Experience in Hosting Architecture</p>
                    </div>
                </div>

                <div class="flex items-center space-x-4 bg-slate-900/60 p-4 rounded-2xl border border-slate-800/80">
                    <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center font-bold">
                        <i data-lucide="headphones" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <p class="font-heading font-black text-white text-xl">24/7 Support</p>
                        <p class="text-xs text-slate-400">Dedicated engineers on chat, ticket &amp; phone</p>
                    </div>
                </div>
            </div>

            <!-- Main Footer Links Columns -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-8 mb-12">

                <!-- Col 1: About & Contact -->
                <div class="lg:col-span-2 space-y-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-full overflow-hidden shadow-md group-hover:scale-105 transition-transform duration-200">
                            <img src="{{ asset('favicon.svg') }}" alt="EcoHost Logo" class="w-full h-full object-contain">
                        </div>
                        <span class="font-heading font-black text-2xl text-white tracking-tight">Eco<span class="text-indigo-400">Host</span></span>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed max-w-sm">
                        Web hosting company with a mission to help everyone who goes online succeed through expert assistance, 1-click deployments, and high-performance NVMe technology.
                    </p>
                    <div class="space-y-2 text-xs text-slate-400 pt-2">
                        <p class="flex items-center space-x-2">
                            <i data-lucide="mail" class="w-4 h-4 text-indigo-400"></i>
                            <a href="mailto:support@ecohost.in" class="hover:text-white transition">support@ecohost.in</a>
                        </p>
                        <p class="flex items-center space-x-2">
                            <i data-lucide="phone" class="w-4 h-4 text-indigo-400"></i>
                            <span>+91 80 6937 8184</span>
                        </p>
                        <p class="flex items-start space-x-2">
                            <i data-lucide="map-pin" class="w-4 h-4 text-indigo-400 shrink-0 mt-0.5"></i>
                            <span>H. NO. 125, Tech Vihar, Opposite BBD, Chinhat, Lucknow, UP 226028 IN</span>
                        </p>
                    </div>
                </div>

                <!-- Col 2: Web Hosting -->
                <div>
                    <h4 class="font-bold text-white mb-4 uppercase tracking-wider text-xs">Web Hosting</h4>
                    <ul class="space-y-2.5 text-xs">
                        <li><a href="#pricing" class="hover:text-white transition">Mini Hosting</a></li>
                        <li><a href="#pricing" class="hover:text-white transition">Shared Hosting</a></li>
                        <li><a href="#services" class="hover:text-white transition">Indian Cloud Hosting</a></li>
                        <li><a href="#pricing" class="hover:text-white transition">Business Hosting</a></li>
                        <li><a href="#pricing" class="hover:text-white transition">Enterprise Hosting</a></li>
                        <li><a href="#services" class="hover:text-white transition">Reseller Hosting</a></li>
                    </ul>
                </div>

                <!-- Col 3: Servers -->
                <div>
                    <h4 class="font-bold text-white mb-4 uppercase tracking-wider text-xs">Servers &amp; Cloud</h4>
                    <ul class="space-y-2.5 text-xs">
                        <li><a href="#services" class="hover:text-white transition">VPS Server</a></li>
                        <li><a href="#services" class="hover:text-white transition">Indian VPS Server</a></li>
                        <li><a href="#services" class="hover:text-white transition">Managed VPS</a></li>
                        <li><a href="#services" class="hover:text-white transition">Dedicated Server</a></li>
                        <li><a href="#network" class="hover:text-white transition">Managed Server Services</a></li>
                        <li><a href="#services" class="hover:text-white transition">1-Click ZIP Engine</a></li>
                    </ul>
                </div>


                <!-- Col 5: Company & Legal -->
                <div>
                    <h4 class="font-bold text-white mb-4 uppercase tracking-wider text-xs">Company</h4>
                    <ul class="space-y-2.5 text-xs">
                        <li><a href="#features" class="hover:text-white transition">About Us</a></li>
                        <li><a href="#support" class="hover:text-white transition">Contact Us</a></li>
                        <li><a href="#pricing" class="hover:text-white transition">Affiliate Program</a></li>
                        <li><a href="#faq" class="hover:text-white transition">Support &amp; FAQ</a></li>
                        <li><a href="#" class="hover:text-white transition">Terms of Service</a></li>
                        <li><a href="#" class="hover:text-white transition">Privacy Policy</a></li>
                    </ul>
                </div>

            </div>

            <!-- Bottom Copyright & Accepted Payment Methods -->
            <div class="border-t border-slate-900 pt-8 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-4">
                <p>&copy; {{ date('Y') }} EcoHost Platform. All Rights Reserved. Built with high-speed NVMe technology in India.</p>

                <div class="flex items-center space-x-3 text-slate-400">
                    <span class="text-[11px] font-semibold text-slate-500">Accepted:</span>
                    <span class="px-2 py-0.5 rounded bg-slate-900 border border-slate-800 text-[10px] font-bold">UPI</span>
                    <span class="px-2 py-0.5 rounded bg-slate-900 border border-slate-800 text-[10px] font-bold">RuPay</span>
                    <span class="px-2 py-0.5 rounded bg-slate-900 border border-slate-800 text-[10px] font-bold">Visa / Master</span>
                    <span class="px-2 py-0.5 rounded bg-slate-900 border border-slate-800 text-[10px] font-bold">NetBanking</span>
                </div>
            </div>

        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
