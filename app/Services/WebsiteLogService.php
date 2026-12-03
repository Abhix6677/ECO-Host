<?php

namespace App\Services;

use App\Models\Node;
use App\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WebsiteLogService
{
    private string $logDirectory;

    public function __construct(
        private CoCalcReceiverService $cocalcService
    ) {
        $this->logDirectory = storage_path('app/site_logs');
        $this->ensureDirectory();
    }

    private function ensureDirectory(): void
    {
        if (!is_dir($this->logDirectory)) {
            @mkdir($this->logDirectory, 0755, true);
        }
    }

    public function getLogFilePath(Website $website): string
    {
        return $this->logDirectory . DIRECTORY_SEPARATOR . $website->uuid . '.log';
    }

    /**
     * Record an incoming visitor HTTP request into the website's live log file.
     */
    public function recordAccess(
        Website $website,
        Request $request,
        int $statusCode,
        int $durationMs = 0,
        string $source = 'Local Gateway'
    ): void {
        try {
            $this->ensureDirectory();
            $logFile = $this->getLogFilePath($website);

            $timestamp = now()->format('Y-m-d H:i:s');
            $method    = strtoupper($request->method());
            $uri       = $request->getRequestUri() ?: ('/' . ltrim($request->path(), '/'));
            $ip        = $request->ip() ?: '127.0.0.1';

            $statusText = match (true) {
                $statusCode >= 200 && $statusCode < 300 => 'OK',
                $statusCode >= 300 && $statusCode < 400 => 'REDIRECT',
                $statusCode === 404                     => 'NOT FOUND',
                $statusCode >= 400 && $statusCode < 500 => 'CLIENT ERR',
                $statusCode >= 500                      => 'SERVER ERR',
                default                                 => 'STATUS',
            };

            $entry = sprintf(
                "[%s] HTTP %s %s -> %d %s (%dms) | IP: %s | via %s\n",
                $timestamp,
                $method,
                $uri,
                $statusCode,
                $statusText,
                $durationMs,
                $ip,
                $source
            );

            file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);

            // Keep log file bounded to last 500 lines to prevent memory/disk bloat
            $this->trimLogFile($logFile, 500);

        } catch (\Throwable $e) {
            Log::debug("WebsiteLogService: Failed to record access log: " . $e->getMessage());
        }
    }

    /**
     * Record a system or health check event into the live stream.
     */
    public function recordEvent(Website $website, string $message, string $category = 'SYSTEM'): void
    {
        try {
            $this->ensureDirectory();
            $logFile = $this->getLogFilePath($website);
            $timestamp = now()->format('Y-m-d H:i:s');
            $entry = sprintf("[%s] [%s] %s\n", $timestamp, strtoupper($category), $message);
            file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
            $this->trimLogFile($logFile, 500);
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    /**
     * Get array of recent visitor logs from local file and remote receiver.
     */
    public function getVisitorLogs(Website $website, int $limit = 50): array
    {
        $localLogs = [];
        $logFile = $this->getLogFilePath($website);

        if (file_exists($logFile)) {
            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                $localLogs = array_slice($lines, -$limit);
            }
        }

        // Also fetch any remote visitor logs from active node receiver if available
        $remoteLogs = $this->cocalcService->getSiteVisitorLogs($website);

        $merged = array_unique(array_merge($localLogs, $remoteLogs));
        return array_values(array_slice($merged, -$limit));
    }

    /**
     * Fast live endpoint health probe.
     */
    public function checkLiveEndpoint(Website $website): array
    {
        $targetUrl = $website->getWorldwideLiveUrl();

        if (empty($targetUrl)) {
            return [
                'checked'    => false,
                'status'     => 'Not Deployed',
                'online'     => false,
                'latency_ms' => null,
                'status_code'=> null,
            ];
        }

        $start = microtime(true);
        try {
            $resp = Http::timeout(2.5)->withoutVerifying()->get($targetUrl);
            $latencyMs = (int) round((microtime(true) - $start) * 1000);

            return [
                'checked'     => true,
                'online'      => $resp->successful() || $resp->status() < 500,
                'status_code' => $resp->status(),
                'latency_ms'  => $latencyMs,
                'checked_at'  => now()->format('H:i:s'),
            ];
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            return [
                'checked'     => true,
                'online'      => false,
                'status_code' => 503,
                'latency_ms'  => $latencyMs,
                'error'       => $e->getMessage(),
                'checked_at'  => now()->format('H:i:s'),
            ];
        }
    }

    /**
     * Generate the complete rich terminal output for the website console.
     * Exclusively focuses on live visitor traffic and HTTP access events.
     */
    public function getLiveConsoleReport(Website $website): string
    {
        $activeNode = Node::where('status', 'active')->first();
        $visitorLogs = $this->getVisitorLogs($website, 60);

        $worldwideUrl = $website->getWorldwideLiveUrl();

        $lines = [];
        $lines[] = '================================================================================';
        $lines[] = '  ECOHOST CLOUD REALTIME CONSOLE — ' . strtoupper($website->name);
        $lines[] = '  Worldwide URL  : ' . $worldwideUrl;
        if ($activeNode) {
            $lines[] = '  Active Node    : ' . $activeNode->name . ' (' . $activeNode->base_url . ')';
        }
        $lines[] = '  Console Sync   : ' . now()->format('Y-m-d H:i:s T') . ' [● LIVE]';
        $lines[] = '  Traffic Stream : Realtime Visitor HTTP Access Log';
        $lines[] = '================================================================================';
        $lines[] = '';

        // Visitor Access Stream
        if (!empty($visitorLogs)) {
            foreach ($visitorLogs as $log) {
                $lines[] = $log;
            }
        } else {
            $lines[] = '[' . now()->format('Y-m-d H:i:s') . '] [LISTENING] Web server access logger is actively listening for incoming visitor traffic...';
            $lines[] = '[' . now()->format('Y-m-d H:i:s') . '] [AWAITING]  No visitor requests recorded yet.';
            $lines[] = '[' . now()->format('Y-m-d H:i:s') . '] [TIP]       Visit your Worldwide Live URL above in any browser or phone to stream live visitor traffic here!';
        }

        return implode("\n", $lines);
    }

    /**
     * Clear local log file for website.
     */
    public function clearLogs(Website $website): bool
    {
        $logFile = $this->getLogFilePath($website);
        if (file_exists($logFile)) {
            return @unlink($logFile);
        }
        return true;
    }

    private function trimLogFile(string $filePath, int $maxLines = 500): void
    {
        if (!file_exists($filePath) || filesize($filePath) < 100000) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES);
        if ($lines !== false && count($lines) > $maxLines) {
            $trimmed = array_slice($lines, -$maxLines);
            file_put_contents($filePath, implode("\n", $trimmed) . "\n", LOCK_EX);
        }
    }
}
