<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeploymentController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WebsiteController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\NodeHeartbeatController;
use App\Http\Controllers\TerminalController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\HostingController;
use App\Http\Controllers\KnowledgeBaseController;
use App\Http\Controllers\LatencyController;
use App\Http\Controllers\RazorpayController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\SupportController;
use App\Services\IngressRoutingService;
use Illuminate\Support\Facades\Route;

// Wildcard Free Subdomain Router: {subdomain}.lvh.me & {subdomain}.ecohost.local
// MUST be placed BEFORE root routes so subdomain requests are not captured by Route::get('/')
$subdomainHandler = function ($subdomain, $path = null) {
    $website = app()->environment('testing')
        ? \App\Models\Website::where('slug', $subdomain)->first()
        : \Illuminate\Support\Facades\Cache::remember("ecohost:ingress:site:{$subdomain}", 60, function () use ($subdomain) {
            return \App\Models\Website::where('slug', $subdomain)->first();
        });

    if (!$website) {
        abort(404, "Subdomain '{$subdomain}' does not exist on EcoHost.");
    }

    if (!$website->live_url && $website->status !== 'live') {
        abort(404, "Website '{$website->name}' is registered but has not been deployed yet. Click 'Deploy Site' in EcoHost Dashboard.");
    }

    $ingressService = app(IngressRoutingService::class);
    $cleanPath = $path ? '/' . ltrim($path, '/') : '/';
    return $ingressService->proxyRequest($website, $cleanPath, request());
};

Route::domain('{subdomain}.lvh.me')
    ->middleware('throttle:ingress')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->group(function () use ($subdomainHandler) {
        Route::any('{path?}', $subdomainHandler)->where('path', '.*');
    });

Route::domain('{subdomain}.ecohost.local')
    ->middleware('throttle:ingress')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->group(function () use ($subdomainHandler) {
        Route::any('{path?}', $subdomainHandler)->where('path', '.*');
    });

// Public Landing Page & Webhooks
Route::get('/', function () {
    // Hero telemetry badge shows the REAL primary node status (same
    // honesty rule as StatusController): online only when the node's
    // status is active/available, it is not cordoned, and its heartbeat
    // is fresh. No node -> the badge links to /status instead.
    // A missing/unreachable nodes table (e.g. a test DB without
    // migrations, or a fresh install) degrades to the no-node badge
    // instead of a 500 — the landing page must never crash on telemetry.
    $node = null;
    $nodeOnline = false;
    try {
        $node = \App\Models\Node::orderByDesc('last_heartbeat_at')->first();
        $nodeOnline = $node
            && in_array($node->status, [\App\Models\Node::STATUS_ACTIVE, \App\Models\Node::STATUS_AVAILABLE])
            && !$node->is_cordoned
            && $node->isHeartbeatFresh();
    } catch (\Throwable $e) {
        report($e);
    }

    return view('landing', [
        'heroNode' => $node,
        'heroNodeOnline' => (bool) $nodeOnline,
    ]);
})->middleware('throttle:ingress');

// Public pages: legal, domains (Coming Soon), hosting products, support, blog, status
Route::get('/terms', fn () => view('legal.terms'))->name('terms');
Route::get('/privacy', fn () => view('legal.privacy'))->name('privacy');
Route::get('/domains', fn () => view('domains-coming-soon'))->name('domains');

Route::get('/hosting/shared', [HostingController::class, 'shared'])->name('hosting.shared');
Route::get('/hosting/business', [HostingController::class, 'business'])->name('hosting.business');
Route::get('/hosting/cloud', [HostingController::class, 'cloud'])->name('hosting.cloud');
Route::get('/hosting/vps', [HostingController::class, 'vps'])->name('hosting.vps');
Route::get('/hosting/enterprise', [HostingController::class, 'enterprise'])->name('hosting.enterprise');
Route::get('/hosting/reseller', [HostingController::class, 'reseller'])->name('hosting.reseller');
Route::get('/hosting/dedicated', [HostingController::class, 'dedicated'])->name('hosting.dedicated');

