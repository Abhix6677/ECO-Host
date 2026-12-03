<?php

namespace App\Services;

use App\Models\Node;
use App\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class IngressRoutingService
{
    public function __construct(
        private FailoverService $failoverService,
        private WebsiteLogService $logService
    ) {}

    /**
     * Invalidate cached website routing lookups.
     */
    public static function forgetWebsiteCache(Website|string $websiteOrSlug): void
    {
        $keys = [];
        if ($websiteOrSlug instanceof Website) {
            if ($websiteOrSlug->slug) {
                $keys[] = "ecohost:ingress:site:{$websiteOrSlug->slug}";
            }
            if ($websiteOrSlug->uuid) {
                $keys[] = "ecohost:ingress:site:{$websiteOrSlug->uuid}";
            }
            if ($websiteOrSlug->custom_domain) {
                $keys[] = "ecohost:ingress:domain:{$websiteOrSlug->custom_domain}";
            }
        } else {
            $keys[] = "ecohost:ingress:site:{$websiteOrSlug}";
            $keys[] = "ecohost:ingress:domain:{$websiteOrSlug}";
        }

        foreach ($keys as $key) {
            \Illuminate\Support\Facades\Cache::forget($key);
        }
    }

    /**
     * Resolve the best healthy target node and endpoint URL for a given website.
     * Automatically triggers immediate atomic failover if the current active node is unresponsive.
     */
    public function resolveWebsiteTarget(string|Website $websiteOrSlug): array
    {
        if (is_string($websiteOrSlug)) {
            $website = app()->environment('testing')
                ? Website::where('slug', $websiteOrSlug)->orWhere('uuid', $websiteOrSlug)->first()
                : \Illuminate\Support\Facades\Cache::remember("ecohost:ingress:site:{$websiteOrSlug}", 60, function () use ($websiteOrSlug) {
                    return Website::where('slug', $websiteOrSlug)->orWhere('uuid', $websiteOrSlug)->first();
                });
        } else {
            $website = $websiteOrSlug;
        }

        if (!$website) {
            throw new NotFoundHttpException("Website not found.");
        }

        // If website is hosted locally via zero-downtime local fallback, serve directly from local storage
        if ($website->public_path && str_starts_with($website->public_path, 'local://')) {
            return [
                'website'            => $website,
                'node'               => null,
                'target_url'         => null,
                'served_by_failover' => false,
            ];
        }

        // Retrieve current active node
        $node = Node::where('status', Node::STATUS_ACTIVE)->first();

        $servedByFailover = false;

        // If no active node or active node is unhealthy, execute fast failover
        if (!$node || !$node->isHealthy()) {
            if ($node) {
                Log::warning("IngressRouting: Active node {$node->name} is unhealthy on request. Triggering fast failover...");
                $failoverResult = $this->failoverService->failoverNode(
                    $node,
                    "Fast failover triggered by ingress routing request",
                    $website
                );
                $node = $failoverResult['promoted_node'] ?? null;
                $servedByFailover = true;
            } else {
                // No active node; promote the best standby under the global
                // failover lock (see FailoverService::promoteStandby()).
                $node = $this->failoverService->promoteStandby($website);
                $servedByFailover = $node !== null;
            }
        }

        if (!$node) {
            return [
                'website'            => $website,
                'node'               => null,
                'target_url'         => null,
                'served_by_failover' => false,
            ];
        }

        // Extract remote slug if deployed to a specific receiver path
        $remoteSlug = $website->slug;
        if (!empty($website->live_url)) {
            $parsedPath = parse_url($website->live_url, PHP_URL_PATH);
            if ($parsedPath) {
                $trimmed = trim($parsedPath, '/');
                if (preg_match('#(?:storage/sites|site|s)/([^/]+)#', $trimmed, $m)) {
                    $remoteSlug = $m[1];
                }
            }
        }

        // Build base endpoint on node
        $targetUrl = rtrim($node->base_url, '/') . '/site/' . $remoteSlug;

        return [
            'website'            => $website,
            'node'               => $node,
            'target_url'         => $targetUrl,
            'remote_slug'        => $remoteSlug,
            'served_by_failover' => $servedByFailover,
        ];
    }

    /**
     * Proxy incoming HTTP request to the resolved worker node.
     * Preserves HTTP verbs (GET, POST, PUT, DELETE, PATCH, OPTIONS), headers, query strings,
     * and payloads, with automatic failover retry.
     */
    public function proxyRequest(string|Website $websiteOrSlug, ?string $subPath = '', ?Request $request = null)
    {
        $startTime = microtime(true);
        $request = $request ?? request();
        $resolution = $this->resolveWebsiteTarget($websiteOrSlug);
        $website = $resolution['website'];
        $node = $resolution['node'];

        $cleanPath = $subPath ? '/' . ltrim($subPath, '/') : '';

        if (!$node) {
            $sub = $cleanPath ? ltrim($cleanPath, '/') : 'index.html';

            // Every candidate file is resolved through resolveLocalFile(),
            // which realpaths the request and refuses anything outside
            // public/storage/sites/{slug} (e.g. /live/{slug}/../../../.env).
            $localFile = $this->resolveLocalFile($website, $sub);

            if ($localFile === null) {
                $dir = $this->resolveLocalDir($website, $sub);
                if ($dir !== null) {
                    $localFile = $this->resolveLocalFile($website, $sub . '/index.html')
                        ?? $this->resolveLocalFile($website, $sub . '/index.htm');
                }
            }

            if ($localFile === null && !empty($website->docroot)) {
                $docrootClean = trim($website->docroot, '/');
                $localFile = $this->resolveLocalFile($website, $docrootClean . '/' . $sub);
                if ($localFile === null) {
                    $docrootDir = $this->resolveLocalDir($website, $docrootClean . '/' . $sub);
                    if ($docrootDir !== null) {
                        $localFile = $this->resolveLocalFile($website, $docrootClean . '/' . $sub . '/index.html')
                            ?? $this->resolveLocalFile($website, $docrootClean . '/' . $sub . '/index.htm');
                    }
                }
            }

            if ($localFile === null && (empty($cleanPath) || $cleanPath === '/')) {
                if ($website->entry_point) {
                    $localFile = $this->resolveLocalFile($website, $website->entry_point);
                }
                $localFile ??= $this->resolveLocalFile($website, 'index.htm');
            }

            if ($localFile !== null && is_file($localFile)) {
                $ext = pathinfo($localFile, PATHINFO_EXTENSION);
                $mimes = [
                    'html' => 'text/html; charset=utf-8',
                    'htm'  => 'text/html; charset=utf-8',
                    'css'  => 'text/css',
                    'js'   => 'application/javascript',
                    'mjs'  => 'application/javascript',
                    'json' => 'application/json',
                    'map'  => 'application/json',
                    'png'  => 'image/png',
                    'jpg'  => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'gif'  => 'image/gif',
                    'svg'  => 'image/svg+xml',
                    'ico'  => 'image/x-icon',
                    'webp' => 'image/webp',
                    'avif' => 'image/avif',
                    'woff' => 'font/woff',
                    'woff2'=> 'font/woff2',
                    'ttf'  => 'font/ttf',
                    'otf'  => 'font/otf',
                    'eot'  => 'application/vnd.ms-fontobject',
                    'pdf'  => 'application/pdf',
                    'txt'  => 'text/plain; charset=utf-8',
                    'xml'  => 'application/xml',
                    'wasm' => 'application/wasm',
                    'mp4'  => 'video/mp4',
                    'webm' => 'video/webm',
                    'mp3'  => 'audio/mpeg',
                    'wav'  => 'audio/wav',
                    'ogg'  => 'audio/ogg',
                    'csv'  => 'text/csv; charset=utf-8',
                    'md'   => 'text/markdown; charset=utf-8',
                    'yaml' => 'text/yaml',
                    'yml'  => 'text/yaml',
                    'webmanifest' => 'application/manifest+json',
                    'zip'  => 'application/zip',
                ];
                $contentType = $mimes[strtolower($ext)] ?? (function_exists('mime_content_type') ? (mime_content_type($localFile) ?: 'application/octet-stream') : 'text/html');
                $durationMs = (int) round((microtime(true) - $startTime) * 1000);
                $this->logService->recordAccess($website, $request, 200, $durationMs, 'Local Fallback');

                return response(file_get_contents($localFile), 200)
                    ->header('Content-Type', $contentType)
                    ->header('X-Served-By', 'EcoHost-Local-Fallback');
            }

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $this->logService->recordAccess($website, $request, 503, $durationMs, 'Local Gateway');

            return response(
                view('errors.custom', [
                    'title' => 'No Hosting Nodes Available',
                    'message' => 'All nodes in the cluster are currently unreachable. Please check back shortly.'
                ])->render(),
                503
            )->header('Content-Type', 'text/html');
        }

        $remoteSlug = $resolution['remote_slug'] ?? $website->slug;
        $targetUrl = rtrim($resolution['target_url'], '/') . $cleanPath;

        $qs = $request->getQueryString();
        $fullTargetUrl = $targetUrl . (!empty($qs) ? '?' . $qs : '');

        $timeout = (int) config('failover.ingress_proxy_timeout', 15);
        $method  = strtoupper($request->method());

        // Prepare client headers to forward to node
        $forwardHeaders = [];
        $ignoredHeaders = ['host', 'content-length', 'connection', 'transfer-encoding', 'accept-encoding'];
        foreach ($request->headers->all() as $name => $values) {
            if (!in_array(strtolower($name), $ignoredHeaders, true)) {
                $forwardHeaders[$name] = implode(', ', $values);
            }
        }
        $forwardHeaders['X-Forwarded-Host']  = $request->getHost();
        $forwardHeaders['X-Forwarded-Proto'] = $request->getScheme();
        $forwardHeaders['X-EcoHost-Site']    = $website->slug;

        $body = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) ? $request->getContent() : null;

        try {
            $client = Node::secureHttp()->timeout($timeout)->withHeaders($forwardHeaders);
            if ($body !== null && $body !== '') {
                $contentType = $request->header('Content-Type', 'application/json');
                $client = $client->withBody($body, $contentType);
            }

            $response = $client->send($method, $fullTargetUrl);

            // If GET returns 404 on /site/, attempt fallback to /storage/sites/
            if ($method === 'GET' && $response->status() === 404 && str_contains($targetUrl, '/site/')) {
                $storageUrl = str_replace('/site/' . $remoteSlug, '/storage/sites/' . $remoteSlug, $fullTargetUrl);
                $fallbackResp = $client->send('GET', $storageUrl);
                if ($fallbackResp->successful()) {
                    $response = $fallbackResp;
                }
            }

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $this->logService->recordAccess($website, $request, $response->status(), $durationMs, "Node ({$node->name})");

            // Return response if successful or standard client error
            if ($response->status() < 500) {
                $res = response($response->body(), $response->status())
                    ->header('Content-Type', $response->header('Content-Type') ?? 'text/html; charset=utf-8')
                    ->header('X-Served-By', 'EcoHost-Node/' . $node->name)
                    ->header('X-EcoHost-Node-Id', (string) $node->id)
                    ->header('X-EcoHost-Failover', $resolution['served_by_failover'] ? 'yes' : 'no');

                foreach ($response->headers() as $name => $values) {
                    if (!in_array(strtolower($name), ['transfer-encoding', 'connection', 'keep-alive', 'content-type'], true)) {
                        $res->header($name, implode(', ', $values));
                    }
                }

                return $res;
            }

            // If 502/503/504 from node, attempt fallback to another standby node
            if (in_array($response->status(), [502, 503, 504])) {
                Log::warning("Ingress upstream returned {$response->status()} on node {$node->name}. Attempting secondary node fallback...");
                return $this->retryOnAlternativeNode($website, $node, $cleanPath, $request, $startTime);
            }

            return response($response->body(), $response->status())
                ->header('Content-Type', $response->header('Content-Type') ?? 'text/html; charset=utf-8')
                ->header('X-Served-By', 'EcoHost-Node/' . $node->name);

        } catch (\Throwable $e) {
            Log::warning("Ingress exception connecting to node {$node->name}: {$e->getMessage()}. Attempting secondary node fallback...");
            return $this->retryOnAlternativeNode($website, $node, $cleanPath, $request, $startTime);
        }
    }

    /**
     * Resolve a requested path to a real path strictly inside the site's
     * local storage directory (public/storage/sites/{slug}). Returns null
     * when the path does not exist or escapes the site directory — a
     * request like /live/{slug}/../../../.env, or a symlink inside the
     * site directory pointing outside it, is refused instead of served.
     */
    private function resolveLocalPath(Website $website, string $subPath): ?string
    {
        $siteRoot = realpath(public_path('storage/sites/' . $website->slug));
        if ($siteRoot === false) {
            return null;
        }

        $candidate = $siteRoot . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $subPath), DIRECTORY_SEPARATOR);
        $real = realpath($candidate);
        if ($real === false) {
            return null;
        }

        if ($real !== $siteRoot && !str_starts_with($real, $siteRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $real;
    }

    private function resolveLocalFile(Website $website, string $subPath): ?string
    {
        $real = $this->resolveLocalPath($website, $subPath);
        return $real !== null && is_file($real) ? $real : null;
    }

    private function resolveLocalDir(Website $website, string $subPath): ?string
    {
        $real = $this->resolveLocalPath($website, $subPath);
        return $real !== null && is_dir($real) ? $real : null;
    }

    private function retryOnAlternativeNode(Website $website, Node $failedNode, string $subPath, ?Request $request = null, ?float $startTime = null)
    {
        $startTime = $startTime ?? microtime(true);
        $request = $request ?? request();
        $failoverResult = $this->failoverService->failoverNode(
            $failedNode,
            "Ingress proxy connection error or 5xx upstream failure",
            $website
        );

        $promotedNode = $failoverResult['promoted_node'] ?? null;
        if (!$promotedNode) {
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $this->logService->recordAccess($website, $request, 502, $durationMs, 'Failover Exhausted');
            return response("Upstream node unavailable and no failover standby found.", 502);
        }

        $remoteSlug = $website->slug;
        if (!empty($website->live_url)) {
            $parsedPath = parse_url($website->live_url, PHP_URL_PATH);
            if ($parsedPath) {
                $trimmed = trim($parsedPath, '/');
                if (preg_match('#(?:storage/sites|site|s)/([^/]+)#', $trimmed, $m)) {
                    $remoteSlug = $m[1];
                }
            }
        }

        $targetUrl = rtrim($promotedNode->base_url, '/') . '/site/' . $remoteSlug . $subPath;
        $qs = $request->getQueryString();
        $fullTargetUrl = $targetUrl . (!empty($qs) ? '?' . $qs : '');

        $method = strtoupper($request->method());
        $body = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) ? $request->getContent() : null;

        try {
            $client = Node::secureHttp()->timeout(10);
            if ($body !== null && $body !== '') {
                $client = $client->withBody($body, $request->header('Content-Type', 'application/json'));
            }
            $response = $client->send($method, $fullTargetUrl);

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $this->logService->recordAccess($website, $request, $response->status(), $durationMs, "Failover Node ({$promotedNode->name})");

            return response($response->body(), $response->status())
                ->header('Content-Type', $response->header('Content-Type') ?? 'text/html; charset=utf-8')
                ->header('X-Served-By', 'EcoHost-Node/' . $promotedNode->name)
                ->header('X-EcoHost-Node-Id', (string) $promotedNode->id)
                ->header('X-EcoHost-Failover', 'failover-promoted');
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $this->logService->recordAccess($website, $request, 502, $durationMs, "Failover Error: " . $e->getMessage());
            return response("Failover node communication error: " . $e->getMessage(), 502);
        }
    }
}
