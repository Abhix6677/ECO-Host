<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Domains — Coming Soon — EcoHost</title>
    <meta name="description" content="Domain registration and transfer on EcoHost are coming soon. Host on a free EcoHost subdomain today, or point a domain you already own at your site.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-[#1E1B4B] antialiased font-sans min-h-screen flex flex-col">
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between">
            <a href="/" class="flex items-center space-x-2.5">
                <div class="w-9 h-9 rounded-full overflow-hidden shadow-sm">
                    <img src="{{ asset('favicon.svg') }}" alt="EcoHost Logo" class="w-full h-full object-contain">
                </div>
                <span class="font-black text-2xl tracking-tight">Eco<span class="text-indigo-600">Host</span></span>
            </a>
            <a href="{{ route('register') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-sm transition">Get Started</a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
        <div class="w-full max-w-xl bg-white border border-slate-200 rounded-3xl p-8 sm:p-10 shadow-sm text-center">
            <span class="inline-block text-xs font-bold text-indigo-600 uppercase tracking-widest bg-indigo-50 px-3.5 py-1.5 rounded-full border border-indigo-100">Coming Soon</span>
            <h1 class="font-black text-3xl sm:text-4xl tracking-tight mt-5">Domain registration is coming soon</h1>
            <p class="text-sm sm:text-base text-slate-500 font-medium leading-relaxed mt-3">
                We're still building domain search, registration, and transfer on EcoHost.
                Until it launches, you can host on a free EcoHost subdomain — or point a
                domain you already own at your site from the dashboard.
            </p>
            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('websites.create') }}" class="w-full sm:w-auto px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md transition text-center">
                    Deploy a site on a free subdomain
                </a>
                <a href="/#pricing" class="w-full sm:w-auto px-6 py-3 bg-white border border-slate-200 hover:border-indigo-600 text-slate-700 hover:text-indigo-600 font-bold text-sm rounded-xl transition text-center">
                    View hosting plans
                </a>
            </div>
            <p class="text-xs text-slate-400 font-medium mt-6">
                Already own a domain? After deploying, attach it from your website's
                Custom Domain &amp; SSL settings in the dashboard.
            </p>
        </div>
    </main>

    <footer class="pb-8 text-center text-xs text-slate-400 font-medium">
        &copy; {{ date('Y') }} EcoHost Platform. All rights reserved.
    </footer>
</body>
</html>
