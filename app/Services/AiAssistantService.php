<?php

namespace App\Services;

use App\Models\AiSetting;
use App\Models\Deployment;
use App\Models\Node;
use App\Models\TerminalSession;
use App\Models\Website;
use App\Models\WebsiteHealthProbe;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiAssistantService
{
    protected string $basePath;

    public function __construct()
    {
        $this->basePath = str_replace('\\', '/', base_path());
    }

    /**
     * Send a user query to the AI assistant with codebase exploration and terminal execution tools.
     *
     * @param string $userMessage
     * @param array $conversationHistory Array of ['role' => 'user'|'assistant', 'content' => string]
     * @param int|null $userId
     * @return array
     */
    public function chat(string $userMessage, array $conversationHistory = [], ?int $userId = null): array
    {
        $setting = AiSetting::current();

        if (!$setting->isConfigured() || !$setting->is_enabled) {
            return [
                'status' => 'error',
                'message' => 'AI Engine is currently disabled or unconfigured. Please configure your OpenAI-compatible endpoint above.',
            ];
        }

        $systemPrompt = $this->buildSystemPrompt();

        $messages = [];
        $messages[] = ['role' => 'system', 'content' => $systemPrompt];

        // Include recent conversation history (last 10 messages for context window management)
        $historySlice = array_slice($conversationHistory, -10);
        foreach ($historySlice as $entry) {
            $role = $entry['role'] ?? 'user';
            $content = $entry['content'] ?? '';
            if (in_array($role, ['user', 'assistant']) && is_string($content) && $content !== '') {
                $messages[] = [
                    'role' => $role,
                    'content' => $content,
                ];
            }
        }

        // Add current user query
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        $tools = $this->getToolsSchema();
        $activityLog = [];

        $endpoint = rtrim($setting->base_url, '/') . '/chat/completions';
        $timeout = $setting->timeout ?: 30;

        // Autonomous tool-calling loop: unrestricted execution allows AI to run as many commands as needed until completed
        $maxIterations = (int) env('AI_MAX_TOOL_STEPS', 0); // 0 or negative = unlimited (no tool step limit)
        $iteration = 0;
        $lastAssistantContent = '';

        while ($maxIterations <= 0 || $iteration < $maxIterations) {
            $iteration++;
            @set_time_limit(180);

            try {
                $headers = [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'ngrok-skip-browser-warning' => '69420',
                    'User-Agent' => 'EcoHost-AI-DevOps/1.0',
                ];

                if (!empty($setting->api_key)) {
                    $headers['Authorization'] = 'Bearer ' . $setting->api_key;
                }

                $payload = [
                    'model' => $setting->model,
                    'stream' => false,
                    'messages' => $messages,
                    'tools' => $tools,
                    'tool_choice' => 'auto',
                    'temperature' => $setting->temperature ?? 0.2,
                ];

                $response = Http::timeout($timeout)
                    ->withoutVerifying()
                    ->withHeaders($headers)
                    ->post($endpoint, $payload);

                if (!$response->successful()) {
                    Log::error("AiAssistantService HTTP {$response->status()}: " . $response->body());
                    return [
                        'status' => 'error',
                        'message' => "AI Provider returned HTTP {$response->status()}: " . Str::limit($response->body(), 250),
                        'activity' => $activityLog,
                    ];
                }

                $data = $response->json();
                $choice = $data['choices'][0] ?? null;

                // Handle SSE chunks if upstream proxy streamed despite stream=false
                if (!$choice && str_contains($response->body(), 'data: {')) {
                    $collectedText = '';
                    $collectedToolCalls = [];
                    foreach (explode("\n", $response->body()) as $line) {
                        $line = trim($line);
                        if (str_starts_with($line, 'data:') && !str_contains($line, '[DONE]')) {
                            $chunk = json_decode(trim(substr($line, 5)), true);
                            if (isset($chunk['choices'][0]['delta']['content'])) {
                                $collectedText .= $chunk['choices'][0]['delta']['content'];
                            }
                            if (isset($chunk['choices'][0]['delta']['tool_calls'])) {
                                foreach ($chunk['choices'][0]['delta']['tool_calls'] as $tc) {
                                    $idx = $tc['index'] ?? 0;
                                    if (!isset($collectedToolCalls[$idx])) {
                                        $collectedToolCalls[$idx] = [
                                            'id' => $tc['id'] ?? ('call_' . Str::random(10)),
                                            'type' => 'function',
                                            'function' => [
                                                'name' => $tc['function']['name'] ?? '',
                                                'arguments' => '',
                                            ],
                                        ];
                                    }
                                    if (isset($tc['function']['arguments'])) {
                                        $collectedToolCalls[$idx]['function']['arguments'] .= $tc['function']['arguments'];
                                    }
                                }
                            }
                        }
                    }
                    if (!empty($collectedText) || !empty($collectedToolCalls)) {
                        $choice = [
                            'message' => [
                                'content' => $collectedText,
                                'tool_calls' => array_values($collectedToolCalls),
                            ],
                        ];
                    }
                }

                if (!$choice) {
                    return [
                        'status' => 'error',
                        'message' => 'Empty response from AI provider.',
                        'activity' => $activityLog,
                    ];
                }

                $messageObj = $choice['message'] ?? [];
                $toolCalls = $messageObj['tool_calls'] ?? [];
                $assistantContent = $messageObj['content'] ?? '';
                if (!empty($assistantContent)) {
                    $lastAssistantContent = $assistantContent;
                }

                // If no tool calls requested, we have the final answer
                if (empty($toolCalls)) {
                    return [
                        'status' => 'success',
                        'reply' => $assistantContent ?: 'Command processed.',
                        'activity' => $activityLog,
                        'model' => $setting->model,
                    ];
                }

                // Add assistant's message with tool calls to conversation history
                $assistantTurn = [
                    'role' => 'assistant',
                    'content' => $assistantContent ?: '',
                    'tool_calls' => $toolCalls,
                ];
                if (!empty($messageObj['reasoning_content'])) {
                    $assistantTurn['reasoning_content'] = $messageObj['reasoning_content'];
                }
                $messages[] = $assistantTurn;

                // Execute each tool call safely
                foreach ($toolCalls as $call) {
                    $toolId = $call['id'] ?? ('call_' . Str::random(10));
                    $toolName = $call['function']['name'] ?? '';
                    $rawArgs = $call['function']['arguments'] ?? '{}';
                    $args = is_array($rawArgs) ? $rawArgs : (json_decode($rawArgs, true) ?? []);

                    $toolResult = $this->executeTool($toolName, $args, $userId);

                    $activityLog[] = [
                        'tool' => $toolName,
                        'args' => $args,
                        'summary' => $this->summarizeToolCall($toolName, $args, $toolResult),
                        'status' => isset($toolResult['error']) ? 'error' : 'success',
                    ];

                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $toolId,
                        'content' => json_encode($toolResult, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    ];
                }
            } catch (\Throwable $e) {
                Log::error("AiAssistantService exception: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
                return [
                    'status' => 'error',
                    'message' => 'AI Assistant communication error: ' . $e->getMessage(),
                    'activity' => $activityLog,
                ];
            }
        }

        // Fallback if loop ended
        return [
            'status' => 'success',
            'reply' => !empty($lastAssistantContent) ? $lastAssistantContent : ('Actions completed: ' . count($activityLog) . ' tools executed.'),
            'activity' => $activityLog,
            'model' => $setting->model,
        ];
    }

    /**
     * Dispatch and execute a recognized tool.
     */
    protected function executeTool(string $name, array $args, ?int $userId = null): array
    {
        return match ($name) {
            'list_codebase_files' => $this->toolListCodebaseFiles($args),
            'read_codebase_file' => $this->toolReadCodebaseFile($args),
            'search_codebase' => $this->toolSearchCodebase($args),
            'list_terminals' => $this->toolListTerminals($userId),
            'execute_terminal_command' => $this->toolExecuteTerminalCommand($args, $userId),
            'list_websites' => $this->toolListWebsites($args, $userId),
            'get_website_details' => $this->toolGetWebsiteDetails($args, $userId),
            'get_deployment_logs' => $this->toolGetDeploymentLogs($args, $userId),
            'check_website_health' => $this->toolCheckWebsiteHealth($args, $userId),
            'get_website_logs' => $this->toolGetWebsiteLogs($args, $userId),
            default => [
                'error' => "Unknown tool '{$name}'. Available tools: list_codebase_files, read_codebase_file, search_codebase, list_terminals, execute_terminal_command, list_websites, get_website_details, get_deployment_logs, check_website_health, get_website_logs.",
            ],
        };
    }

    /**
     * Tool: List files and directories in the codebase (strictly read-only).
     */
    protected function toolListCodebaseFiles(array $args): array
    {
        $relPath = trim($args['path'] ?? '', '/\\');
        $pattern = $args['pattern'] ?? null;
        $recursive = (bool)($args['recursive'] ?? false);

        // Path validation and traversal prevention
        if (str_contains($relPath, '..')) {
            return ['error' => 'Path traversal not allowed.'];
        }

        $fullPath = $relPath === '' ? $this->basePath : $this->basePath . '/' . $relPath;

        if (!File::exists($fullPath)) {
            return ['error' => "Path '{$relPath}' does not exist in the project."];
        }

        if (!File::isDirectory($fullPath)) {
            return [
                'type' => 'file',
                'path' => $relPath,
                'size_bytes' => File::size($fullPath),
                'modified' => date('Y-m-d H:i:s', File::lastModified($fullPath)),
            ];
        }

        $items = [];
        $ignoredDirs = ['.git', 'vendor', 'node_modules', 'storage/framework/cache', '.claude'];

        if ($recursive) {
            $allFiles = File::allFiles($fullPath);
            $count = 0;
            foreach ($allFiles as $file) {
                if ($count++ > 200) {
                    $items[] = ['notice' => 'List truncated to first 200 files. Narrow your query.'];
                    break;
                }
                $rel = str_replace('\\', '/', $file->getRelativePathname());
                $subRel = $relPath ? $relPath . '/' . $rel : $rel;

                // Check ignore list
                $shouldSkip = false;
                foreach ($ignoredDirs as $ignored) {
                    if (str_starts_with($subRel, $ignored)) {
                        $shouldSkip = true;
                        break;
                    }
                }
                if ($shouldSkip) {
                    continue;
                }

                if ($pattern && !fnmatch($pattern, $file->getFilename())) {
                    continue;
                }

                $items[] = [
                    'name' => $file->getFilename(),
                    'relative_path' => $subRel,
                    'size' => $file->getSize(),
                    'type' => 'file',
                ];
            }
        } else {
            $directories = File::directories($fullPath);
            $files = File::files($fullPath);

            foreach ($directories as $dir) {
                $dirname = basename($dir);
                if (in_array($dirname, ['.git', 'node_modules'])) {
                    continue;
                }
                $subRel = $relPath ? $relPath . '/' . $dirname : $dirname;
                $items[] = [
                    'name' => $dirname,
                    'relative_path' => $subRel,
                    'type' => 'directory',
                ];
            }

            foreach ($files as $file) {
                $filename = $file->getFilename();
                if ($pattern && !fnmatch($pattern, $filename)) {
                    continue;
                }
                $subRel = $relPath ? $relPath . '/' . $filename : $filename;
                $items[] = [
                    'name' => $filename,
                    'relative_path' => $subRel,
                    'size' => $file->getSize(),
                    'type' => 'file',
                ];
            }
        }

        return [
            'directory' => $relPath ?: '/',
            'total_items' => count($items),
            'items' => $items,
        ];
    }

    /**
     * Tool: Read file contents in the codebase (strictly read-only).
     */
    protected function toolReadCodebaseFile(array $args): array
    {
        $filePath = trim($args['file_path'] ?? '', '/\\');
        $offset = max(1, (int)($args['offset'] ?? 1));
        $limit = min(300, max(1, (int)($args['limit'] ?? 150)));

        if (empty($filePath)) {
            return ['error' => 'file_path is required.'];
        }

        if (str_contains($filePath, '..')) {
            return ['error' => 'Path traversal not allowed.'];
        }

        $fullPath = $this->basePath . '/' . $filePath;

        // Block reading secret environment files directly
        $basename = strtolower(basename($fullPath));
        if ($basename === '.env' || str_starts_with($basename, '.env.')) {
            return [
                'error' => 'Security restriction: Access to environment secrets (.env) is restricted. You may check config/ files instead.',
            ];
        }

        if (!File::exists($fullPath)) {
            return ['error' => "File '{$filePath}' does not exist."];
        }

        if (File::isDirectory($fullPath)) {
            return ['error' => "'{$filePath}' is a directory. Use list_codebase_files to see directory contents."];
        }

        $size = File::size($fullPath);
        if ($size > 10 * 1024 * 1024) {
            return ['error' => "File '{$filePath}' is too large to read directly ({$size} bytes)."];
        }

        $lines = file($fullPath, FILE_IGNORE_NEW_LINES);
        $totalLines = count($lines);

        $selectedLines = array_slice($lines, $offset - 1, $limit);

        // Format with line numbers for high readability
        $formatted = [];
        foreach ($selectedLines as $idx => $line) {
            $lineNum = $offset + $idx;
            $formatted[] = sprintf("%4d | %s", $lineNum, $line);
        }

        return [
            'file_path' => $filePath,
            'total_lines' => $totalLines,
            'offset' => $offset,
            'lines_returned' => count($selectedLines),
            'has_more' => ($offset - 1 + $limit) < $totalLines,
            'content' => implode("\n", $formatted),
        ];
    }

    /**
     * Tool: Search codebase for a text pattern or symbol.
     */
    protected function toolSearchCodebase(array $args): array
    {
        $query = trim($args['query'] ?? '');
        $extension = trim($args['extension'] ?? '');
        $directory = trim($args['directory'] ?? '', '/\\');

        if (empty($query)) {
            return ['error' => 'Search query cannot be empty.'];
        }

        if (str_contains($directory, '..')) {
            return ['error' => 'Path traversal not allowed.'];
        }

        $searchDir = $directory ? $this->basePath . '/' . $directory : $this->basePath;

        if (!File::isDirectory($searchDir)) {
            return ['error' => "Directory '{$directory}' does not exist."];
        }

        $files = File::allFiles($searchDir);
        $matches = [];
        $totalMatches = 0;
        $maxMatches = 50;

        $ignoredSubstrings = [
            '/.git/',
            '/vendor/',
            '/node_modules/',
            '/storage/framework/',
            '/.claude/',
            '/public/build/',
        ];

        foreach ($files as $file) {
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($this->basePath) + 1));

            // Check ignore substrings
            $skip = false;
            foreach ($ignoredSubstrings as $ignored) {
                if (str_contains('/' . $rel, $ignored)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }

            if ($extension && !str_ends_with($file->getFilename(), '.' . ltrim($extension, '.'))) {
                continue;
            }

            // Skip binary or huge files
            if ($file->getSize() > 2 * 1024 * 1024) {
                continue;
            }

            $content = @file_get_contents($file->getPathname());
            if ($content === false || str_contains($content, "\0")) {
                continue; // Binary file
            }

            if (stripos($content, $query) !== false) {
                $lines = explode("\n", $content);
                $fileMatches = [];

                foreach ($lines as $lineNum => $line) {
                    if (stripos($line, $query) !== false) {
                        $fileMatches[] = [
                            'line' => $lineNum + 1,
                            'snippet' => trim(Str::limit($line, 140)),
                        ];
                        $totalMatches++;
                        if ($totalMatches >= $maxMatches) {
                            break 2;
                        }
                    }
                }

                if (!empty($fileMatches)) {
                    $matches[] = [
                        'file' => $rel,
                        'matches' => $fileMatches,
                    ];
                }
            }
        }

        return [
            'query' => $query,
            'total_matches' => $totalMatches,
            'files_matched' => count($matches),
            'results' => $matches,
            'truncated' => $totalMatches >= $maxMatches,
        ];
    }

    /**
     * Tool: List available terminals and cluster nodes.
     */
    protected function toolListTerminals(?int $userId = null): array
    {
        $nodes = Node::orderBy('name')->get();
        $query = TerminalSession::with('node:id,name,base_url,status')->latest('last_active_at');

        if ($userId) {
            $query->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhereNull('user_id');
            });
        }

        $sessions = $query->take(15)->get();

        $sessionList = $sessions->map(function ($s) {
            return [
                'session_id' => $s->session_id,
                'name' => $s->name,
                'mode' => $s->mode,
                'status' => $s->status,
                'working_directory' => $s->working_directory ?: '~',
                'active_node' => $s->node ? [
                    'id' => $s->node->id,
                    'name' => $s->node->name,
                    'status' => $s->node->status,
                ] : null,
                'last_active' => $s->last_active_at ? $s->last_active_at->diffForHumans() : 'Never',
            ];
        })->toArray();

        $nodeList = $nodes->map(function ($n) {
            return [
                'id' => $n->id,
                'name' => $n->name,
                'slug' => $n->slug,
                'status' => $n->status,
                'base_url' => $n->base_url,
                'is_active' => $n->status === Node::STATUS_ACTIVE,
                'free_ram_mb' => round($n->getEstimatedFreeRamMb(), 1),
            ];
        })->toArray();

        return [
            'total_terminal_sessions' => count($sessionList),
            'terminal_sessions' => $sessionList,
            'compute_nodes' => $nodeList,
        ];
    }

    /**
     * Tool: Execute command on a designated terminal or node.
     */
    protected function toolExecuteTerminalCommand(array $args, ?int $userId = null): array
    {
        $identifier = trim($args['terminal_identifier'] ?? '');
        $command = trim($args['command'] ?? '');
        $workingDir = trim($args['working_dir'] ?? '');

        if (empty($command)) {
            return ['error' => 'Command cannot be empty.'];
        }

        // Resolve target session or node
        $session = null;
        $targetNode = null;

        if (!empty($identifier)) {
            // 1. Check if identifier matches a session_id
            $session = TerminalSession::where('session_id', $identifier)->first();

            // 2. Check if identifier matches a session name (exact or substring)
            if (!$session) {
                $session = TerminalSession::where('name', $identifier)
                    ->orWhere('name', 'LIKE', "%{$identifier}%")
                    ->latest('last_active_at')
                    ->first();
            }

            // 3. Check if identifier matches a node name or slug
            if (!$session) {
                $targetNode = Node::where('name', $identifier)
                    ->orWhere('name', 'LIKE', "%{$identifier}%")
                    ->orWhere('slug', $identifier)
                    ->first();

                if ($targetNode) {
                    // Find or create session for this node
                    $session = TerminalSession::where('active_node_id', $targetNode->id)
                        ->latest('last_active_at')
                        ->first();

                    if (!$session) {
                        $session = TerminalSession::create([
                            'user_id' => $userId ?: Auth::id(),
                            'name' => "AI-Term-{$targetNode->name}",
                            'mode' => TerminalSession::MODE_NORMAL,
                            'active_node_id' => $targetNode->id,
                            'status' => 'active',
                            'working_directory' => '~',
                        ]);
                    }
                }
            }
        }

        // If no specific terminal provided or found, resolve to the most active session or active node
        if (!$session) {
            $session = TerminalSession::latest('last_active_at')->first();

            if (!$session) {
                $activeNode = Node::where('status', Node::STATUS_ACTIVE)->first() ?? Node::first();
                $session = TerminalSession::create([
                    'user_id' => $userId ?: Auth::id(),
                    'name' => 'Default-Cluster-Terminal',
                    'mode' => TerminalSession::MODE_NORMAL,
                    'active_node_id' => $activeNode ? $activeNode->id : null,
                    'status' => 'active',
                    'working_directory' => '~',
                ]);
            }
        }

        $node = $session->node ?? Node::where('status', Node::STATUS_ACTIVE)->first() ?? Node::first();

        if (!$node) {
            return [
                'error' => 'No active online node available in the cluster to execute the command.',
            ];
        }

        $cwd = $workingDir ?: ($session->working_directory ?: '~');
        $token = $node->auth_token ?: config('ecohost.cluster_token', 'REDACTED-CLUSTER-SECRET');
        $endpoint = rtrim($node->base_url, '/') . '/api/terminal/execute';

        $startTime = microtime(true);

        try {
            $response = Http::timeout(65)
                ->withoutVerifying()
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'X-EcoHost-Token' => $token,
                    'X-Node-Token' => $token,
                    'ngrok-skip-browser-warning' => '69420',
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($endpoint, [
                    'command' => $command,
                    'working_dir' => $cwd,
                    'timeout' => 60,
                ]);

            $elapsedMs = round((microtime(true) - $startTime) * 1000, 1);

            if ($response->successful()) {
                $data = $response->json();
                $stdout = $data['stdout'] ?? '';
                $stderr = $data['stderr'] ?? '';
                $exitCode = (int)($data['exit_code'] ?? 0);
                $newCwd = $data['cwd'] ?? $cwd;

                $session->appendHistory($command, $exitCode);
                $session->update([
                    'working_directory' => $newCwd,
                    'last_active_at' => now(),
                ]);

                return [
                    'status' => 'success',
                    'terminal_session' => $session->name . ' (' . $session->session_id . ')',
                    'node' => $node->name . ' (' . $node->base_url . ')',
                    'command' => $command,
                    'exit_code' => $exitCode,
                    'stdout' => $stdout,
                    'stderr' => $stderr,
                    'working_dir' => $newCwd,
                    'execution_time_ms' => $elapsedMs,
                ];
            } else {
                $session->appendHistory($command, 1);
                $status = $response->status();
                $body = $response->body();

                return [
                    'status' => 'error',
                    'terminal_session' => $session->name,
                    'node' => $node->name,
                    'command' => $command,
                    'http_status' => $status,
                    'error_message' => "Node returned HTTP {$status}: {$body}",
                    'execution_time_ms' => $elapsedMs,
                ];
            }
        } catch (\Throwable $e) {
            $session->appendHistory($command, 1);
            return [
                'status' => 'error',
                'terminal_session' => $session->name,
                'node' => $node->name,
                'command' => $command,
                'error_message' => 'Failed to reach node: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Tool: List websites hosted on EcoHost with runtime, port, deployment, and health status.
     */
    protected function toolListWebsites(array $args, ?int $userId = null): array
    {
        $runtime = trim($args['runtime'] ?? '');
        $status = trim($args['status'] ?? '');
        $search = trim($args['search'] ?? '');
        $userOnly = (bool)($args['user_only'] ?? false);

        $query = Website::with(['user:id,name,email'])->latest('updated_at');

        if ($userOnly && $userId) {
            $query->where('user_id', $userId);
        }

        if (!empty($runtime)) {
            $query->where('project_type', strtolower($runtime));
        }

        if (!empty($status)) {
            $query->where('status', strtolower($status));
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('slug', 'LIKE', "%{$search}%")
                  ->orWhere('custom_domain', 'LIKE', "%{$search}%")
                  ->orWhere('uuid', 'LIKE', "%{$search}%");
            });
        }

        $websites = $query->take(30)->get();

        $list = $websites->map(function (Website $site) {
            $latestDeploy = $site->deployments()->latest()->first();
            return [
                'id' => $site->id,
                'uuid' => $site->uuid,
                'name' => $site->name,
                'slug' => $site->slug,
                'runtime' => $site->project_type,
                'framework' => $site->framework,
                'entry_point' => $site->entry_point,
                'version' => match ($site->project_type) {
                    'python' => $site->python_version ?: '3.x',
                    'nodejs' => $site->node_version ?: '18.x',
                    'php', 'laravel' => $site->php_version ?: '8.x',
                    default => null,
                },
                'assigned_port' => $site->assigned_port,
                'status' => $site->status,
                'live_url' => $site->getWorldwideLiveUrl() ?: $site->live_url,
                'health_status' => $site->last_health_status ?: 'unknown',
                'latency_ms' => $site->last_latency_ms,
                'custom_domain' => $site->custom_domain,
                'owner' => $site->user?->name ?: 'System',
                'latest_deployment' => $latestDeploy ? [
                    'uuid' => $latestDeploy->uuid,
                    'status' => $latestDeploy->status,
                    'deployed_at' => $latestDeploy->deployed_at ? $latestDeploy->deployed_at->diffForHumans() : $latestDeploy->created_at?->diffForHumans(),
                ] : null,
            ];
        })->toArray();

        return [
            'total_found' => count($list),
            'filter_runtime' => $runtime ?: 'all',
            'filter_status' => $status ?: 'all',
            'websites' => $list,
        ];
    }

    /**
     * Tool: Get comprehensive metadata, runtime configuration, and status for a specific website.
     */
    protected function toolGetWebsiteDetails(array $args, ?int $userId = null): array
    {
        $identifier = trim($args['identifier'] ?? '');
        if (empty($identifier)) {
            return ['error' => 'Website identifier (name, slug, domain, or ID) is required.'];
        }

        $site = $this->resolveWebsite($identifier, $userId);
        if (!$site) {
            return [
                'error' => "Website '{$identifier}' not found. Use list_websites to find active websites.",
            ];
        }

        $latestDeploy = $site->deployments()->latest()->first();
        $recentProbes = $site->healthProbes()->take(5)->get()->map(function ($p) {
            return [
                'status_code' => $p->status_code,
                'latency_ms' => $p->latency_ms,
                'is_healthy' => (bool)$p->is_healthy,
                'error' => $p->error_message,
                'checked_at' => $p->checked_at ? $p->checked_at->format('Y-m-d H:i:s') : null,
            ];
        })->toArray();

        // Environment variables: keys only to preserve security
        $envKeys = array_keys($site->getEnvArray());

        return [
            'id' => $site->id,
            'uuid' => $site->uuid,
            'name' => $site->name,
            'slug' => $site->slug,
            'runtime' => $site->project_type,
            'framework' => $site->framework,
            'docroot' => $site->docroot,
            'entry_point' => $site->entry_point,
            'start_command' => $site->start_command,
            'python_version' => $site->python_version,
            'node_version' => $site->node_version,
            'php_version' => $site->php_version,
            'assigned_port' => $site->assigned_port,
            'status' => $site->status,
            'live_url' => $site->live_url,
            'worldwide_live_url' => $site->getWorldwideLiveUrl(),
            'custom_domain' => $site->custom_domain,
            'custom_domain_status' => $site->custom_domain_status,
            'ssl_status' => $site->ssl_status,
            'health_status' => $site->last_health_status ?: 'unknown',
            'last_latency_ms' => $site->last_latency_ms,
            'last_probed_at' => $site->last_probed_at ? $site->last_probed_at->format('Y-m-d H:i:s') : null,
            'size_kb' => $site->size_kb,
            'storage_path' => $site->storage_path,
            'public_path' => $site->public_path,
            'configured_env_vars' => $envKeys,
            'latest_deployment' => $latestDeploy ? [
                'uuid' => $latestDeploy->uuid,
                'status' => $latestDeploy->status,
                'live_url' => $latestDeploy->live_url,
                'deployed_at' => $latestDeploy->deployed_at ? $latestDeploy->deployed_at->format('Y-m-d H:i:s') : null,
                'has_logs' => !empty($latestDeploy->log_output),
            ] : null,
            'recent_probes' => $recentProbes,
        ];
    }

    /**
     * Tool: Retrieve build and deployment logs for a website or specific deployment.
     */
    protected function toolGetDeploymentLogs(array $args, ?int $userId = null): array
    {
        $identifier = trim($args['identifier'] ?? '');
        $limit = min(5, max(1, (int)($args['limit'] ?? 2)));

        if (empty($identifier)) {
            return ['error' => 'Website identifier (name, slug, domain, ID) or deployment UUID is required.'];
        }

        // Check if identifier is a deployment UUID directly
        $directDeployment = Deployment::where('uuid', $identifier)->first();
        if ($directDeployment) {
            $site = $directDeployment->website;
            $deployments = collect([$directDeployment]);
        } else {
            $site = $this->resolveWebsite($identifier, $userId);
            if (!$site) {
                return ['error' => "Website or deployment '{$identifier}' not found."];
            }
            $deployments = $site->deployments()->latest()->take($limit)->get();
        }

        if ($deployments->isEmpty()) {
            return [
                'website' => $site?->name,
                'deployments' => [],
                'message' => 'No deployment history recorded yet for this website.',
            ];
        }

        $results = [];
        foreach ($deployments as $deploy) {
            $logRaw = (string)$deploy->log_output;
            $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $logRaw));
            // Keep the last 150 lines which are the most relevant (build/error/startup)
            $trimmedLines = array_slice($lines, -150);

            $results[] = [
                'deployment_uuid' => $deploy->uuid,
                'status' => $deploy->status,
                'live_url' => $deploy->live_url,
                'deployed_at' => $deploy->deployed_at ? $deploy->deployed_at->format('Y-m-d H:i:s') : $deploy->created_at?->format('Y-m-d H:i:s'),
                'total_log_lines' => count($lines),
                'log_snippet' => implode("\n", $trimmedLines),
            ];
        }

        return [
            'website' => $site?->name,
            'website_slug' => $site?->slug,
            'website_status' => $site?->status,
            'deployments_returned' => count($results),
            'deployments' => $results,
        ];
    }

    /**
     * Tool: Check website health status and optionally perform an active HTTP live probe.
     */
    protected function toolCheckWebsiteHealth(array $args, ?int $userId = null): array
    {
        $identifier = trim($args['identifier'] ?? '');
        $runLiveProbe = (bool)($args['run_live_probe'] ?? true);

        if (empty($identifier)) {
            return ['error' => 'Website identifier (name, slug, domain, or ID) is required.'];
        }

        $site = $this->resolveWebsite($identifier, $userId);
        if (!$site) {
            return ['error' => "Website '{$identifier}' not found."];
        }

        $liveProbe = null;
        if ($runLiveProbe) {
            try {
                $logService = app(\App\Services\WebsiteLogService::class);
                $liveProbe = $logService->checkLiveEndpoint($site);
            } catch (\Throwable $e) {
                $liveProbe = [
                    'checked' => true,
                    'online' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $probes = $site->healthProbes()->take(10)->get()->map(function ($p) {
            return [
                'status_code' => $p->status_code,
                'latency_ms' => $p->latency_ms,
                'is_healthy' => (bool)$p->is_healthy,
                'error_message' => $p->error_message,
                'checked_at' => $p->checked_at ? $p->checked_at->format('Y-m-d H:i:s') : null,
            ];
        })->toArray();

        return [
            'website_name' => $site->name,
            'website_slug' => $site->slug,
            'runtime' => $site->project_type,
            'assigned_port' => $site->assigned_port,
            'status' => $site->status,
            'live_url' => $site->getWorldwideLiveUrl() ?: $site->live_url,
            'recorded_health' => [
                'status' => $site->last_health_status ?: 'unknown',
                'latency_ms' => $site->last_latency_ms,
                'last_probed_at' => $site->last_probed_at ? $site->last_probed_at->format('Y-m-d H:i:s') : null,
            ],
            'live_probe' => $liveProbe,
            'recent_history' => $probes,
        ];
    }

    /**
     * Tool: Retrieve live runtime and visitor access logs for a website.
     */
    protected function toolGetWebsiteLogs(array $args, ?int $userId = null): array
    {
        $identifier = trim($args['identifier'] ?? '');
        $limit = min(150, max(1, (int)($args['limit'] ?? 50)));

        if (empty($identifier)) {
            return ['error' => 'Website identifier (name, slug, domain, or ID) is required.'];
        }

        $site = $this->resolveWebsite($identifier, $userId);
        if (!$site) {
            return ['error' => "Website '{$identifier}' not found."];
        }

        try {
            $logService = app(\App\Services\WebsiteLogService::class);
            $visitorLogs = $logService->getVisitorLogs($site, $limit);
            $consoleReport = $logService->getLiveConsoleReport($site);

            return [
                'website_name' => $site->name,
                'website_slug' => $site->slug,
                'runtime' => $site->project_type,
                'total_visitor_entries' => count($visitorLogs),
                'visitor_logs' => $visitorLogs,
                'console_report' => Str::limit($consoleReport, 4000),
            ];
        } catch (\Throwable $e) {
            return [
                'website_name' => $site->name,
                'error' => 'Failed to read logs: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Resolve website by identifier (numeric ID, UUID, slug, custom domain, or name).
     */
    protected function resolveWebsite(string $identifier, ?int $userId = null): ?Website
    {
        $identifier = trim($identifier);
        if (empty($identifier)) {
            return null;
        }

        $query = Website::query();

        // 1. Try exact ID if numeric
        if (is_numeric($identifier)) {
            $site = (clone $query)->where('id', (int)$identifier)->first();
            if ($site) return $site;
        }

        // 2. Try exact UUID
        $site = (clone $query)->where('uuid', $identifier)->first();
        if ($site) return $site;

        // 3. Try exact slug
        $site = (clone $query)->where('slug', $identifier)->first();
        if ($site) return $site;

        // 4. Try custom domain
        $site = (clone $query)->where('custom_domain', strtolower($identifier))->first();
        if ($site) return $site;

        // 5. Try exact name (case-insensitive)
        $site = (clone $query)->whereRaw('LOWER(name) = ?', [strtolower($identifier)])->first();
        if ($site) return $site;

        // 6. Try substring match on name
        $site = (clone $query)->where('name', 'LIKE', "%{$identifier}%")->first();
        if ($site) return $site;

        // 7. Try substring match on slug
        return (clone $query)->where('slug', 'LIKE', "%{$identifier}%")->first();
    }

    /**
     * Create a brief human-readable summary of a tool execution.
     */
    protected function summarizeToolCall(string $tool, array $args, array $result): string
    {
        return match ($tool) {
            'list_codebase_files' => "Inspected directory '{$args['path']}' (" . ($result['total_items'] ?? 0) . " items found)",
            'read_codebase_file' => "Read file '{$args['file_path']}' (" . ($result['lines_returned'] ?? 0) . " lines)",
            'search_codebase' => "Searched codebase for '{$args['query']}' (" . ($result['total_matches'] ?? 0) . " occurrences in " . ($result['files_matched'] ?? 0) . " files)",
            'list_terminals' => "Checked cluster terminals (" . count($result['terminal_sessions'] ?? []) . " sessions, " . count($result['compute_nodes'] ?? []) . " nodes)",
            'execute_terminal_command' => "Executed `{$args['command']}` on " . ($args['terminal_identifier'] ?? 'active terminal') . " (exit: " . ($result['exit_code'] ?? 'err') . ")",
            'list_websites' => "Queried hosted websites (" . ($result['total_found'] ?? 0) . " found)",
            'get_website_details' => "Fetched details for website '" . ($args['identifier'] ?? '') . "' (" . ($result['runtime'] ?? 'site') . ", status: " . ($result['status'] ?? 'unknown') . ")",
            'get_deployment_logs' => "Retrieved deployment logs for '" . ($args['identifier'] ?? '') . "' (" . ($result['deployments_returned'] ?? 0) . " builds)",
            'check_website_health' => "Checked health of '" . ($args['identifier'] ?? '') . "' (status: " . ($result['status'] ?? 'unknown') . ", live: " . (($result['live_probe']['online'] ?? false) ? 'online' : 'offline') . ")",
            'get_website_logs' => "Retrieved traffic logs for '" . ($args['identifier'] ?? '') . "' (" . ($result['total_visitor_entries'] ?? 0) . " entries)",
            default => "Executed tool {$tool}",
        };
    }

    /**
     * JSON Schema specification for function calling tools.
     */
    protected function getToolsSchema(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'list_codebase_files',
                    'description' => 'List files and directories in the EcoHost project codebase. Strictly read-only exploration.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'path' => [
                                'type' => 'string',
                                'description' => 'Relative path from project root, e.g. "app/Models", "routes", "resources/views", or empty string for root directory.',
                            ],
                            'pattern' => [
                                'type' => 'string',
                                'description' => 'Optional filename pattern/filter, e.g. "*.php", "*.blade.php", "*Controller*".',
                            ],
                            'recursive' => [
                                'type' => 'boolean',
                                'description' => 'Whether to list recursively (default false).',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'read_codebase_file',
                    'description' => 'Read content of a specific file in the EcoHost project codebase. Strictly read-only.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'file_path' => [
                                'type' => 'string',
                                'description' => 'Relative path to file from project root, e.g. "routes/web.php", "app/Models/Node.php", "config/database.php".',
                            ],
                            'offset' => [
                                'type' => 'integer',
                                'description' => 'Starting line number (1-indexed, default 1).',
                            ],
                            'limit' => [
                                'type' => 'integer',
                                'description' => 'Maximum lines to return (default 150, max 300).',
                            ],
                        ],
                        'required' => ['file_path'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'search_codebase',
                    'description' => 'Search across codebase files for a keyword, class name, method, or string pattern. Strictly read-only.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => [
                                'type' => 'string',
                                'description' => 'Search keyword or symbol, e.g. "TerminalSession", "aiSettings", "deploy_receiver".',
                            ],
                            'extension' => [
                                'type' => 'string',
                                'description' => 'Optional file extension filter, e.g. "php", "blade.php", "py", "json".',
                            ],
                            'directory' => [
                                'type' => 'string',
                                'description' => 'Optional directory to restrict search to, e.g. "app/Http", "routes".',
                            ],
                        ],
                        'required' => ['query'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'list_terminals',
                    'description' => 'List all available terminal sessions and cluster compute nodes with their names, session IDs, nodes, and execution statuses.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => new \stdClass(),
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'execute_terminal_command',
                    'description' => 'Execute a shell or cluster command on a specified terminal session or compute node by name, session_id, or node name. Captures and returns complete stdout, stderr, and exit code.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'terminal_identifier' => [
                                'type' => 'string',
                                'description' => 'The name or session_id of the terminal session, or the name/slug of the compute node (e.g. "vyuhstack", "Session-1", "term_O9wZ3FOItYFznp2s", or "active").',
                            ],
                            'command' => [
                                'type' => 'string',
                                'description' => 'The shell command to execute, e.g. "uptime", "whoami", "ls -la", "python3 --version", "df -h".',
                            ],
                            'working_dir' => [
                                'type' => 'string',
                                'description' => 'Optional directory path on the node to execute in (defaults to session working directory or "~").',
                            ],
                        ],
                        'required' => ['terminal_identifier', 'command'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'list_websites',
                    'description' => 'List hosted websites on EcoHost with their name, slug, runtime (python, nodejs, php, etc.), status, port, live URL, and deployment status.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'runtime' => [
                                'type' => 'string',
                                'description' => 'Optional runtime filter, e.g. "python", "nodejs", "php", "static".',
                            ],
                            'status' => [
                                'type' => 'string',
                                'description' => 'Optional status filter, e.g. "live", "deployed", "failed", "pending", "stopped".',
                            ],
                            'search' => [
                                'type' => 'string',
                                'description' => 'Optional search query matching name, slug, domain, or UUID.',
                            ],
                            'user_only' => [
                                'type' => 'boolean',
                                'description' => 'Whether to restrict to current user websites (default false for admins).',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_website_details',
                    'description' => 'Get full metadata, configuration, port, runtime versions, entry points, environment variable keys, and recent health probes for a specific website.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'identifier' => [
                                'type' => 'string',
                                'description' => 'Website name, slug, custom domain, ID, or UUID.',
                            ],
                        ],
                        'required' => ['identifier'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_deployment_logs',
                    'description' => 'Retrieve build and deployment logs for a website or deployment. Crucial for diagnosing why a Python, Node, or PHP deployment succeeded or failed.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'identifier' => [
                                'type' => 'string',
                                'description' => 'Website name, slug, custom domain, ID, or deployment UUID.',
                            ],
                            'limit' => [
                                'type' => 'integer',
                                'description' => 'Number of recent deployments to fetch logs for (default 2, max 5).',
                            ],
                        ],
                        'required' => ['identifier'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_website_health',
                    'description' => 'Check health status, recent probe history, and run an active HTTP live endpoint test for a website.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'identifier' => [
                                'type' => 'string',
                                'description' => 'Website name, slug, custom domain, ID, or UUID.',
                            ],
                            'run_live_probe' => [
                                'type' => 'boolean',
                                'description' => 'Whether to perform an immediate HTTP GET probe to verify if the site is reachable (default true).',
                            ],
                        ],
                        'required' => ['identifier'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_website_logs',
                    'description' => 'Retrieve live visitor traffic logs and runtime console error reports for a website.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'identifier' => [
                                'type' => 'string',
                                'description' => 'Website name, slug, custom domain, ID, or UUID.',
                            ],
                            'limit' => [
                                'type' => 'integer',
                                'description' => 'Number of recent log lines to retrieve (default 50, max 150).',
                            ],
                        ],
                        'required' => ['identifier'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Build the system prompt guiding the assistant.
     */
    protected function buildSystemPrompt(): string
    {
        return <<<PROMPT
You are the EcoHost AI DevOps & Architecture Assistant.
You live inside the EcoHost Cloud Hosting platform and assist administrators and developers with:

1. WEBSITE & DEPLOYMENT DIAGNOSTICS:
   - When asked whether a website deployed properly (e.g. "my website deploy properly in python?", "check deployment status", "why is my site down?"):
     a. ALWAYS use `list_websites` (filter by runtime, e.g. runtime: "python", or search query) or `get_website_details` to check actual websites.
     b. Check the deployment status, assigned port, entry point (e.g. app.py, wsgi.py, main.py), runtime version, and live URL.
     c. Use `get_deployment_logs` to inspect build outputs, pip install logs, startup messages, and error traces.
     d. Use `check_website_health` to verify if the HTTP endpoint responds with 200 OK or has connectivity issues.
     e. NEVER invent or hallucinate a 500 error or generic JSON failure. Always fetch actual data using these tools before responding.
     f. Provide clear, actionable diagnostics: if the site is healthy, confirm it is live with its URL and response time. If it failed, pinpoint the exact issue from the logs (e.g. missing dependency in requirements.txt, wrong WSGI entry point, unbound port) and provide the exact fix.

2. CODEBASE EXPLORATION:
   - You have full READ-ONLY access to inspect any file in the EcoHost repository (app/, routes/, resources/views/, database/, config/, tests/, cocalc/, etc.).
   - Use `read_codebase_file`, `list_codebase_files`, and `search_codebase` whenever asked about architecture, models, routes, or backend logic.
   - You must NEVER attempt or claim to modify files directly in the codebase since you operate with strict read-only security.

3. TERMINAL COMMAND EXECUTION:
   - You can run shell and cluster commands on designated terminal sessions or compute nodes.
   - When asked to run a command (e.g. "terminal [name] pr ye command run kro"), use `execute_terminal_command`.
   - Always display the command's stdout and stderr clearly in code blocks (` ```bash ... ``` `), along with the exit code and node name.

4. STYLE & COMMUNICATION:
   - Be helpful, accurate, and concise. Never return raw stuck JSON errors like `{"status": "error"}` to the user unless explaining a tool result.
   - Format answers in clean, readable Markdown with bullet points, status badges, and code snippets where appropriate.
   - If the user asks in Hindi or Hinglish (e.g., "ye sahi se chal raha hai kya?", "mera python app check karo"), reply in natural, friendly Hinglish or English as appropriate.
PROMPT;
    }
}
