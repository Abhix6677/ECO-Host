<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terms of Service — EcoHost</title>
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
                <h1 class="font-black text-3xl sm:text-4xl tracking-tight">Terms of Service</h1>
                <p class="text-sm text-slate-500 font-medium mt-2">Last updated: {{ date('F Y') }} · EcoHost is a small, independently operated web hosting platform.</p>
            </div>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">1. The service</h2>
                <p class="text-sm text-slate-600 leading-relaxed">EcoHost provides web hosting on a distributed network of compute nodes: you upload a website archive (ZIP) or connect a Git repository, and we deploy it to a live URL with free SSL. We also offer a web terminal, deployment logs, and automatic failover between nodes when a standby node is available.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">2. Your account</h2>
                <p class="text-sm text-slate-600 leading-relaxed">You must provide a valid email address and verify it before using the dashboard. You are responsible for keeping your password safe — passwords must be at least 12 characters — and for everything done under your account. Tell us immediately at <a href="mailto:support@ecohost.in" class="text-indigo-600 font-semibold hover:underline">support@ecohost.in</a> if you believe your account has been compromised.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">3. Acceptable use</h2>
                <p class="text-sm text-slate-600 leading-relaxed">You may only host content you have the right to publish. You must not use EcoHost to host malware, phishing pages, spam, or content that is illegal in India or in the jurisdiction where your visitors are located, to attack other systems, or to misrepresent EcoHost as another provider. Uploaded archives are scanned automatically (including checks for zip bombs, path traversal, and oversized archives); archives that fail validation are rejected. We may suspend or remove content or accounts that breach this section, with or without prior notice where safety requires it.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">4. Plans, payments &amp; refunds</h2>
                <p class="text-sm text-slate-600 leading-relaxed">Paid plans are shown on the homepage with their prices and renewal prices. Payments are currently collected manually until an automated payment gateway is configured — no card details are collected or stored on this website. Taxes, where applicable, are extra. Every paid hosting purchase carries a 7-day money-back guarantee: if you cancel within 7 days of purchase, contact support for a refund of that purchase. After 7 days, fees already paid are non-refundable.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">5. Domains — coming soon</h2>
                <p class="text-sm text-slate-600 leading-relaxed">Domain registration and transfer are not available yet and are marked "Coming Soon" across the site. Until they launch, you can use the free subdomains EcoHost provides, or point a domain you already own at your site using the custom-domain settings in the dashboard.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">6. Backups &amp; uptime</h2>
                <p class="text-sm text-slate-600 leading-relaxed">Plans include weekly automated backups as described on the pricing page. Backups are a safety net, not a substitute for keeping your own copies — please keep your own backups of anything important. We target 99.9% uptime, but we do not guarantee uninterrupted service: nodes can fail, and maintenance windows may be required. Our liability for downtime is limited to the fees paid for the affected period.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">7. Fair use &amp; limits</h2>
                <p class="text-sm text-slate-600 leading-relaxed">Each plan's limits (websites, storage, bandwidth, email accounts) are listed on the pricing page. ZIP uploads are limited to 500 MB per archive. We may throttle or suspend accounts that consume resources far beyond their plan in a way that degrades service for others, and we will contact you first where practical.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">8. Termination</h2>
                <p class="text-sm text-slate-600 leading-relaxed">You may cancel at any time from your account or by emailing support. We may suspend or terminate accounts that breach these terms, fail to pay, or remain inactive in a way that creates a security risk. On termination, your hosted sites are taken offline; please export anything you need before cancelling.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">9. Liability</h2>
                <p class="text-sm text-slate-600 leading-relaxed">The service is provided "as is" without warranties beyond those stated here. To the maximum extent permitted by law, EcoHost is not liable for indirect or consequential loss, loss of data, or loss of profits arising from use of the service. Our total liability for any claim is limited to the fees you paid in the 12 months before the claim.</p>
            </section>

            <section class="space-y-2">
                <h2 class="font-extrabold text-lg">10. Changes &amp; contact</h2>
                <p class="text-sm text-slate-600 leading-relaxed">We may update these terms from time to time; the version on this page is the current one, and material changes will be noted here. Questions about these terms: <a href="mailto:support@ecohost.in" class="text-indigo-600 font-semibold hover:underline">support@ecohost.in</a>.</p>
            </section>
        </div>
    </main>

    <footer class="pb-10 text-center text-xs text-slate-400 font-medium">
        &copy; {{ date('Y') }} EcoHost Platform. All rights reserved.
    </footer>
</body>
</html>
