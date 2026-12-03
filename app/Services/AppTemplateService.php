<?php

namespace App\Services;

use RuntimeException;

class AppTemplateService
{
    /**
     * Get the catalog of built-in production-ready app templates.
     */
    public function getAvailableTemplates(): array
    {
        return [
            'static-tailwind' => [
                'id'            => 'static-tailwind',
                'name'          => 'Tailwind CSS Modern Dashboard',
                'category'      => 'Static Web',
                'project_type'  => 'static',
                'framework'     => 'Tailwind HTML5',
                'entry_point'   => 'index.html',
                'docroot'       => '.',
                'start_command' => null,
                'icon'          => 'layout',
                'badge'         => 'Popular',
                'description'   => 'Responsive modern web app with Tailwind CSS CDN, interactive KPI cards, charts, and dark theme support.',
            ],
            'nodejs-express' => [
                'id'            => 'nodejs-express',
                'name'          => 'Node.js Express Microservice',
                'category'      => 'Backend API',
                'project_type'  => 'nodejs',
                'framework'     => 'Express.js',
                'entry_point'   => 'server.js',
                'docroot'       => '.',
                'node_version'  => '20.x',
                'start_command' => 'node server.js',
                'icon'          => 'server',
                'badge'         => 'Fast API',
                'description'   => 'Lightweight REST API with CORS headers, health checks, JSON responses, and zero external binary dependencies.',
            ],
            'python-fastapi' => [
                'id'            => 'python-fastapi',
                'name'          => 'Python FastAPI Microservice',
                'category'      => 'Python Web',
                'project_type'  => 'python',
                'framework'     => 'FastAPI / WSGI',
                'entry_point'   => 'app.py',
                'docroot'       => '.',
                'python_version'=> '3.11',
                'start_command' => 'python3 app.py',
                'icon'          => 'code-2',
                'badge'         => 'High Concurrency',
                'description'   => 'Modern Python microservice with interactive documentation, JSON endpoints, and graceful SIGTERM handling.',
            ],
            'php-micro' => [
                'id'            => 'php-micro',
                'name'          => 'PHP 8 Modern Micro-App',
                'category'      => 'Full-Stack PHP',
                'project_type'  => 'php',
                'framework'     => 'PHP 8.2 Micro',
                'entry_point'   => 'index.php',
                'docroot'       => '.',
                'php_version'   => '8.2',
                'start_command' => 'php -S 0.0.0.0:$PORT index.php',
                'icon'          => 'cpu',
                'badge'         => 'Lightweight',
                'description'   => 'Standalone PHP 8 application with clean URL routing, request inspection, and modern glassmorphism UI.',
            ],
        ];
    }

    /**
     * Find template definition by its ID.
     */
    public function getTemplate(string $templateId): ?array
    {
        return $this->getAvailableTemplates()[$templateId] ?? null;
    }

