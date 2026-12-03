<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWebsiteRequest;
use App\Models\Website;
use App\Services\AiProjectAnalyzerService;
use App\Services\CoCalcReceiverService;
use App\Services\DeploymentService;
use App\Services\GitHubImportService;
use App\Services\StorageService;
use App\Services\WebsiteDeletionService;
use App\Services\WebsiteLogService;
use App\Services\ZipValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;

class WebsiteController extends Controller
{
    public function __construct(
        private ZipValidationService $zipService,
        private StorageService $storageService,
        private CoCalcReceiverService $cocalcService,
        private GitHubImportService $githubService,
        private AiProjectAnalyzerService $aiAnalyzer,
        private DeploymentService $deploymentService,
        private WebsiteLogService $logService,
        private WebsiteDeletionService $deletionService,
        private \App\Services\AppTemplateService $templateService,
    ) {}

    /**
     * Display the list of the authenticated user's websites.
     */
    public function index()
    {
        $websites = Auth::user()
            ->websites()
            ->latest()
            ->paginate(10);

        return view('websites.index', compact('websites'));
    }

    /**
     * Show the upload & GitHub import form.
     */
    public function create()
    {
        $templates = $this->templateService->getAvailableTemplates();
        return view('websites.create', compact('templates'));
    }

    /**
     * Display detailed view of a specific website.
     */
    public function show(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $deployments = $website->deployments()->latest()->get();
        $visitorLogs = $this->logService->getVisitorLogs($website);
        $latestLog   = $this->logService->getLiveConsoleReport($website);

        $domainService = app(\App\Services\DomainVerificationService::class);
        $dnsRecords  = $website->hasCustomDomain() ? $domainService->getExpectedDnsRecords($website) : [];

        return view('websites.show', compact('website', 'deployments', 'visitorLogs', 'latestLog', 'dnsRecords'));
    }

    /**
     * Endpoint to check the current deployment status and live URL of a website.
     * Used by Alpine.js on the websites list page for non-blocking dynamic updates.
     */
    public function status(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $latestDeployment = $website->deployments()->latest()->first();
        $liveUrl = $website->getWorldwideLiveUrl();
        $hostName = parse_url($liveUrl, PHP_URL_HOST) ?? ($website->slug . '.lvh.me');

        return response()->json([
            'status'         => 'success',
            'website_id'     => $website->id,
            'website_status' => $website->status,
            'is_live'        => $website->status === 'live',
            'is_deploying'   => $website->status === 'deploying',
            'is_failed'      => $website->status === 'failed',
            'live_url'       => $liveUrl,
            'hostname'       => $hostName,
            'open_url'       => $website->live_url ?: url('/live/' . $website->slug),
            'deployment_id'  => $latestDeployment?->uuid,
            'deployed_at'    => $latestDeployment?->deployed_at?->diffForHumans(),
        ]);
    }

    /**
     * Endpoint to fetch live deployment & EcoHost visitor HTTP logs via JSON for real-time polling.
     */
    public function logs(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $latestDeployment = $website->deployments()->latest()->first();
        $combinedLog = $this->logService->getLiveConsoleReport($website);
        $visitorLogs = $this->logService->getVisitorLogs($website);
        $health      = $this->logService->checkLiveEndpoint($website);

        return response()->json([
            'status'         => 'success',
            'website'        => $website->name,
            'website_status' => $website->status,
            'live_url'       => $website->getWorldwideLiveUrl(),
            'deployment_id'  => $latestDeployment?->uuid,
            'log_output'     => $combinedLog,
            'hit_count'      => count($visitorLogs),
            'health'         => $health,
            'updated_at'     => now()->format('H:i:s'),
        ]);
    }

    /**
     * Clear console logs for website.
     */
    public function clearLogs(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $this->logService->clearLogs($website);

        return response()->json([
            'status'     => 'success',
            'message'    => 'Terminal logs cleared successfully.',
            'log_output' => $this->logService->getLiveConsoleReport($website),
        ]);
    }

    /**
     * Handle ZIP upload OR GitHub repo import, validate, extract and store metadata.
     */
    public function store(StoreWebsiteRequest $request)
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $user     = Auth::user();
        $siteUuid = (string) Str::uuid();

        // Build site name slug or use custom subdomain if provided
        if ($request->filled('subdomain')) {
            $slug = Str::slug($request->input('subdomain'));
        } else {
            $slug = Str::slug($request->input('name')) . '-' . Str::substr($siteUuid, 0, 8);
        }

