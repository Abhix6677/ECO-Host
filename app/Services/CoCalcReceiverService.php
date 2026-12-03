<?php

namespace App\Services;

use App\Models\Node;
use App\Models\Website;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * Service to manage communication with Ubuntu Receiver instances.
 * Handles health checking, multipart ZIP uploads, remote deletion, and access log retrieval.
 */
class CoCalcReceiverService
{
    private string $receiverUrl;
    private string $secretToken;

    public function __construct()
    {
        // The cluster secret has no default anywhere: when COCALC_SECRET_KEY
        // is unset, node calls fail closed at the receiver (401) instead of
        // trusting a well-known fallback. See Node::clusterToken().
        $this->receiverUrl = rtrim(config('services.cocalc.receiver_url', config('ecohost.receiver_url', 'http://localhost:9000')), '/');
        $this->secretToken = (string) config('ecohost.cluster_token', '');
    }

    /**
     * The configured cluster secret, or null when none is configured.
     * Callers that must authenticate fail closed when this is null.
     */
    public function clusterSecret(): ?string
    {
        return $this->secretToken !== '' ? $this->secretToken : null;
    }

    /**
     * Health check — verify a specific receiver node is reachable.
     */
    public function healthCheck(Node $node = null): array
    {
        $targetUrl = $node ? $node->base_url : null;

        if (!$targetUrl) {
            $activeNode = Node::where('status', 'active')->first()
                ?? Node::whereIn('status', ['available', 'backup'])->first();
            if ($activeNode) {
                $targetUrl = $activeNode->base_url;
            } else {
                $targetUrl = $this->receiverUrl;
            }
        }

        if (empty($targetUrl)) {
            return ['online' => false, 'error' => 'No active node or receiver URL configured'];
        }

        $cleanUrl = rtrim($targetUrl, '/');

        try {
            $headers = [
                'ngrok-skip-browser-warning' => '69420',
                'User-Agent'                 => 'EcoHost-Master/1.0',
                'Accept'                     => 'application/json',
            ];

            // Support both /health and /api/health endpoints (fallback to /api/health only if 404)
            $response = Node::secureHttp()->timeout(8)->withHeaders($headers)->get("{$cleanUrl}/health");
            if ($response->status() === 404) {
                $response = Node::secureHttp()->timeout(8)->withHeaders($headers)->get("{$cleanUrl}/api/health");
            }

            return $response->successful()
                ? ['online' => true,  'data'  => $response->json()]
                : ['online' => false, 'error' => "HTTP {$response->status()}"];

        } catch (\Throwable $e) {
            return ['online' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Convenience method to deploy to the current active node or fallback receiver.
     */
    public function deployToCoCalc(Website $website): array
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        $node = Node::where('status', 'active')->first()
            ?? Node::whereIn('status', ['available', 'backup'])->first();

        if (!$node) {
            $candidate = app(FailoverService::class)->ensureActiveNode();
            if ($candidate) {
                $node = $candidate;
            } elseif (app()->environment('testing') && Node::count() === 0 && !empty($this->receiverUrl)) {
                // Only seed default node in automated testing environments when zero nodes exist
                $node = Node::firstOrCreate(
                    ['base_url' => $this->receiverUrl],
                    ['name' => 'Primary Node', 'slug' => 'primary-node', 'status' => 'active']
                );
            } else {
                throw new RuntimeException("No active nodes available to deploy to. Please check /admin/nodes.");
            }
        }

        return $this->deployToNode($website, $node);
    }

    /**
     * Package the website files into a ZIP and send them to a specific node
     * via multipart/form-data POST to /api/deploy.
     *
     * @throws RuntimeException on connection failure or non-success response
     */
    public function deployToNode(Website $website, Node $node): array
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $srcPath = storage_path('app/' . $website->storage_path);
        $directZipPath = null;

        // Check if storage_path itself is already a direct zip archive (e.g. tempumail-deploy.zip)
        $candidates = [
            $srcPath . '.zip',
            storage_path('app/' . rtrim($website->storage_path, '/\\') . '.zip'),
            $srcPath . '/package.zip',
            $srcPath . '/source.zip',
            $website->storage_path,
            storage_path($website->storage_path),
            storage_path('app/' . ltrim($website->storage_path, '/\\')),
            base_path($website->storage_path),
        ];
        foreach ($candidates as $cand) {
            if (!empty($cand) && is_file($cand) && strtolower(pathinfo($cand, PATHINFO_EXTENSION)) === 'zip') {
                $directZipPath = $cand;
                break;
            }
        }

        $tempZip = tempnam(sys_get_temp_dir(), 'ecohost_deploy_') . '.zip';

        try {
            if ($directZipPath) {
                // Reuse existing uploaded ZIP archive directly without re-packaging!
                copy($directZipPath, $tempZip);
            } else {
                if (!is_dir($srcPath)) {
                    $dirCandidates = [
                        $website->storage_path,
                        storage_path($website->storage_path),
                        storage_path('app/' . ltrim($website->storage_path, '/\\')),
                        base_path($website->storage_path),
                        storage_path('app/public/sites/' . $website->slug),
                        public_path('storage/sites/' . $website->slug),
                        storage_path('app/public/sites/' . $website->uuid),
                        public_path('storage/sites/' . $website->uuid),
                    ];
                    foreach ($dirCandidates as $candidate) {
                        if (!empty($candidate) && is_dir($candidate)) {
                            $srcPath = $candidate;
                            break;
                        }
                    }
                }

                if (!is_dir($srcPath)) {
                    throw new RuntimeException("Source files not found at: {$srcPath}");
                }

                $this->packageDirectory($srcPath, $tempZip);
            }

            $zipSize = filesize($tempZip);
            if ($zipSize === 0) {
                throw new RuntimeException("Packaged ZIP is empty — no files found in source directory.");
            }

            $artifactHash = hash_file('sha256', $tempZip);

            $deployData = [
                'user_id'        => (string) $website->user_id,
                'site_uuid'      => (string) $website->uuid,
                'site_slug'      => (string) $website->slug,
                'site_key'       => (string) $website->uuid,
                'custom_domain'  => (string) ($website->custom_domain ?? ''),
                'artifact_hash'  => $artifactHash,
                'project_type'   => (string) ($website->project_type ?? 'static'),
                'docroot'        => (string) ($website->docroot ?? ''),
                'entry_point'    => (string) ($website->entry_point ?? ''),
                'start_command'  => (string) ($website->start_command ?? ''),
                'php_version'    => (string) ($website->php_version ?? '8.3'),
                'node_version'   => (string) ($website->node_version ?? '20'),
                'python_version' => (string) ($website->python_version ?? '3.11'),
                'env_vars'       => is_array($website->env_vars) ? json_encode($website->env_vars) : ($website->env_vars ?? '{}'),
            ];

            $httpTimeout = (int) config('services.cocalc.timeout', 300);
            $connectTimeout = (int) config('services.cocalc.connect_timeout', 15);

            $response = Node::secureHttp()->withHeaders([
                    'X-EcoHost-Token'            => $this->secretToken,
                    'X-Site-Uuid'                => (string) $website->uuid,
                    'X-Site-Slug'                => (string) $website->slug,
                    'X-Site-Key'                 => (string) $website->uuid,
                    'X-Custom-Domain'            => (string) ($website->custom_domain ?? ''),
                    'X-User-Id'                  => (string) $website->user_id,
                    'X-Project-Type'             => (string) ($website->project_type ?? 'static'),
                    'X-Docroot'                  => (string) ($website->docroot ?? ''),
                    'X-Entry-Point'              => (string) ($website->entry_point ?? ''),
                    'X-Start-Command'            => (string) ($website->start_command ?? ''),
                    'X-Env-Vars'                 => is_array($website->env_vars) ? json_encode($website->env_vars) : ($website->env_vars ?? '{}'),
                    'Accept'                     => 'application/json',
                    'Connection'                 => 'close',
                    'ngrok-skip-browser-warning' => '69420',
                    'User-Agent'                 => 'EcoHost-Master/1.0',
                ])
                ->connectTimeout($connectTimeout)
                ->timeout($httpTimeout)
                
                ->attach('zip_file', fopen($tempZip, 'r'), 'site.zip')
                ->post("{$node->base_url}/api/deploy", $deployData);

            // Fallback: If node fails multipart (e.g. email.policy incompatibility or raw receiver), fallback to raw application/zip
            if ($response->status() >= 400) {
                $errBody = $response->body();
                if ($response->status() === 400 || $response->status() === 415 || str_contains($errBody, 'email.policy') || str_contains($errBody, 'multipart') || str_contains($errBody, 'Multipart')) {
                    Log::warning("Node {$node->id} rejected multipart deployment with HTTP {$response->status()}. Retrying with raw application/zip fallback.");
                    @set_time_limit(0);
                    $response = Node::secureHttp()->withHeaders([
                            'X-EcoHost-Token'            => $this->secretToken,
                            'Content-Type'               => 'application/zip',
                            'X-Site-Slug'                => (string) $website->slug,
                            'X-Site-Uuid'                => (string) $website->uuid,
                            'X-Site-Key'                 => (string) ($website->site_key ?? $website->uuid),
                            'X-Custom-Domain'            => (string) ($website->custom_domain ?? ''),
                            'X-User-Id'                  => (string) $website->user_id,
                            'X-Project-Type'             => (string) ($website->project_type ?? 'static'),
                            'X-Docroot'                  => (string) ($website->docroot ?? ''),
                            'X-Entry-Point'              => (string) ($website->entry_point ?? ''),
                            'X-Start-Command'            => (string) ($website->start_command ?? ''),
                            'X-Env-Vars'                 => is_array($website->env_vars) ? json_encode($website->env_vars) : ($website->env_vars ?? '{}'),
                            'Accept'                     => 'application/json',
                            'Connection'                 => 'close',
                            'ngrok-skip-browser-warning' => '69420',
                            'User-Agent'                 => 'EcoHost-Master/1.0',
                        ])
                        ->connectTimeout($connectTimeout)
                        ->timeout($httpTimeout)
                        
                        ->withBody(fopen($tempZip, 'r'), 'application/zip')
                        ->post("{$node->base_url}/api/deploy");
                }
            }

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new RuntimeException(
                "Cannot connect to receiver at {$node->base_url}. Error: " . $e->getMessage()
            );
        } finally {
            @unlink($tempZip);
        }

        if ($response->failed()) {
            $msg = $response->json('message') ?? ("HTTP {$response->status()}: " . $response->body());
            throw new RuntimeException("Receiver error: {$msg}");
        }

        $result = $response->json();

        if (($result['status'] ?? '') !== 'success') {
            throw new RuntimeException("Deployment failed: " . ($result['message'] ?? 'Unknown error.'));
        }

        $result['artifact_hash'] = $artifactHash;

        // If the node assigned a port or supervisor metadata, update the website model
        $assignedPort = $result['assigned_port'] ?? ($result['supervisor']['port'] ?? null);
        if ($assignedPort) {
            $result['assigned_port'] = (int) $assignedPort;
            $website->assigned_port = (int) $assignedPort;
            $website->saveQuietly();
        }

        return $result;
    }

    /**
     * Send authenticated HTTP DELETE request to a specific node with complete parameters.
     * Returns structured result array with resource metrics.
     */
    public function deleteFromNode(
        string $nodeBaseUrl,
        string $siteUuid,
        ?string $siteSlug = null,
        ?int $userId = null,
        ?string $authToken = null,
        array $aliases = [],
        ?string $siteKey = null,
        ?string $customDomain = null
    ): array {
        $cleanUrl = rtrim($nodeBaseUrl, '/');
        if (empty($cleanUrl)) {
            return [
                'success'       => false,
                'status_code'   => 0,
                'freed_bytes'   => 0,
                'deleted_paths' => [],
                'stopped_pids'  => [],
                'data'          => null,
                'error'         => 'Empty node base URL',
                'is_offline'    => true,
            ];
        }

        $token = $authToken ?: $this->secretToken;
        $headers = [
            'X-EcoHost-Token'            => $token,
            'X-Node-Token'               => $token,
            'X-Site-Key'                 => (string) ($siteKey ?? $siteUuid),
            'X-Site-Slug'                => (string) ($siteSlug ?? ''),
            'X-Custom-Domain'            => (string) ($customDomain ?? ''),
            'X-User-Id'                  => (string) ($userId ?? ''),
            'Accept'                     => 'application/json',
            'ngrok-skip-browser-warning' => '69420',
            'User-Agent'                 => 'EcoHost-Master/1.0',
        ];

        if (!empty($aliases)) {
            $cleanAliases = array_values(array_unique(array_filter(array_map('trim', $aliases))));
            if (!empty($cleanAliases)) {
                $headers['X-Site-Aliases'] = implode(',', $cleanAliases);
            }
        }

        // Clean URL without query string to prevent path parsing corruption on older nodes
        $url = "{$cleanUrl}/api/site/{$siteUuid}";

        try {
            // Tight 7-second timeout prevents slow nodes from causing Nginx 504 Gateway Timeouts
            $response = Node::secureHttp()->withHeaders($headers)
                ->timeout(7)
                
                ->delete($url);

            if ($response->successful()) {
                $json = $response->json() ?? [];
                $freedBytes   = (int) ($json['freed_bytes'] ?? 0);
                $deletedPaths = $json['deleted_paths'] ?? [];
                $stoppedPids  = $json['stopped_pids'] ?? [];

                Log::info("Remote deletion successful on {$cleanUrl} for site {$siteUuid} (slug: {$siteSlug})", [
                    'freed_bytes'   => $freedBytes,
                    'deleted_paths' => count($deletedPaths),
                ]);

                return [
                    'success'       => true,
                    'status_code'   => $response->status(),
                    'freed_bytes'   => $freedBytes,
                    'deleted_paths' => $deletedPaths,
                    'stopped_pids'  => $stoppedPids,
                    'data'          => $json,
                    'error'         => null,
                    'is_offline'    => false,
                ];
            }

            Log::warning("Remote deletion failed on {$cleanUrl} for site {$siteUuid} with HTTP {$response->status()}: " . $response->body());
            return [
                'success'       => false,
                'status_code'   => $response->status(),
                'freed_bytes'   => 0,
                'deleted_paths' => [],
                'stopped_pids'  => [],
                'data'          => $response->json(),
                'error'         => "HTTP {$response->status()}: " . $response->body(),
                'is_offline'    => false,
            ];

        } catch (\Throwable $e) {
            Log::warning("Remote deletion connection exception on {$cleanUrl} for site {$siteUuid}: {$e->getMessage()}");
            return [
                'success'       => false,
                'status_code'   => 0,
                'freed_bytes'   => 0,
                'deleted_paths' => [],
                'stopped_pids'  => [],
                'data'          => null,
                'error'         => $e->getMessage(),
                'is_offline'    => true,
            ];
        }
    }

    /**
     * Resolve all candidate aliases, slugs, and folder identifiers for a website.
     * Prevents orphan directories on nodes if the receiver generated short hex or custom names.
     *
     * @param Website $website
     * @return array<string>
     */
    public function resolveAliasesForWebsite(Website $website): array
    {
        $aliases = [];

        if (!empty($website->uuid)) {
            $aliases[] = (string) $website->uuid;
            $cleanUuid = str_replace('-', '', (string) $website->uuid);
            $shortUuid = substr($cleanUuid, 0, 8);
            if (!empty($shortUuid)) {
                $aliases[] = $shortUuid;
                $aliases[] = 'site-' . $shortUuid;
            }
        }

        if (!empty($website->slug)) {
            $aliases[] = (string) $website->slug;
        }

        if (!empty($website->custom_domain)) {
            $aliases[] = (string) $website->custom_domain;
        }

        if (!empty($website->site_key)) {
            $aliases[] = (string) $website->site_key;
        }

        // Extract identifier from live_url if present
        if (!empty($website->live_url)) {
            $urlPath = parse_url($website->live_url, PHP_URL_PATH) ?? '';
            // Match patterns like /storage/sites/{id}, /site/{id}, /s/{id}, /live/{id}
            if (preg_match('~/(?:storage/sites|site|s|live)/([^/?#]+)~i', $urlPath, $matches)) {
                $aliases[] = trim($matches[1], '/');
            }
        }

        // Extract identifier from public_path if present
        if (!empty($website->public_path)) {
            $aliases[] = basename(rtrim($website->public_path, '/\\'));
        }

        // Extract from historical deployments
        try {
            $deployUrls = $website->deployments()->whereNotNull('deployed_url')->pluck('deployed_url');
            foreach ($deployUrls as $depUrl) {
                $depPath = parse_url($depUrl, PHP_URL_PATH) ?? '';
                if (preg_match('~/(?:storage/sites|site|s|live)/([^/?#]+)~i', $depPath, $m)) {
                    $aliases[] = trim($m[1], '/');
                }
            }
        } catch (\Throwable) {
            // Ignore if relation not available or query fails
        }

        return array_values(array_unique(array_filter(array_map('trim', $aliases))));
    }

    /**
     * Request node to delete all files for a given website.
     */
    public function deleteFromCoCalc(Website $website, Node $node = null): bool
    {
        $targetUrl = $node ? $node->base_url : null;
        $token = $node ? $node->auth_token : null;

        if (!$targetUrl) {
            $activeNode = Node::where('status', 'active')->first()
                ?? Node::whereIn('status', ['available', 'backup'])->first();
            if ($activeNode) {
                $targetUrl = $activeNode->base_url;
                $token = $activeNode->auth_token;
            } else {
                $targetUrl = $this->receiverUrl;
            }
        }

        if (empty($targetUrl)) {
            return false;
        }

        $aliases = $this->resolveAliasesForWebsite($website);

        $result = $this->deleteFromNode(
            $targetUrl,
            $website->uuid,
            $website->slug,
            $website->user_id,
            $token,
            $aliases
        );

        return $result['success'];
    }

    /**
     * Fetch live visitor HTTP access logs from node for a website.
     */
    public function getSiteVisitorLogs(Website $website, Node $node = null): array
    {
        $targetUrl = $node ? $node->base_url : null;
        $token = $node?->auth_token;

        if (!$targetUrl) {
            $activeNode = Node::where('status', 'active')->first();
            $targetUrl = $activeNode ? $activeNode->base_url : $this->receiverUrl;
            $token = $token ?: ($activeNode?->auth_token ?: $this->secretToken);
        }
        $token = $token ?: $this->secretToken;

        if (empty($targetUrl)) {
            return [];
        }

        try {
            $identifiers = array_unique(array_filter([$website->uuid, $website->slug]));
            $logs = [];

            foreach ($identifiers as $identifier) {
                $response = Node::secureHttp()->withHeaders([
                        'X-EcoHost-Token'            => $token,
                        'X-Node-Token'               => $token,
                        'Accept'                     => 'application/json',
                        'ngrok-skip-browser-warning' => '69420',
                        'User-Agent'                 => 'EcoHost-Master/1.0',
                    ])
                    ->timeout(8)
                    
                    ->get(rtrim($targetUrl, '/') . "/api/site/{$identifier}/logs");

                if ($response->successful()) {
                    $received = $response->json('logs') ?? [];
                    if (!empty($received)) {
                        $logs = array_merge($logs, $received);
                    }
                }
            }

            return array_values(array_unique($logs));

        } catch (\Throwable $e) {
            Log::warning("Could not fetch logs from {$targetUrl}: {$e->getMessage()}");
            return [];
        }
    }

    /**
     * Unpack directory contents to a destination directory (used for local zero-downtime hosting fallback).
     */
    public function extractToDirectory(string $srcDir, string $destDir): void
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        if (!is_dir($destDir)) {
            @mkdir($destDir, 0755, true);
        }

        // Fast path: use native system copy tools (xcopy on Windows, cp on Linux)
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $cmd = sprintf('xcopy /E /I /Y /Q %s %s 2>nul', escapeshellarg(rtrim($srcDir, '/\\') . DIRECTORY_SEPARATOR . '*'), escapeshellarg($destDir));
            @exec($cmd, $out, $ret);
            if ($ret === 0) {
                return;
            }
        } else {
            $cmd = sprintf('cp -a %s/. %s/ 2>/dev/null', escapeshellarg($srcDir), escapeshellarg($destDir));
            @exec($cmd, $out, $ret);
            if ($ret === 0) {
                return;
            }
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($srcDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        $count = 0;
        foreach ($files as $file) {
            if (++$count % 100 === 0) {
                @set_time_limit(0);
            }
            $target = $destDir . DIRECTORY_SEPARATOR . substr($file->getPathname(), strlen($srcDir) + 1);
            if ($file->isDir()) {
                if (!is_dir($target)) {
                    @mkdir($target, 0755, true);
                }
            } else {
                @copy($file->getPathname(), $target);
            }
        }
    }

    public function packageDirectory(string $srcDir, string $destZip): void
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        // High-performance packaging for large directories (e.g. Laravel with vendor/):
        // Use system tar utility with fast compression level 1 to avoid CPU throttling on large trees.
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $cmd = sprintf('tar.exe --options zip:compression-level=1 -a -cf %s -C %s . 2>nul', escapeshellarg($destZip), escapeshellarg($srcDir));
            @exec($cmd, $output, $returnVar);
            if ($returnVar === 0 && file_exists($destZip) && filesize($destZip) > 0) {
                return;
            }
            // Fallback default tar if compression-level option fails on older tar versions
            $cmdAlt = sprintf('tar.exe -a -cf %s -C %s . 2>nul', escapeshellarg($destZip), escapeshellarg($srcDir));
            @exec($cmdAlt, $outputAlt, $returnAlt);
            if ($returnAlt === 0 && file_exists($destZip) && filesize($destZip) > 0) {
                return;
            }
        } else {
            $cmd = sprintf('tar --options zip:compression-level=1 -a -cf %s -C %s . 2>/dev/null', escapeshellarg($destZip), escapeshellarg($srcDir));
            @exec($cmd, $output, $returnVar);
            if ($returnVar === 0 && file_exists($destZip) && filesize($destZip) > 0) {
                return;
            }
            $cmdAlt = sprintf('tar -a -cf %s -C %s . 2>/dev/null', escapeshellarg($destZip), escapeshellarg($srcDir));
            @exec($cmdAlt, $outputAlt, $returnAlt);
            if ($returnAlt === 0 && file_exists($destZip) && filesize($destZip) > 0) {
                return;
            }
        }

        $zip = new ZipArchive();

        if ($zip->open($destZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Could not create ZIP archive at: {$destZip}");
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($srcDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        $count = 0;
        foreach ($files as $file) {
            if (++$count % 100 === 0) {
                @set_time_limit(0);
            }
            if (!$file->isDir()) {
                $filePath     = $file->getRealPath();
                $relativePath = substr($filePath, strlen($srcDir) + 1);
                $normalized   = str_replace('\\', '/', $relativePath);

                $zip->addFile($filePath, $normalized);
            }
        }

        $zip->close();
    }
}
