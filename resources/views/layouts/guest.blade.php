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

    {{-- Frontend assets bundled locally via Vite (Tailwind v4, Alpine.js, Lucide, xterm.js) — no CDNs. --}}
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
            --eh-mint-bright: #34D399;
            --eh-star: #F59E0B;
        }

        body {
            font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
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
<body class="antialiased bg-[#F8FAFC] text-[var(--eh-text)] selection:bg-indigo-500 selection:text-white">
    {{-- Standalone auth shell: NO sidebar, NO top bar. Used by the
         email-verification notice so a logged-in-but-unverified user
         never sees dashboard chrome. Login/register keep using
         layouts.app (their @else guest branch renders the same way). --}}
    <div class="flex min-h-screen items-center justify-center p-4 bg-gradient-to-br from-indigo-50/50 via-white to-slate-50 eh-grid-bg relative">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-indigo-100/40 via-transparent to-transparent pointer-events-none"></div>
        <div class="relative z-10 w-full flex justify-center">
            @yield('content')
        </div>
    </div>

    @include('partials.support-widget')

    @stack('scripts')
</body>
</html>
