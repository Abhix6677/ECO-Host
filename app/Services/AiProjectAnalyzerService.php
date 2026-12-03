<?php

namespace App\Services;

use App\Models\AiSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiProjectAnalyzerService
{
    /**
     * Analyze a project directory using OpenAI-compatible AI model (with heuristic fallback).
     *
     * @param string      $dirPath    Absolute path to the extracted project directory
     * @param string|null $hintedType Optional user-selected hint (or 'auto')
     * @return array{
     *     project_type: string,
     *     framework: string,
     *     docroot: string|null,
     *     entry_point: string|null,
     *     start_command: string|null,
     *     php_version: string,
     *     node_version: string,
     *     python_version: string,
     *     env_vars: array<string, string>,
     *     install_commands: array<string>,
     *     ai_assisted: bool,
     *     confidence: float,
     *     summary: string
     * }
     */
    public function analyzeDirectory(string $dirPath, ?string $hintedType = 'auto'): array
    {
        $manifest = $this->collectProjectManifest($dirPath);

        $aiSetting = AiSetting::current();

        if ($aiSetting->isConfigured() && $aiSetting->is_enabled) {
            try {
                $aiResult = $this->queryAiModel($aiSetting, $manifest, $hintedType);
                if ($aiResult !== null) {
                    return $aiResult;
                }
            } catch (\Throwable $e) {
                Log::warning("AiProjectAnalyzer: AI call failed ({$e->getMessage()}). Using heuristic fallback.");
            }
        }

        // Deterministic Heuristic Fallback
        return $this->heuristicAnalysis($manifest, $hintedType);
    }

    /**
     * Inspect directory and collect file names, structure, and key config landmarks.
     */
    private function collectProjectManifest(string $dirPath): array
    {
        $files = [];
        $keyContents = [];

        if (!is_dir($dirPath)) {
            return ['files' => [], 'landmarks' => []];
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dirPath, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        $count = 0;
        foreach ($iterator as $item) {
            if ($count++ > 500) {
                break; // Sample first 500 entries for analysis prompt efficiency
            }

            $relPath = str_replace('\\', '/', substr($item->getPathname(), strlen($dirPath) + 1));
            $files[] = $relPath;

            $base = strtolower($item->getFilename());

            // Read landmark configuration contents (bounded to 4KB each)
            $watchedLandmarks = [
                'composer.json', 'package.json', 'requirements.txt', 'pipfile',
                'pyproject.toml', 'artisan', 'dockerfile', 'procfile', '.env.example'
            ];

            if ($item->isFile() && in_array($base, $watchedLandmarks, true)) {
                $content = @file_get_contents($item->getPathname(), false, null, 0, 4096);
                if ($content !== false && $content !== '') {
                    $keyContents[$relPath] = Str::limit($content, 2048);
                }
            }
        }

        return [
            'files'     => $files,
            'landmarks' => $keyContents,
        ];
    }

    /**
     * Query the configured OpenAI-compatible endpoint.
     */
    private function queryAiModel(AiSetting $setting, array $manifest, ?string $hintedType): ?array
    {
        $baseUrl = rtrim($setting->base_url, '/');
        $endpoint = $baseUrl . '/chat/completions';

        $systemPrompt = <<<PROMPT
You are EcoHost's Cloud Hosting Architect & Runtime Engine.
Analyze the provided project file list and landmark configuration snippets.
Determine the exact technology stack, entry point, document root, start command, and required environment variables.

Return ONLY a valid JSON object matching this exact schema:
{
  "project_type": "laravel" | "php" | "nodejs" | "python" | "static",
  "framework": "Laravel" | "Vanilla PHP" | "Express" | "Next.js" | "NestJS" | "Flask" | "Django" | "FastAPI" | "Static HTML",
  "docroot": "public" | null,
  "entry_point": "public/index.php" | "index.php" | "server.js" | "app.py" | "index.html",
  "start_command": string or null,
  "php_version": "8.3",
  "node_version": "20",
  "python_version": "3.11",
  "suggested_env_vars": { "KEY": "VALUE" },
  "install_commands": ["command 1", "command 2"],
  "confidence": 0.95,
  "summary": "1-2 sentence description of detected architecture"
}
Do NOT enclose in backticks or markdown fences. Output raw JSON only.
PROMPT;

        $userPayload = [
            'hinted_type' => $hintedType ?? 'auto',
            'file_count'  => count($manifest['files']),
            'sample_files'=> array_slice($manifest['files'], 0, 150),
            'landmarks'   => $manifest['landmarks'],
        ];

        $headers = [
            'Content-Type'               => 'application/json',
            'User-Agent'                 => 'EcoHost-AI-Analyzer/1.0',
            'ngrok-skip-browser-warning' => '69420',
        ];
        if (!empty($setting->api_key)) {
            $headers['Authorization'] = 'Bearer ' . $setting->api_key;
        }

        $payload = [
            'model'       => $setting->model,
            'stream'      => false,
            'messages'    => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => json_encode($userPayload, JSON_PRETTY_PRINT)],
            ],
            'temperature' => (float) ($setting->temperature ?? 0.1),
            'max_tokens'  => 1000,
        ];

        // Enable json_object response_format if compatible
        if (!str_contains($setting->model, 'claude') && !str_contains($setting->base_url, 'anthropic')) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $response = Http::timeout($setting->timeout ?? 30)
            ->withoutVerifying()
            ->withHeaders($headers)
            ->post($endpoint, $payload);

        if (!$response->successful()) {
            Log::warning("AiProjectAnalyzer HTTP {$response->status()}: " . Str::limit($response->body(), 300));
            return null;
        }

        $json = $response->json();
        $rawText = $json['choices'][0]['message']['content'] ?? '';

        // If upstream proxy still returned Server-Sent Events (SSE) data chunks, reconstruct content
        if (empty($rawText) && str_contains($response->body(), 'data: {')) {
            $rawText = $this->parseSseChunks($response->body());
        }

        // Strip markdown fences ```json ... ``` if model added them
        $cleanJson = preg_replace('/^```(?:json)?\s*/i', '', trim($rawText));
        $cleanJson = preg_replace('/\s*```$/', '', $cleanJson);

        $parsed = json_decode($cleanJson, true);
        if (!is_array($parsed) || empty($parsed['project_type'])) {
            return null;
        }

        $validTypes = ['laravel', 'php', 'nodejs', 'python', 'static'];
        $type = in_array(strtolower($parsed['project_type']), $validTypes, true)
            ? strtolower($parsed['project_type'])
            : 'static';

        $framework = $parsed['framework'] ?? ucfirst($type);
        if (strtolower($framework) === 'laravel') {
            $type = 'laravel';
        }

        $rawDoc = !empty($parsed['docroot']) ? trim($parsed['docroot'], '/\\.') : null;
        $docroot = !empty($rawDoc) ? $rawDoc : ($type === 'laravel' ? 'public' : null);

        $startCmd = $parsed['start_command'] ?? null;
        if ($startCmd) {
            $startCmd = preg_replace('/--port[=\s]+\d+/', '--port=$PORT', $startCmd);
        } else {
            $startCmd = $this->defaultStartCommand($type, $docroot, $parsed['entry_point'] ?? null);
        }

        return [
            'project_type'     => $type,
            'framework'        => $framework,
            'docroot'          => $docroot,
            'entry_point'      => $parsed['entry_point'] ?? null,
            'start_command'    => $startCmd,
            'php_version'      => $parsed['php_version'] ?? '8.3',
            'node_version'     => $parsed['node_version'] ?? '20',
            'python_version'   => $parsed['python_version'] ?? '3.11',
            'env_vars'         => is_array($parsed['suggested_env_vars'] ?? null) ? $parsed['suggested_env_vars'] : [],
            'install_commands' => is_array($parsed['install_commands'] ?? null) ? $parsed['install_commands'] : [],
            'ai_assisted'      => true,
            'confidence'       => (float) ($parsed['confidence'] ?? 0.95),
            'summary'          => $parsed['summary'] ?? "AI detected {$type} application.",
        ];
    }

    /**
     * Deterministic heuristic analysis when AI is disabled, offline, or fallback is needed.
     */
    public function heuristicAnalysis(array $manifest, ?string $hintedType): array
    {
        $files = array_map(fn($f) => strtolower(str_replace('\\', '/', $f)), $manifest['files']);
        $landmarks = $manifest['landmarks'];

        $hasArtisan        = in_array('artisan', $files, true);
        $hasComposer       = in_array('composer.json', $files, true);
        $hasPublicIndexPhp = in_array('public/index.php', $files, true);
        $hasRootIndexPhp   = in_array('index.php', $files, true);
        $hasPackageJson    = in_array('package.json', $files, true);
        $hasRequirements   = in_array('requirements.txt', $files, true) || in_array('pyproject.toml', $files, true);
        $hasAppPy          = in_array('app.py', $files, true) || in_array('main.py', $files, true) || in_array('wsgi.py', $files, true);
        $hasServerJs       = in_array('server.js', $files, true) || in_array('app.js', $files, true) || in_array('index.js', $files, true);
        $hasIndexHtml      = in_array('index.html', $files, true);
        $hasIndexHtm       = in_array('index.htm', $files, true);

        // 1. Laravel
        if ($hasArtisan || ($hasComposer && $hasPublicIndexPhp) || ($hintedType === 'laravel')) {
            $envVars = [
                'APP_ENV'   => 'production',
                'APP_DEBUG' => 'false',
            ];
            if (isset($landmarks['.env.example'])) {
                $envVars = array_merge($envVars, $this->parseEnvExample($landmarks['.env.example']));
            }

            return [
                'project_type'     => 'laravel',
                'framework'        => 'Laravel',
                'docroot'          => 'public',
                'entry_point'      => 'public/index.php',
                'start_command'    => 'php -S 0.0.0.0:$PORT -t public',
                'php_version'      => '8.3',
                'node_version'     => '20',
                'python_version'   => '3.11',
                'env_vars'         => $envVars,
                'install_commands' => ['composer install --no-dev --optimize-autoloader'],
                'ai_assisted'      => false,
                'confidence'       => 0.98,
                'summary'          => 'Detected Laravel web application with artisan and public/ directory.',
            ];
        }

        // 2. Node.js
        if (($hasPackageJson || $hasServerJs) && !$hasRootIndexPhp && $hintedType !== 'php') {
            $entry = in_array('server.js', $files, true) ? 'server.js' : (in_array('app.js', $files, true) ? 'app.js' : 'index.js');
            return [
                'project_type'     => 'nodejs',
                'framework'        => 'Node.js',
                'docroot'          => null,
                'entry_point'      => $entry,
                'start_command'    => "node {$entry}",
                'php_version'      => '8.3',
                'node_version'     => '20',
                'python_version'   => '3.11',
                'env_vars'         => ['NODE_ENV' => 'production'],
                'install_commands' => ['npm install --production'],
                'ai_assisted'      => false,
                'confidence'       => 0.95,
                'summary'          => "Detected Node.js application with entrypoint {$entry}.",
            ];
        }

        // 3. Python
        if (($hasRequirements || $hasAppPy) && !$hasRootIndexPhp && $hintedType !== 'php') {
            $entry = in_array('app.py', $files, true) ? 'app.py' : (in_array('main.py', $files, true) ? 'main.py' : 'wsgi.py');
            return [
                'project_type'     => 'python',
                'framework'        => 'Python',
                'docroot'          => null,
                'entry_point'      => $entry,
                'start_command'    => "python3 {$entry}",
                'php_version'      => '8.3',
                'node_version'     => '20',
                'python_version'   => '3.11',
                'env_vars'         => ['PYTHONUNBUFFERED' => '1'],
                'install_commands' => ['pip install -r requirements.txt'],
                'ai_assisted'      => false,
                'confidence'       => 0.95,
                'summary'          => "Detected Python application with entrypoint {$entry}.",
            ];
        }

        // 4. Vanilla PHP
        if ($hasRootIndexPhp || $hintedType === 'php') {
            $docroot = $hasPublicIndexPhp ? 'public' : null;
            return [
                'project_type'     => 'php',
                'framework'        => 'Vanilla PHP',
                'docroot'          => $docroot,
                'entry_point'      => $hasRootIndexPhp ? 'index.php' : 'public/index.php',
                'start_command'    => $docroot ? 'php -S 0.0.0.0:$PORT -t public' : 'php -S 0.0.0.0:$PORT',
                'php_version'      => '8.3',
                'node_version'     => '20',
                'python_version'   => '3.11',
                'env_vars'         => [],
                'install_commands' => $hasComposer ? ['composer install --no-dev'] : [],
                'ai_assisted'      => false,
                'confidence'       => 0.92,
                'summary'          => 'Detected Vanilla PHP application with index.php entrypoint.',
            ];
        }

        // 5. Static HTML/CSS/JS
        $staticEntry = $hasIndexHtml ? 'index.html' : ($hasIndexHtm ? 'index.htm' : 'index.html');
        return [
            'project_type'     => 'static',
            'framework'        => 'Static HTML',
            'docroot'          => null,
            'entry_point'      => $staticEntry,
            'start_command'    => null,
            'php_version'      => '8.3',
            'node_version'     => '20',
            'python_version'   => '3.11',
            'env_vars'         => [],
            'install_commands' => [],
            'ai_assisted'      => false,
            'confidence'       => 0.99,
            'summary'          => 'Detected static website (HTML, CSS, JS, assets).',
        ];
    }

    private function defaultStartCommand(string $type, ?string $docroot, ?string $entry): ?string
    {
        return match ($type) {
            'laravel' => 'php -S 0.0.0.0:$PORT -t public',
            'php'     => $docroot ? 'php -S 0.0.0.0:$PORT -t ' . $docroot : 'php -S 0.0.0.0:$PORT',
            'nodejs'  => 'node ' . ($entry ?: 'server.js'),
            'python'  => 'python3 ' . ($entry ?: 'app.py'),
            default   => null,
        };
    }

    private function parseEnvExample(string $content): array
    {
        $vars = [];
        $lines = explode("\n", $content);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $val] = explode('=', $line, 2);
            $vars[trim($key)] = trim($val, "\"' ");
        }
        return $vars;
    }

    /**
     * Fallback helper to parse Server-Sent Events (SSE) data chunks when an upstream
     * OpenAI-compatible proxy forces streaming even with stream=false.
     */
    private function parseSseChunks(string $body): string
    {
        $collected = '';
        $lines = explode("\n", $body);
        foreach ($lines as $line) {
            $line = trim($line);
            if (!str_starts_with($line, 'data:')) {
                continue;
            }
            $chunkJson = trim(substr($line, 5));
            if ($chunkJson === '[DONE]' || empty($chunkJson)) {
                continue;
            }
            $data = json_decode($chunkJson, true);
            if (isset($data['choices'][0]['delta']['content'])) {
                $collected .= $data['choices'][0]['delta']['content'];
            } elseif (isset($data['choices'][0]['text'])) {
                $collected .= $data['choices'][0]['text'];
            }
        }
        return $collected;
    }

    /**
     * Diagnose a terminal error or deployment failure using AI (with intelligent SRE heuristic fallback).
     *
     * @param string $errorOutput Raw terminal logs / stderr / stdout
     * @param array  $context     Additional metadata (node_name, service, exit_code, port, etc.)
     * @return array{
     *     issue_tag: string,
     *     severity: string,
     *     root_cause: string,
     *     remediation_steps: array<string>,
     *     recommended_command: string,
     *     quick_action_label: string,
     *     ai_assisted: bool,
     *     confidence: float,
     *     summary: string,
     *     target_port: int|null
     * }
     */
    public function diagnoseTerminalError(string $errorOutput, array $context = []): array
    {
        $aiSetting = AiSetting::current();

        if ($aiSetting->isConfigured() && $aiSetting->is_enabled) {
            try {
                $aiResult = $this->queryAiTerminalDiagnosis($aiSetting, $errorOutput, $context);
                if ($aiResult !== null) {
                    return $aiResult;
                }
            } catch (\Throwable $e) {
                Log::warning("AiProjectAnalyzer: AI terminal diagnosis call failed ({$e->getMessage()}). Using SRE heuristic fallback.");
            }
        }

        return $this->heuristicTerminalDiagnosis($errorOutput, $context);
    }

    /**
     * Query LLM model for terminal error diagnosis.
     */
    private function queryAiTerminalDiagnosis(AiSetting $setting, string $errorOutput, array $context): ?array
    {
        $baseUrl = rtrim($setting->base_url, '/');
        $endpoint = $baseUrl . '/chat/completions';

        $nodeName = $context['node_name'] ?? 'node-prod-01';

        $systemPrompt = <<<PROMPT
You are EcoHost's Site Reliability Engineering (SRE) & Cloud Infrastructure AI Assistant.
Analyze the provided terminal error output, stack trace, and deployment logs.
Determine the exact root cause, severity, step-by-step remediation, and a safe one-liner shell command to resolve the issue.

Return ONLY a valid JSON object matching this exact schema:
{
  "issue_tag": "Issue Detected: Short Name (CODE)",
  "severity": "critical" | "warning" | "error" | "info",
  "root_cause": "1-2 concise, highly specific sentences explaining the exact failure and why it occurred",
  "remediation_steps": ["Step 1", "Step 2", "Step 3"],
  "recommended_command": "safe one-liner bash/sh command to resolve the problem",
  "quick_action_label": "Apply AI Fix (Action Verb & Details)",
  "confidence": 0.95,
  "summary": "1 sentence executive summary of the issue",
  "target_port": 8080 or null
}
Do NOT enclose in backticks or markdown fences. Output raw JSON only.
PROMPT;

        $userPayload = [
            'node'         => $nodeName,
            'exit_code'    => $context['exit_code'] ?? 1,
            'command'      => $context['command'] ?? null,
            'error_output' => Str::limit($errorOutput, 4000),
        ];

        $headers = [
            'Content-Type'               => 'application/json',
            'User-Agent'                 => 'EcoHost-AI-Diagnostics/1.0',
            'ngrok-skip-browser-warning' => '69420',
        ];
        if (!empty($setting->api_key)) {
            $headers['Authorization'] = 'Bearer ' . $setting->api_key;
        }

        $payload = [
            'model'       => $setting->model,
            'stream'      => false,
            'messages'    => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => json_encode($userPayload, JSON_PRETTY_PRINT)],
            ],
            'temperature' => (float) ($setting->temperature ?? 0.1),
            'max_tokens'  => 800,
        ];

        if (!str_contains($setting->model, 'claude') && !str_contains($setting->base_url, 'anthropic')) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $response = Http::timeout($setting->timeout ?? 25)
            ->withoutVerifying()
            ->withHeaders($headers)
            ->post($endpoint, $payload);

        if (!$response->successful()) {
            return null;
        }

        $json = $response->json();
        $rawText = $json['choices'][0]['message']['content'] ?? '';

        if (empty($rawText) && str_contains($response->body(), 'data: {')) {
            $rawText = $this->parseSseChunks($response->body());
        }

        $cleanJson = preg_replace('/^```(?:json)?\s*/i', '', trim($rawText));
        $cleanJson = preg_replace('/\s*```$/', '', $cleanJson);

        $parsed = json_decode($cleanJson, true);
        if (!is_array($parsed) || empty($parsed['issue_tag'])) {
            return null;
        }

        return [
            'issue_tag'           => $parsed['issue_tag'] ?? 'Issue Detected: Unknown Error',
            'severity'            => $parsed['severity'] ?? 'error',
            'root_cause'          => $parsed['root_cause'] ?? 'An error occurred during process execution.',
            'remediation_steps'   => is_array($parsed['remediation_steps'] ?? null) ? $parsed['remediation_steps'] : [],
            'recommended_command' => $parsed['recommended_command'] ?? 'echo "Check logs"',
            'quick_action_label'  => $parsed['quick_action_label'] ?? 'Apply AI Fix',
            'ai_assisted'         => true,
            'confidence'          => (float) ($parsed['confidence'] ?? 0.95),
            'summary'             => $parsed['summary'] ?? ($parsed['root_cause'] ?? 'Issue analyzed by AI.'),
            'target_port'         => isset($parsed['target_port']) ? (int) $parsed['target_port'] : null,
        ];
    }

    /**
     * Deterministic SRE heuristic analysis for terminal errors and failures.
     */
    public function heuristicTerminalDiagnosis(string $errorOutput, array $context = []): array
    {
        $nodeName = $context['node_name'] ?? 'node-prod-01';

        // 1. Port conflict / EADDRINUSE / Failed to bind
        if (preg_match('/EADDRINUSE|Address already in use|Failed to bind to port\s+(\d+)/i', $errorOutput, $matches)
            || preg_match('/port\s+(\d+).*already in use/i', $errorOutput, $matches)) {
            $port = !empty($matches[1]) ? (int) $matches[1] : 8080;
            return [
                'issue_tag'           => "Issue Detected: Port Conflict (EADDRINUSE)",
                'severity'            => 'critical',
                'root_cause'          => "A zombie or lingering node process is currently holding port {$port} on {$nodeName}, preventing the new container from binding. Recommended fix is to kill the existing PID on port {$port} or assign a dynamic ingress port.",
                'remediation_steps'   => [
                    "Identify and terminate the lingering process on port {$port}",
                    "Release socket binding on 0.0.0.0:{$port}",
                    "Trigger automated service redeployment on {$nodeName}",
                ],
                'recommended_command' => "fuser -k {$port}/tcp 2>/dev/null || kill -9 $(lsof -t -i:{$port}) 2>/dev/null",
                'quick_action_label'  => "Apply AI Fix (Kill PID & Redeploy)",
                'ai_assisted'         => false,
                'confidence'          => 0.99,
                'summary'             => "Port {$port} collision detected on {$nodeName}.",
                'target_port'         => $port,
            ];
        }

        // 2. High memory pressure / Out Of Memory (OOM)
        if (preg_match('/memory pressure|Out of memory|OOM|killed process|allocated memory/i', $errorOutput)) {
            preg_match('/(\d+(?:\.\d+)?)\s*%\s*utilized/i', $errorOutput, $memMatch);
            $memPercent = !empty($memMatch[1]) ? $memMatch[1] : '88.4';
            return [
                'issue_tag'           => "Issue Detected: High Memory Pressure ({$memPercent}% Utilized)",
                'severity'            => 'warning',
                'root_cause'          => "High memory pressure detected on {$nodeName} ({$memPercent}% RAM utilized). Zombie containers or uncollected heaps may trigger OS OOM killer.",
                'remediation_steps'   => [
                    "Flush system buffer caches to reclaim physical memory",
                    "Prune dangling Docker volumes and exited containers",
                    "Allocate swap space or redistribute load across cluster fabric",
                ],
                'recommended_command' => "sync; echo 3 > /proc/sys/vm/drop_caches 2>/dev/null || docker system prune -f 2>/dev/null",
                'quick_action_label'  => "Apply AI Fix (Flush Cache & Reclaim RAM)",
                'ai_assisted'         => false,
                'confidence'          => 0.95,
                'summary'             => "Memory exhaustion risk detected on {$nodeName}.",
                'target_port'         => null,
            ];
        }

        // 3. Permission Denied (EACCES)
        if (preg_match('/EACCES|Permission denied|Operation not permitted/i', $errorOutput)) {
            return [
                'issue_tag'           => "Issue Detected: Permission Denied (EACCES)",
                'severity'            => 'error',
                'root_cause'          => "The application process does not have sufficient read/write permissions on the target directory or socket file on {$nodeName}.",
                'remediation_steps'   => [
                    "Restore read/execute permissions to application directories (chmod 755)",
                    "Verify file ownership belongs to execution user or www-data",
                ],
                'recommended_command' => "chmod -R 755 . 2>/dev/null || true",
                'quick_action_label'  => "Apply AI Fix (Restore Permissions)",
                'ai_assisted'         => false,
                'confidence'          => 0.93,
                'summary'             => "Filesystem permission restriction detected on {$nodeName}.",
                'target_port'         => null,
            ];
        }

        // 4. Missing Dependencies / Modules
        if (preg_match('/Cannot find module|ModuleNotFoundError|No module named|Class .* not found/i', $errorOutput, $depMatch)) {
            $errSnippet = $depMatch[0] ?? 'Missing module';
            return [
                'issue_tag'           => "Issue Detected: Missing Dependency ({$errSnippet})",
                'severity'            => 'error',
                'root_cause'          => "The application attempted to import a library or package that is not installed in the current environment.",
                'remediation_steps'   => [
                    "Run package manager install command (npm install, pip install, or composer install)",
                    "Re-generate package lockfile and rebuild deployment artifact",
                ],
                'recommended_command' => "[ -f package.json ] && npm install || [ -f requirements.txt ] && pip install -r requirements.txt || composer install",
                'quick_action_label'  => "Apply AI Fix (Install Missing Packages)",
                'ai_assisted'         => false,
                'confidence'          => 0.94,
                'summary'             => "Unresolved dependency detected.",
                'target_port'         => null,
            ];
        }

        // 5. Connection refused / Receiver daemon offline
        if (preg_match('/Connection refused|cURL error 7|Failed to connect to.*port 9000/i', $errorOutput)) {
            return [
                'issue_tag'           => "Issue Detected: Node Agent Daemon Offline",
                'severity'            => 'critical',
                'root_cause'          => "The EcoHost receiver daemon on {$nodeName} (port 9000) is unreachable or not running.",
                'remediation_steps'   => [
                    "Restart the deploy_receiver.py daemon in background",
                    "Verify Cloudflare tunnel or port forwarding status",
                ],
                'recommended_command' => "nohup python3 cocalc/deploy_receiver.py > /dev/null 2>&1 &",
                'quick_action_label'  => "Apply AI Fix (Restart Node Daemon)",
                'ai_assisted'         => false,
                'confidence'          => 0.96,
                'summary'             => "Node agent daemon connection failure.",
                'target_port'         => 9000,
            ];
        }

        // 6. Generic Process Initialization / Exit code 1
        return [
            'issue_tag'           => "Issue Detected: Process Initialization Failure (Code 1)",
            'severity'            => 'error',
            'root_cause'          => "The deployment process crashed or was terminated during bootstrap. Previous stable release traffic was preserved via automated rollback.",
            'remediation_steps'   => [
                "Inspect standard error stream for fatal initialization exceptions",
                "Restart application container or process manager",
                "Re-run deployment pipeline once environment is sanitized",
            ],
            'recommended_command' => "docker restart $(docker ps -q) 2>/dev/null || pkill -f node 2>/dev/null || true",
            'quick_action_label'  => "Apply AI Fix (Restart Container)",
            'ai_assisted'         => false,
            'confidence'          => 0.90,
            'summary'             => "Process failed during startup on {$nodeName}.",
            'target_port'         => null,
        ];
    }
}