Route::get('/support/contact', [SupportController::class, 'contact'])->name('support.contact');
Route::get('/support/kb', [KnowledgeBaseController::class, 'index'])->name('kb.index');
Route::get('/support/kb/{slug}', [KnowledgeBaseController::class, 'show'])->name('kb.show');
Route::post('/support/tickets', [SupportController::class, 'store'])->middleware('throttle:10,1')->name('support.tickets.store');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/status', [StatusController::class, 'index'])->name('status');
Route::get('/api/latency', [LatencyController::class, 'show'])->middleware('throttle:api')->name('api.latency');
Route::post('/currency', [CurrencyController::class, 'set'])->name('currency.set');
Route::post('/api/cocalc/register-node', [SettingsController::class, 'registerNode'])->middleware('throttle:node-api')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Edge Proxy / Caddy / Cloudflare On-Demand SSL Verification Endpoint
Route::get('/api/domains/validate-ssl', [WebsiteController::class, 'validateSsl'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Node Heartbeat and Telemetry API
Route::post('/api/nodes/heartbeat', [NodeHeartbeatController::class, 'heartbeat'])->middleware('throttle:node-api')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/api/node/heartbeat', [NodeHeartbeatController::class, 'heartbeat'])->middleware('throttle:node-api')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Favicon Route to prevent errors
Route::get('/favicon.ico', function () {
    return response()->file(public_path('favicon.ico'));
});

Route::any('/live/{slug}/{path?}', function ($slug, $path = '') {
    // If accessing directory root without trailing slash, redirect with trailing slash
    // so relative asset paths like href="style.css" or href="app.js" resolve correctly
    if (!app()->environment('testing')) {
        $rawPath = parse_url(request()->getRequestUri(), PHP_URL_PATH) ?? '';
        if ($path === '' && !str_ends_with($rawPath, '/')) {
            $qs = request()->getQueryString();
            return redirect()->to(url('/live/' . $slug) . '/' . ($qs ? '?' . $qs : ''));
        }
    }

    $website = app()->environment('testing')
        ? \App\Models\Website::where('slug', $slug)->first()
        : \Illuminate\Support\Facades\Cache::remember("ecohost:ingress:site:{$slug}", 60, function () use ($slug) {
            return \App\Models\Website::where('slug', $slug)->first();
        });

    $ingressService = app(IngressRoutingService::class);

    if ($website) {
        return $ingressService->proxyRequest($website, $path ? '/' . ltrim($path, '/') : '', request());
    }

    // If website does not exist in the database (deleted or unregistered), immediately return 404
    abort(404, "Website '{$slug}' not found or has been deleted.");
})->middleware('throttle:ingress')
  ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
  ->where('path', '.*');

// Fallback Route for local storage sites: /storage/sites/{slug}/{path?}
Route::any('/storage/sites/{slug}/{path?}', function ($slug, $path = '') {
    $website = app()->environment('testing')
        ? \App\Models\Website::where('slug', $slug)->orWhere('uuid', $slug)->first()
        : \Illuminate\Support\Facades\Cache::remember("ecohost:ingress:site:{$slug}", 60, function () use ($slug) {
            return \App\Models\Website::where('slug', $slug)->orWhere('uuid', $slug)->first();
        });

    $ingressService = app(IngressRoutingService::class);

    if ($website) {
        return $ingressService->proxyRequest($website, $path ? '/' . ltrim($path, '/') : '', request());
    }

    abort(404, "Website '{$slug}' not found or has been deleted.");
})->middleware('throttle:ingress')
  ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
  ->where('path', '.*');

// Authentication Routes
Route::middleware(['guest', 'no.cache'])->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:register');

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');

    Route::get('/auth/google', [SocialiteController::class, 'redirectToGoogle'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [SocialiteController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Support tickets (logged-in users; outside 'verified' so unverified users can reach support)
    Route::get('/support/tickets', [SupportController::class, 'index'])->name('support.tickets.index');
    Route::get('/support/tickets/create', [SupportController::class, 'create'])->name('support.tickets.create');
    Route::get('/support/tickets/{ticket}', [SupportController::class, 'show'])->name('support.tickets.show');
    Route::post('/support/tickets/{ticket}/reply', [SupportController::class, 'reply'])->name('support.tickets.reply');
    Route::post('/support/tickets/{ticket}/close', [SupportController::class, 'close'])->name('support.tickets.close');

    // Email verification (required before the dashboard and everything below)
    // CODE system: the user types the 6-digit code mailed to them on the
    // standalone verify page. There is no signed verification link
    // anywhere in this flow — the old GET /email/verify/{id}/{hash}
    // route was removed with the link system.
    Route::get('/email/verify', function () {
        return view('auth.verify-email');
    })->name('verification.notice');

    Route::post('/email/verify', [\App\Http\Controllers\Auth\EmailVerificationCodeController::class, 'verify'])
        ->middleware(['throttle:30,1'])
        ->name('verification.verify');

    Route::post('/email/verification-notification', [\App\Http\Controllers\Auth\EmailVerificationCodeController::class, 'resend'])
        ->middleware(['throttle:6,1'])
        ->name('verification.send');

    Route::middleware('verified')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');


    // Website Routes
    Route::get('/websites/{website}/status', [WebsiteController::class, 'status'])->name('websites.status');
    Route::get('/websites/{website}/logs', [WebsiteController::class, 'logs'])->name('websites.logs');
    Route::delete('/websites/{website}/logs', [WebsiteController::class, 'clearLogs'])->name('websites.logs.clear');
    Route::post('/websites/{website}/probe-health', [WebsiteController::class, 'probeHealth'])->name('websites.probe-health');
    Route::post('/websites/{website}/custom-domain', [WebsiteController::class, 'attachDomain'])->name('websites.custom-domain.attach');
    Route::post('/websites/{website}/custom-domain/verify', [WebsiteController::class, 'verifyDomain'])->name('websites.custom-domain.verify');
    Route::delete('/websites/{website}/custom-domain', [WebsiteController::class, 'removeDomain'])->name('websites.custom-domain.remove');
    Route::resource('websites', WebsiteController::class)->only(['create', 'store'])->middleware('plan');
    Route::resource('websites', WebsiteController::class)->only(['index', 'show', 'destroy']);

    // Deployment Routes
    Route::post('/websites/{website}/deploy', [DeploymentController::class, 'deploy'])->middleware('plan')->name('websites.deploy');
    Route::post('/websites/{website}/deployments/{deployment}/rollback', [DeploymentController::class, 'rollback'])->middleware('plan')->name('websites.deployments.rollback');
    Route::get('/deployments', [DeploymentController::class, 'index'])->name('deployments.index');

    // Unified Web Terminal & Distributed Cluster Routes
    // Terminal page itself is NOT plan-gated: plan-less users land ON
    // this page (locked panel + upgrade options) instead of being
    // redirected to the homepage pricing anchor. All terminal
    // actions below stay inside the plan group.
    Route::get('/terminal', [TerminalController::class, 'index'])->name('terminal.index');
    Route::middleware('plan')->group(function () {
    Route::post('/terminal/sessions', [TerminalController::class, 'createSession'])->name('terminal.sessions.create');
    Route::post('/terminal/sessions/{session}/rename', [TerminalController::class, 'renameSession'])->name('terminal.sessions.rename');
    Route::post('/terminal/sessions/{session}/switch-node', [TerminalController::class, 'switchNode'])->name('terminal.sessions.switch-node');
    Route::post('/terminal/sessions/{session}/mode', [TerminalController::class, 'setMode'])->name('terminal.sessions.mode');
    Route::post('/terminal/sessions/{session}/execute', [TerminalController::class, 'execute'])->name('terminal.sessions.execute');
    Route::get('/terminal/sessions/{session}/stream', [TerminalController::class, 'streamOutput'])->name('terminal.sessions.stream');
    Route::get('/terminal/sessions/{session}/files', [TerminalController::class, 'listFiles'])->name('terminal.sessions.files.list');
    Route::post('/terminal/sessions/{session}/files/upload', [TerminalController::class, 'uploadFile'])->name('terminal.sessions.files.upload');
    Route::get('/terminal/sessions/{session}/files/download', [TerminalController::class, 'downloadFile'])->name('terminal.sessions.files.download');

    // Real-Time Terminal AI Diagnostics & Remediation Routes
    Route::post('/terminal/diagnose', [TerminalController::class, 'diagnoseError'])->name('terminal.diagnose');
    Route::post('/terminal/apply-fix', [TerminalController::class, 'applyAiFix'])->name('terminal.apply-fix');
    Route::post('/terminal/simulate-error', [TerminalController::class, 'simulateDeploymentError'])->name('terminal.simulate-error');

    Route::get('/cluster/status', [TerminalController::class, 'clusterStatus'])->name('cluster.status');
    Route::get('/cluster/jobs', [TerminalController::class, 'listJobs'])->name('cluster.jobs.index');
    Route::get('/cluster/jobs/{job}', [TerminalController::class, 'getJob'])->name('cluster.jobs.show');
    Route::post('/cluster/jobs/{job}/cancel', [TerminalController::class, 'cancelJob'])->name('cluster.jobs.cancel');

    });
    // Admin Routes
    Route::middleware(['admin'])->group(function () {
        Route::get('/admin/nodes', [AdminController::class, 'nodes'])->name('admin.nodes');
        Route::post('/admin/nodes', [AdminController::class, 'storeNode'])->name('admin.nodes.store');
        Route::post('/admin/nodes/{node}/rename', [AdminController::class, 'renameNode'])->name('admin.nodes.rename');
        Route::post('/admin/nodes/{node}/endpoint', [AdminController::class, 'updateEndpoint'])->name('admin.nodes.update-endpoint');
        Route::get('/admin/nodes/health', [AdminController::class, 'checkNodesHealth'])->name('admin.nodes.health');
        Route::delete('/admin/nodes/{node}', [AdminController::class, 'deleteNode'])->name('admin.nodes.destroy');
        Route::delete('/admin/nodes/{node}/delete', [AdminController::class, 'deleteNode'])->name('admin.nodes.delete');

        // Failover & Node Lifecycle Management
        Route::post('/admin/nodes/{node}/token', [NodeHeartbeatController::class, 'generateToken'])->name('admin.nodes.token');
        Route::post('/admin/nodes/{node}/failover', [AdminController::class, 'triggerFailover'])->name('admin.nodes.failover');
        Route::post('/admin/nodes/{node}/drain', [AdminController::class, 'drainNode'])->name('admin.nodes.drain');
        Route::post('/admin/nodes/{node}/recover', [AdminController::class, 'recoverNode'])->name('admin.nodes.recover');
        Route::post('/admin/nodes/{node}/promote', [AdminController::class, 'promoteNode'])->name('admin.nodes.promote');
        Route::post('/admin/nodes/{node}/pause', [AdminController::class, 'pauseNode'])->name('admin.nodes.pause');
        Route::post('/admin/nodes/{node}/resume', [AdminController::class, 'resumeNode'])->name('admin.nodes.resume');
        Route::get('/admin/failover-logs', [AdminController::class, 'failoverLogs'])->name('admin.failover.logs');
        Route::get('/admin/nodes/failover-logs', [AdminController::class, 'failoverLogs'])->name('admin.nodes.failover-logs');

        // AI Engine Configuration Routes
        Route::get('/admin/ai-settings', [AdminController::class, 'aiSettings'])->name('admin.ai.settings');
        Route::get('/admin/ai', [AdminController::class, 'aiSettings'])->name('admin.ai.index');
        Route::post('/admin/ai-settings', [AdminController::class, 'updateAiSettings'])->name('admin.ai.update');
        Route::post('/admin/ai', [AdminController::class, 'updateAiSettings']);
        Route::post('/admin/ai-settings/test', [AdminController::class, 'testAiConnection'])->name('admin.ai.test');
        Route::post('/admin/ai/test', [AdminController::class, 'testAiConnection']);
        Route::post('/admin/ai-assistant/chat', [AdminController::class, 'chatAiAssistant'])->name('admin.ai.chat');

        // Node receiver URL (admin only — before F3 any authenticated user
        // could rewrite the live .env through this endpoint)
        Route::put('/settings/node-url', [SettingsController::class, 'updateNodeUrl'])->name('settings.node');

        // Billing: admin confirms a real payment was received (the only activation path)
        Route::post('/admin/billing/invoices/{invoice}/mark-paid', [BillingController::class, 'markPaid'])->name('admin.billing.invoices.mark-paid');
    });

    // Settings Routes
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

    // Checkout + billing (plan slugs come from config/plans.php)
    Route::get('/checkout/{plan}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{plan}', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/billing/payment-instructions/{invoice}', [CheckoutController::class, 'paymentInstructions'])->name('billing.payment-instructions');
    Route::get('/billing/services', [BillingController::class, 'services'])->name('billing.services');
    Route::get('/billing/invoices', [BillingController::class, 'invoices'])->name('billing.invoices');
    Route::get('/billing/invoices/{invoice}', [BillingController::class, 'showInvoice'])->name('billing.invoices.show');
    Route::post('/billing/orders/{order}/renew', [BillingController::class, 'renew'])->name('billing.orders.renew');

    // Razorpay checkout: hosted payment link + return callback.
    Route::post('/billing/invoices/{invoice}/razorpay/link', [RazorpayController::class, 'createLink'])->name('billing.razorpay.link');
    Route::get('/billing/razorpay/callback', [RazorpayController::class, 'callback'])->name('billing.razorpay.callback');

    // Direct UPI (manual flow, no gateway): customer submits the UTR
    // after paying to EcoHost's own UPI ID; QR code is rendered
    // locally. Neither route pays anything — activation stays admin-only.
    Route::post('/billing/invoices/{invoice}/utr', [BillingController::class, 'submitUtr'])->name('billing.invoices.utr');
    Route::get('/billing/invoices/{invoice}/upi-qr', [BillingController::class, 'upiQr'])->name('billing.invoices.upi-qr');
    });
});

// Razorpay webhook — outside the auth group, no CSRF (signature is the
// auth; see bootstrap/app.php exclusions). Throttled so a misbehaving
// caller cannot hammer it.
Route::post('/webhooks/razorpay', [RazorpayController::class, 'webhook'])
    ->middleware('throttle:30,1')
    ->name('webhooks.razorpay');
