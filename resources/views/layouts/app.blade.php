<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'EcoHost') }} — Fast, Affordable &amp; Reliable Web Hosting</title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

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
                        },
                        hostinger: {
                            dark: '#F8FAFC',
                            card: '#ffffff',
                            cardHover: '#f1f5f9',
                            border: '#E6E8F4',
                            accent: '#4F46E5',
                            glow: 'rgba(79, 70, 229, 0.15)'
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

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

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8FAFC;
            color: #1E1B4B;
        }

        .eh-gradient-text {
            background: linear-gradient(92deg, #4F46E5 0%, #6366F1 58%, #818CF8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .eh-glow-button {
            box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.35);
        }

        .eh-card-shadow {
            box-shadow: 0 10px 30px -5px rgba(30, 27, 75, 0.06), 0 4px 6px -2px rgba(30, 27, 75, 0.02);
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(12px);
            border: 1px solid var(--eh-card-border);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        /* --- Interactive Button Animations --- */
        button, a.btn, input[type="submit"] {
            position: relative;
            overflow: hidden;
            user-select: none;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        button:active, a.btn:active, input[type="submit"]:active {
            transform: scale(0.97) translateY(1px);
        }

        /* Subtle grid background */
        .eh-grid-bg {
            background-image: linear-gradient(rgba(79, 70, 229, 0.03) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(79, 70, 229, 0.03) 1px, transparent 1px);
            background-size: 40px 40px;
        }
    </style>
</head>
<body x-data="{ mobileMenuOpen: false }" class="antialiased bg-[#F8FAFC] text-[var(--eh-text)] flex min-h-screen selection:bg-indigo-500 selection:text-white">

    @auth
        <!-- Sidebar -->
        @include('partials.sidebar')

        <!-- Main Wrapper -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <!-- Navbar -->
            @include('partials.navbar')

            <!-- Main Content Area -->
            <main class="flex-1 overflow-y-auto p-3.5 sm:p-5 lg:p-6 eh-grid-bg">
                <!-- Flash Notification Messages -->
                @if (session('success'))
                    <div x-data="{ show: true }" x-show="show"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 -translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 shadow-sm flex items-center justify-between text-xs sm:text-sm">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-6 h-6 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-600 font-bold shrink-0">
                                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                            </div>
                            <span class="font-semibold">{!! session('success') !!}</span>
                        </div>
                        <button @click="show = false" class="text-emerald-600 hover:text-emerald-900 p-1 rounded-md hover:bg-emerald-100/60 transition">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                @endif

                @if (session('error'))
                    <div x-data="{ show: true }" x-show="show"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 -translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-sm flex items-center justify-between text-xs sm:text-sm">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-6 h-6 rounded-lg bg-rose-100 flex items-center justify-center text-rose-600 font-bold shrink-0">
                                <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                            </div>
                            <span class="font-semibold">{{ session('error') }}</span>
                        </div>
                        <button @click="show = false" class="text-rose-600 hover:text-rose-900 p-1 rounded-md hover:bg-rose-100/60 transition">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    @else
        <!-- Guest Content (Auth Layout) -->
        <div class="flex-1 flex items-center justify-center min-h-screen p-4 bg-gradient-to-br from-indigo-50/50 via-white to-slate-50 eh-grid-bg relative">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-indigo-100/40 via-transparent to-transparent pointer-events-none"></div>
            <div class="relative z-10 w-full flex justify-center">
                @yield('content')
            </div>
        </div>
    @endauth

    <script>
        lucide.createIcons();
    </script>
    @stack('scripts')
</body>
</html>