        // Resolve absolute extraction destination
        $storagePath = $this->storageService->getSiteStoragePath($user->id, $siteUuid);
        $destAbsPath = $this->storageService->absolutePath($storagePath);

        $tempUploadedZip = null;
        $extractedSuccessfully = false;
        $website = null;

        try {
            // --- Determine Source: Template Preset, GitHub Repo URL OR File Upload -----
            $templateScaffold = null;
            if ($request->filled('template_id')) {
                $templateScaffold = $this->templateService->scaffoldTemplate(
                    $request->input('template_id'),
                    $destAbsPath
                );
                $originalFilename = "template:" . $templateScaffold['template']['name'];
                $result = [
                    'fileCount'        => $templateScaffold['fileCount'],
                    'totalSizeKb'      => $templateScaffold['totalSizeKb'],
                    'detectedType'     => $templateScaffold['project_type'],
                    'suggestedDocroot' => $templateScaffold['docroot'],
                ];
                $extractedSuccessfully = true;
            } elseif ($request->filled('github_url')) {
                $importRes = $this->githubService->downloadGitHubRepoZip($request->input('github_url'));
                $zipFile          = $importRes['file'];
                $originalFilename = "github:{$importRes['owner']}/{$importRes['repo']} ({$importRes['branch']})";
                $tempUploadedZip  = $zipFile->getRealPath();

                // Validate ZIP & Extract
                $requestedType = $request->input('project_type', 'auto') ?: 'auto';
                $result = $this->zipService->validateAndExtract(
                    $zipFile,
                    $destAbsPath,
                    $requestedType
                );
                $extractedSuccessfully = true;
                // Preserve direct zip archive to enable instant 0-second deployment without re-compressing
                @copy($tempUploadedZip, $destAbsPath . '.zip');
            } else {
                $zipFile          = $request->file('zip_file');
                $originalFilename = $zipFile->getClientOriginalName();

                // Validate ZIP & Extract
                $requestedType = $request->input('project_type', 'auto') ?: 'auto';
                $result = $this->zipService->validateAndExtract(
                    $zipFile,
                    $destAbsPath,
                    $requestedType
                );
                $extractedSuccessfully = true;
                // Preserve direct zip archive to enable instant 0-second deployment without re-compressing
                if ($zipFile && $zipFile->getRealPath() && file_exists($zipFile->getRealPath())) {
                    @copy($zipFile->getRealPath(), $destAbsPath . '.zip');
                }
            }

            // --- Step 2: Intelligent AI Project Stack Analysis ------------------------
            $aiAnalysis = $this->aiAnalyzer->analyzeDirectory($destAbsPath, $requestedType ?? 'auto');

            // Determine final runtime configuration
            $defaultType = $templateScaffold ? $templateScaffold['project_type'] : ($aiAnalysis['project_type'] ?? $result['detectedType'] ?? 'static');
            $requestedType = $request->input('project_type', 'auto') ?: 'auto';
            $projectType = ($requestedType !== 'auto') ? $requestedType : $defaultType;
            $framework   = $templateScaffold ? $templateScaffold['framework'] : ($aiAnalysis['framework'] ?? ucfirst($projectType));
            $docroot     = $request->filled('docroot') ? trim($request->input('docroot'), '/\\') : ($templateScaffold['docroot'] ?? $aiAnalysis['docroot'] ?? $result['suggestedDocroot'] ?? null);
            $entryPoint  = $request->filled('entry_point') ? trim($request->input('entry_point'), '/\\') : ($templateScaffold['entry_point'] ?? $aiAnalysis['entry_point'] ?? null);
            $startCmd    = $request->filled('start_command') ? trim($request->input('start_command')) : ($templateScaffold['start_command'] ?? $aiAnalysis['start_command'] ?? null);
            $phpVersion  = $request->input('php_version') ?: ($templateScaffold['php_version'] ?? $aiAnalysis['php_version'] ?? '8.2');
            $nodeVersion = $request->input('node_version') ?: ($templateScaffold['node_version'] ?? $aiAnalysis['node_version'] ?? '20');
            $pyVersion   = $request->input('python_version') ?: ($templateScaffold['python_version'] ?? $aiAnalysis['python_version'] ?? '3.11');

            // Determine environment variables: use user custom env_vars if provided; otherwise use AI suggestions
            $mergedEnvs = [];
            if ($request->filled('env_vars')) {
                $rawEnv = $request->input('env_vars');
                if (is_array($rawEnv)) {
                    $mergedEnvs = $rawEnv;
                } elseif (is_string($rawEnv)) {
                    $decoded = json_decode($rawEnv, true);
                    if (is_array($decoded)) {
                        $mergedEnvs = $decoded;
                    } else {
                        // Parse KEY=VALUE lines
                        $lines = explode("\n", str_replace("\r", "", $rawEnv));
                        foreach ($lines as $line) {
                            $line = trim($line);
                            if ($line !== '' && !str_starts_with($line, '#') && str_contains($line, '=')) {
                                [$k, $v] = explode('=', $line, 2);
                                $mergedEnvs[trim($k)] = trim($v);
                            }
                        }
                    }
                }
            } elseif (!empty($aiAnalysis['env_vars'])) {
                $mergedEnvs = $aiAnalysis['env_vars'];
            }

            $envVarsJson = !empty($mergedEnvs) ? json_encode($mergedEnvs, JSON_UNESCAPED_SLASHES) : null;

            // --- Persist Website Record ------------------------------------------------
            $website = Website::create([
                'uuid'              => $siteUuid,
                'user_id'           => $user->id,
                'name'              => $request->input('name'),
                'project_type'      => $projectType,
                'framework'         => $framework,
                'docroot'           => $docroot,
                'entry_point'       => $entryPoint,
                'start_command'     => $startCmd,
                'php_version'       => $phpVersion,
                'node_version'      => $nodeVersion,
                'python_version'    => $pyVersion,
                'env_vars'          => $envVarsJson,
                'slug'              => $slug,
                'original_filename' => $originalFilename,
                'storage_path'      => $storagePath,
                'public_path'       => null,
                'size_kb'           => $result['totalSizeKb'],
                'status'            => 'ready',
                'live_url'          => null,
            ]);

            // Clean up temporary downloaded file if GitHub import was used
            if ($tempUploadedZip && file_exists($tempUploadedZip)) {
                @unlink($tempUploadedZip);
            }

            // --- Step 3: 1-Click Auto Deployment Engine -------------------------------
            $shouldAutoDeploy = $request->boolean('auto_deploy');
            $deployMessage = "Ready to deploy!";

            if ($shouldAutoDeploy) {
                @set_time_limit(0);
                try {
                    $this->deploymentService->dispatchAsyncDeploy($website);
                    $website->refresh();

                    if ($website->status === 'live' && $website->live_url) {
                        $deployMessage = "🚀 Deployed live in 1-click! <a href=\"{$website->live_url}\" target=\"_blank\" class=\"font-bold underline text-indigo-700\">Open Live Site ({$website->live_url})</a>";
                    } else {
                        $deployMessage = "🚀 Deployment started in the background — your live link will appear dynamically once ready!";
                    }
                } catch (\Throwable $deployErr) {
                    \Illuminate\Support\Facades\Log::warning("Auto-deploy notice for {$website->slug}: " . $deployErr->getMessage());
                    $deployMessage = "Website created and configured (deploy note: " . $deployErr->getMessage() . ").";
                }
            }

            $sourceLabel = $request->filled('template_id')
                ? 'scaffolded from Marketplace template'
                : ($request->filled('github_url') ? 'imported from GitHub' : 'uploaded');
            $aiBadge = ($aiAnalysis['ai_assisted'] ?? false) ? "🤖 AI-Analyzed" : "⚡ Stack-Analyzed";

            return redirect()
                ->route('websites.index')
                ->with('success', "✅ \"{$website->name}\" {$sourceLabel} successfully ({$result['fileCount']} files, {$result['totalSizeKb']} KB) as <strong>{$framework}</strong> ({$aiBadge}). {$deployMessage}");

        } catch (\Throwable $e) {
            // Clean up files ONLY if extraction itself failed (partially written or corrupt archive)
            // Once files are successfully extracted or website record exists, NEVER delete them!
            if (!$extractedSuccessfully && is_dir($destAbsPath)) {
                $this->storageService->deleteDirectory($destAbsPath);
            }
            if ($tempUploadedZip && file_exists($tempUploadedZip)) {
                @unlink($tempUploadedZip);
            }

            \Illuminate\Support\Facades\Log::error("Website import/processing exception for {$slug}: " . $e->getMessage(), [
                'user_id'     => $user->id,
                'destPath'    => $destAbsPath,
                'extracted'   => $extractedSuccessfully,
                'has_website' => (bool) $website,
            ]);

            if ($website) {
                return redirect()
                    ->route('websites.show', $website)
                    ->with('warning', '⚠️ Website project files uploaded successfully, but post-processing encountered a note: ' . $e->getMessage());
            }

            return back()
                ->withInput()
                ->with('error', '❌ Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Delete a website: execute multi-node remote file purging, supervisor shutdown,
     * terminal space reclamation, durable tombstone tracking, and master server cleanup.
     */
    public function destroy(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $siteName = $website->name;

        // Perform full distributed multi-node deletion and master server cleanup
        $summary = $this->deletionService->deleteWebsite($website);

        $freedMb = round(($summary['total_freed_bytes'] ?? 0) / (1024 * 1024), 2);
        $nodesCleaned = $summary['nodes_cleaned'] ?? 0;
        $nodesPending = $summary['nodes_pending'] ?? 0;

        $msg = "🗑️ \"{$siteName}\" was successfully deleted";
        if ($nodesCleaned > 0) {
            $msg .= " across {$nodesCleaned} cluster node(s)";
            if ($freedMb > 0) {
                $msg .= " (reclaimed {$freedMb} MB disk space)";
            }
        }
        if ($nodesPending > 0) {
            $msg .= ". Note: {$nodesPending} offline node(s) marked for recovery cleanup on reconnect.";
        } else {
            $msg .= ".";
        }

        return redirect()
            ->route('websites.index')
            ->with('success', $msg);
    }

    /**
     * Run an on-demand HTTP health check probe for a website.
     */
    public function probeHealth(Website $website, \App\Services\HealthProbeService $probeService)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $probe = $probeService->probeWebsite($website, 6);

        if (request()->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'is_healthy' => $probe->is_healthy,
                'status_code' => $probe->status_code,
                'latency_ms' => $probe->latency_ms,
                'checked_at' => $probe->checked_at->toIso8601String(),
                'error' => $probe->error_message,
            ]);
        }