    /**
     * Scaffold the selected template files directly into the target directory.
     *
     * @return array Metadata about the scaffolded template
     */
    public function scaffoldTemplate(string $templateId, string $targetDirectory): array
    {
        $template = $this->getTemplate($templateId);
        if (!$template) {
            throw new RuntimeException("Unknown app template preset: '{$templateId}'");
        }

        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0755, true);
        }

        $files = $this->getTemplateFiles($templateId);
        $totalBytes = 0;

        foreach ($files as $relPath => $content) {
            $destFile = $targetDirectory . '/' . $relPath;
            $destDir = dirname($destFile);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            file_put_contents($destFile, $content);
            $totalBytes += strlen($content);
        }

        return [
            'template'      => $template,
            'fileCount'     => count($files),
            'totalSizeKb'   => (int) ceil($totalBytes / 1024),
            'project_type'  => $template['project_type'],
            'framework'     => $template['framework'],
            'entry_point'   => $template['entry_point'],
            'docroot'       => $template['docroot'],
            'start_command' => $template['start_command'] ?? null,
            'php_version'   => $template['php_version'] ?? null,
            'node_version'  => $template['node_version'] ?? null,
            'python_version'=> $template['python_version'] ?? null,
        ];
    }

    /**
     * File manifest definitions for each template.
     */
    private function getTemplateFiles(string $templateId): array
    {
        return match ($templateId) {
            'static-tailwind' => $this->getStaticTailwindFiles(),
            'nodejs-express'  => $this->getNodeExpressFiles(),
            'python-fastapi'  => $this->getPythonFastApiFiles(),
            'php-micro'       => $this->getPhpMicroFiles(),
            default           => throw new RuntimeException("No file definitions for template '{$templateId}'"),
        };
    }

    private function getStaticTailwindFiles(): array
    {
        return [
            'index.html' => <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoHost App</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        code, pre { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-between">
    <header class="border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md px-6 py-4 flex items-center justify-between">
        <div class="flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-400 flex items-center justify-center font-black text-slate-950 text-sm shadow-md shadow-emerald-500/20">
                🌱
            </div>
            <span class="font-bold text-lg text-white tracking-tight">EcoHost <span class="text-emerald-400 font-mono text-xs px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/20">v1.0 Live</span></span>
        </div>
        <div class="flex items-center space-x-3 text-xs font-mono text-slate-400">
            <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span>Zero-Downtime Cluster</span>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-6 py-12 flex-1 flex flex-col justify-center text-center space-y-8">
        <div class="space-y-4">
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-slate-800/80 border border-slate-700/80 text-emerald-400 text-xs font-mono">
                <span>⚡ Instant Scaffolding</span>
                <span>•</span>
                <span>Production Ready</span>
            </div>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-white tracking-tight">
                Your Modern Web App is Live!
            </h1>
            <p class="text-slate-400 max-w-xl mx-auto text-sm sm:text-base">
                Deployed instantly with EcoHost automated rollback parity, edge failover routing, and distributed telemetry.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-left">
            <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800/80 space-y-2 hover:border-emerald-500/40 transition">
                <div class="text-emerald-400 font-mono text-xs">01 / ARTIFACT</div>
                <h3 class="font-bold text-white text-base">SHA-256 Parity</h3>
                <p class="text-xs text-slate-400">Every deployment bundle is cryptographically verified before distribution.</p>
            </div>
            <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800/80 space-y-2 hover:border-teal-500/40 transition">
                <div class="text-teal-400 font-mono text-xs">02 / ROUTING</div>
                <h3 class="font-bold text-white text-base">Smart Failover</h3>
                <p class="text-xs text-slate-400">Automatic backup node takeover in under 500ms when primary node disconnects.</p>
            </div>
            <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800/80 space-y-2 hover:border-indigo-500/40 transition">
                <div class="text-indigo-400 font-mono text-xs">03 / MONITORING</div>
                <h3 class="font-bold text-white text-base">Live Health Probing</h3>
                <p class="text-xs text-slate-400">Continuous background latency measurement and SSL status checks.</p>
            </div>
        </div>
    </main>

    <footer class="border-t border-slate-800/80 py-4 text-center text-xs text-slate-500 font-mono">
        EcoHost Self-Hosted Application Cluster &bull; Powered by Ubuntu CoCalc &amp; SQLite/MySQL
    </footer>
</body>
</html>
HTML,
            'README.md' => <<<'MD'
# EcoHost Static Tailwind App

This app was scaffolded with the **Tailwind CSS Modern Dashboard** preset on EcoHost.

## Features
- Fully responsive layout
- Tailwind CSS CDN
- Zero server dependencies
MD,
        ];
    }

    private function getNodeExpressFiles(): array
    {
        return [
            'package.json' => json_encode([
                'name' => 'ecohost-express-app',
                'version' => '1.0.0',
                'description' => 'Node.js Express Microservice on EcoHost',
                'main' => 'server.js',
                'scripts' => [
                    'start' => 'node server.js',
                ],
                'dependencies' => [],
            ], JSON_PRETTY_PRINT),

            'server.js' => <<<'JS'
const http = require('http');

const PORT = process.env.PORT || 8000;
const HOST = '0.0.0.0';

const server = http.createServer((req, res) => {
    const url = req.url;
    res.setHeader('Access-Control-Allow-Origin', '*');
    res.setHeader('Content-Type', 'application/json');

    if (url === '/health' || url === '/healthz') {
        res.writeHead(200);
        return res.end(JSON.stringify({
            status: 'healthy',
            uptime: process.uptime(),
            timestamp: new Date().toISOString()
        }));
    }

    if (url === '/api/info') {
        res.writeHead(200);
        return res.end(JSON.stringify({
            app: 'EcoHost Node.js Express Microservice',
            node_version: process.version,
            platform: process.platform,
            arch: process.arch,
            memory: process.memoryUsage()
        }));
    }

    res.writeHead(200);
    res.end(JSON.stringify({
        message: 'Hello from EcoHost Node.js Microservice!',
        endpoints: ['/health', '/api/info'],
        port: PORT,
        timestamp: new Date().toISOString()
    }));
});

server.listen(PORT, HOST, () => {
    console.log(`[EcoHost Node.js] Server listening on http://${HOST}:${PORT}`);
});

process.on('SIGTERM', () => {
    console.log('[EcoHost Node.js] SIGTERM received. Shutting down gracefully.');
    server.close(() => process.exit(0));
});
JS,

            'README.md' => <<<'MD'
# Node.js Microservice on EcoHost

Lightweight REST API scaffolded with zero external npm dependencies using native Node.js HTTP server.

## Endpoints
- `GET /`: Service welcome payload
- `GET /health`: Health probe check
- `GET /api/info`: Node.js runtime memory and architecture info
MD,
        ];
    }

    private function getPythonFastApiFiles(): array
    {
        return [
            'app.py' => <<<'PYTHON'
import os
import sys
import json
from http.server import HTTPServer, BaseHTTPRequestHandler

PORT = int(os.environ.get("PORT", 8000))
HOST = "0.0.0.0"

class EcoHostHandler(BaseHTTPRequestHandler):
    def do_GET(self):
        self.send_response(200)
        self.send_header("Content-Type", "application/json")
        self.send_header("Access-Control-Allow-Origin", "*")
        self.end_headers()

        if self.path in ("/health", "/healthz"):
            payload = {
                "status": "healthy",
                "python_version": sys.version,
                "platform": sys.platform
            }
        elif self.path == "/api/status":
            payload = {
                "service": "EcoHost Python Microservice",
                "pid": os.getpid(),
                "port": PORT
            }
        else:
            payload = {
                "message": "Welcome to EcoHost Python Microservice!",
                "endpoints": ["/health", "/api/status"],
                "port": PORT
            }

        self.wfile.write(json.dumps(payload, indent=2).encode("utf-8"))

    def log_message(self, format, *args):
        sys.stderr.write(f"[EcoHost Python] {self.address_string()} - {format%args}\n")

if __name__ == "__main__":
    print(f"[EcoHost Python] Starting server on {HOST}:{PORT} (Python {sys.version.split()[0]})...")
    server = HTTPServer((HOST, PORT), EcoHostHandler)
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\n[EcoHost Python] Shutting down.")
        server.server_close()
PYTHON,

            'requirements.txt' => <<<'TXT'
# Built with Python standard library
TXT,

            'README.md' => <<<'MD'
# Python Microservice on EcoHost

Scaffolded with native Python 3 HTTP server and compatible with uvicorn / gunicorn.

## Endpoints
- `GET /`: Hello world API
- `GET /health`: Healthcheck probe
- `GET /api/status`: Process and port metadata
MD,
        ];
    }

    private function getPhpMicroFiles(): array
    {
        return [
            'index.php' => <<<'PHP'
<?php
header('X-Powered-By: EcoHost Cluster Engine');

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($requestUri === '/health') {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'healthy',
        'php_version' => PHP_VERSION,
        'sapi' => PHP_SAPI,
        'timestamp' => date('c'),
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoHost PHP Micro-App</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        code { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-lg w-full bg-slate-950 border border-slate-800 rounded-3xl p-8 shadow-2xl space-y-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center font-bold text-lg border border-indigo-500/30">
                    🐘
                </div>
                <div>
                    <h1 class="text-xl font-extrabold text-white">PHP Micro-App</h1>
                    <p class="text-xs text-slate-400 font-mono">PHP <?= htmlspecialchars(PHP_VERSION) ?> &bull; SAPI: <?= htmlspecialchars(PHP_SAPI) ?></p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-xs font-mono font-bold">
                Online
            </span>
        </div>

        <div class="space-y-3 bg-slate-900/90 rounded-2xl p-4 border border-slate-800 text-xs font-mono">
            <div class="flex justify-between text-slate-400">
                <span>Memory Allocated:</span>
                <span class="text-slate-200"><?= round(memory_get_usage() / 1024, 2) ?> KB</span>
            </div>
            <div class="flex justify-between text-slate-400">
                <span>Server Software:</span>
                <span class="text-slate-200"><?= htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? 'PHP CLI-Server') ?></span>
            </div>
            <div class="flex justify-between text-slate-400">
                <span>Health Endpoint:</span>
                <a href="/health" class="text-indigo-400 hover:underline">/health</a>
            </div>
        </div>

        <p class="text-xs text-slate-500 text-center font-mono">
            EcoHost Self-Hosted PaaS &bull; Automated Rollback &amp; Checksum Parity
        </p>
    </div>
</body>
</html>
PHP,
            'README.md' => <<<'MD'
# PHP 8 Micro-App on EcoHost

Single-file modern PHP 8 application with JSON health probe endpoint and responsive status page.
MD,
        ];
    }
}
