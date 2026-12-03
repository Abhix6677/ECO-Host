<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Privacy Policy — EcoHost</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-[#1E1B4B] antialiased font-sans min-h-screen">
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-slate-100">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 sm:h-20 flex items-center justify-between">
            <a href="/" class="flex items-center space-x-2.5">
                <div class="w-9 h-9 rounded-full overflow-hidden shadow-sm">
                    <img src="{{ asset('favicon.svg') }}" alt="EcoHost Logo" class="w-full h-full object-contain">
                </div>
                <span class="font-black text-2xl tracking-tight">Eco<span class="text-indigo-600">Host</span></span>
            </a>
            <a href="/" class="text-sm font-semibold text-slate-600 hover:text-indigo-600">Back to home</a>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-10 shadow-sm space-y-8">
            <div>
                <h1 class="font-black text-3xl sm:text-4xl tracking-tight">Privacy Policy</h1>
                <p class="text-sm text-slate-500 font-medium mt-2">Last updated: {{ date('F Y') }} · EcoHost is a small, independently operated web hosting platform.</p>
            </div>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">1. What we collect</h2>
                <p class="text-sm text-slate-600 leading-relaxed">To run the service we collect: your name and email address when you register; your password (stored only as a one-way hash, never in plain text); the websites you upload, including file contents and deployment logs; and basic operational records such as login times, node health data, and failover events. If you sign in with Google, Google shares your name, email address, and a Google account identifier with us, and we use them only to create or sign you in to your EcoHost account.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">2. What we do not collect</h2>
                <p class="text-sm text-slate-600 leading-relaxed">We do not collect payment card details on this website — payments are currently handled manually until an automated gateway is configured. We do not sell personal data, and we do not run third-party advertising trackers on the dashboard or the homepage.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">3. How we use your data</h2>
                <p class="text-sm text-slate-600 leading-relaxed">Your data is used only to operate EcoHost: creating and securing your account, deploying and serving your websites, sending account emails (verification, password reset, service notices), monitoring node health and failover, and responding to support requests. We do not use your website content for advertising or for training models.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">4. Where data lives &amp; who sees it</h2>
                <p class="text-sm text-slate-600 leading-relaxed">Data is stored on EcoHost's own servers and compute nodes. Your hosted websites are served publicly by design — anything you deploy is visible to anyone with the URL. We share personal data only where necessary to run the service (for example, our email provider delivering verification mail) or where required by law. We do not share data with data brokers.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">5. Cookies &amp; sessions</h2>
                <p class="text-sm text-slate-600 leading-relaxed">We use essential cookies only: a session cookie to keep you signed in, a CSRF token to protect forms, and a "remember me" cookie if you choose it. There are no advertising or cross-site tracking cookies.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">6. Retention &amp; deletion</h2>
                <p class="text-sm text-slate-600 leading-relaxed">We keep your account data while your account is active, and deployment logs for operational and security purposes. If you delete your account, your websites and personal data are removed from active systems within a reasonable time; backup copies may persist for a short period before being overwritten. Email us at <a href="mailto:support@ecohost.in" class="text-indigo-600 font-semibold hover:underline">support@ecohost.in</a> to request a copy of your data or deletion of your account.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">7. Your rights</h2>
                <p class="text-sm text-slate-600 leading-relaxed">You can view and update your profile from Settings, change your password at any time, and ask us for a copy of the personal data we hold about you, or for it to be corrected or deleted, by emailing support. If you believe your data has been mishandled, you may also raise the matter with your local data-protection authority.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">8. Children</h2>
                <p class="text-sm text-slate-600 leading-relaxed">EcoHost is not directed at children under 18, and we do not knowingly collect personal data from children. If you are under 18, please use EcoHost only with a parent or guardian's permission.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">9. Changes &amp; contact</h2>
                <p class="text-sm text-slate-600 leading-relaxed">We may update this policy from time to time; the version on this page is the current one. Questions about your privacy: <a href="mailto:support@ecohost.in" class="text-indigo-600 font-semibold hover:underline">support@ecohost.in</a>.</p>
            </section>
        </div>
    </main>

    <footer class="pb-10 text-center text-xs text-slate-400 font-medium">
        &copy; {{ date('Y') }} EcoHost Platform. All rights reserved.
    </footer>
</body>
</html>