        if ($probe->is_healthy) {
            return back()->with('success', "⚡ Health Check Passed! HTTP {$probe->status_code} ({$probe->latency_ms}ms) for {$probe->target_url}");
        }

        return back()->with('warning', "⚠️ Health Check Warning: Endpoint returned " . ($probe->status_code ? "HTTP {$probe->status_code}" : "Error") . " ({$probe->error_message})");
    }

    /**
     * Attach a custom domain to the website.
     */
    public function attachDomain(Request $request, Website $website, \App\Services\DomainVerificationService $domainService)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'custom_domain' => 'required|string|max:255',
        ]);

        try {
            $website = $domainService->attachDomain($website, $validated['custom_domain']);
            return back()->with('success', "🌐 Custom domain '{$website->custom_domain}' attached! Please configure the DNS records below to verify ownership.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to attach domain: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Verify DNS records for the website's custom domain.
     */
    public function verifyDomain(Website $website, \App\Services\DomainVerificationService $domainService)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        if (!$website->hasCustomDomain()) {
            return back()->with('error', 'No custom domain is configured on this website.');
        }

        $result = $domainService->verifyDomain($website);

        if ($result['success']) {
            return back()->with('success', "✅ {$result['message']}");
        }

        return back()->with('error', "❌ Verification failed: {$result['error']}");
    }

    /**
     * Disconnect/remove custom domain from the website.
     */
    public function removeDomain(Website $website, \App\Services\DomainVerificationService $domainService)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $oldDomain = $website->custom_domain;
        $domainService->removeDomain($website);

        return back()->with('success', "Custom domain '{$oldDomain}' has been disconnected from this website.");
    }

    /**
     * Public API endpoint for On-Demand TLS (Caddy, Traefik, or edge proxy).
     */
    public function validateSsl(Request $request, \App\Services\DomainVerificationService $domainService)
    {
        $domain = $request->query('domain');
        if (empty($domain)) {
            return response()->json(['status' => 'error', 'message' => 'Missing domain parameter'], 400);
        }

        $normalized = $domainService->normalizeDomain($domain);

        $exists = Website::where('custom_domain', $normalized)
            ->whereIn('custom_domain_status', [Website::DOMAIN_STATUS_VERIFIED, Website::DOMAIN_STATUS_ACTIVE])
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => 'authorized',
                'domain' => $normalized,
            ], 200);
        }

        return response()->json([
            'status' => 'unauthorized',
            'domain' => $normalized,
        ], 404);
    }
}
