<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page not found — EcoHost</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-[#1E1B4B] antialiased font-sans min-h-screen flex flex-col items-center justify-center p-4">
    <a href="/" class="inline-flex items-center space-x-2.5 mb-8 group">
        <div class="w-10 h-10 rounded-full overflow-hidden shadow-md shadow-indigo-500/25 group-hover:scale-105 transition-transform duration-200">
            <img src="{{ asset('favicon.svg') }}" alt="EcoHost Logo" class="w-full h-full object-contain">
        </div>
        <span class="font-black text-2xl tracking-tight">Eco<span class="text-indigo-600">Host</span></span>
    </a>

    <div class="w-full max-w-md bg-white border border-slate-200 rounded-2xl p-8 shadow-sm text-center">
        <p class="font-black text-6xl text-indigo-600 tracking-tight">404</p>
        <h1 class="font-black text-xl sm:text-2xl tracking-tight mt-3">Page not found</h1>
        <p class="text-sm text-slate-500 font-medium leading-relaxed mt-2">
            The page you were looking for doesn't exist, or it may have been moved.
            Check the address, or head back to somewhere familiar.
        </p>
        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="/" class="w-full sm:w-auto px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md transition text-center">
                Go to homepage
            </a>
            <a href="{{ route('dashboard') }}" class="w-full sm:w-auto px-6 py-3 bg-white border border-slate-200 hover:border-indigo-600 text-slate-700 hover:text-indigo-600 font-bold text-sm rounded-xl transition text-center">
                Open dashboard
            </a>
        </div>
    </div>

    <p class="mt-6 text-xs font-semibold text-slate-400">
        Need help? Email <a href="mailto:support@ecohost.in" class="text-indigo-600 hover:underline">support@ecohost.in</a>
    </p>
</body>
</html>
