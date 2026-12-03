<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\FailoverEventLog;
use App\Models\TerminalSession;
use App\Models\JobTask;
use App\Services\AiAssistantService;
use App\Services\FailoverService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function nodes()
    {
        // Guarantee at least 1 healthy node is active by default
        app(FailoverService::class)->ensureActiveNode();

        $nodes = Node::latest()->get();
        
        $totalNodes = $nodes->count();
        $activeNodes = $nodes->where('status', Node::STATUS_ACTIVE)->count();
        $availableNodes = $nodes->filter(fn ($n) => in_array($n->status, [Node::STATUS_AVAILABLE, Node::STATUS_BACKUP]))->count();
        $joiningNodes = $nodes->where('status', Node::STATUS_JOINING)->count();
        $offlineNodes = $nodes->filter(fn ($n) => in_array($n->status, [Node::STATUS_OFFLINE, Node::STATUS_DOWN]))->count();
        $drainingNodes = $nodes->where('status', Node::STATUS_DRAINING)->count();
        $pausedNodes = $nodes->where('status', Node::STATUS_PAUSED)->count();

        $recentLogs = FailoverEventLog::with(['fromNode', 'toNode', 'website'])
            ->latest()
            ->take(15)
            ->get();
        $failoverLogs = $recentLogs;

        return view('admin.nodes', compact(
            'nodes',
            'totalNodes',
            'activeNodes',
            'availableNodes',
            'joiningNodes',
            'offlineNodes',
            'drainingNodes',
            'pausedNodes',
            'recentLogs',
            'failoverLogs'
        ));
    }

    public function checkNodesHealth()
    {
        // Guarantee at least 1 healthy node is active by default
        app(FailoverService::class)->ensureActiveNode();

        $nodes = Node::all();
        $healthStatus = [];
        $heartbeatTimeout = (int) config('failover.heartbeat_timeout', 15);

        foreach ($nodes as $node) {
            $isHealthy = false;
            $probeData = null;

            // Direct HTTP probe to /api/health or /health with dynamic telemetry
            try {
                $timeout = (int) config('failover.http_probe_timeout', 3);
                $url = rtrim($node->base_url, '/');
                $headers = [
                    'ngrok-skip-browser-warning' => '69420',
                    'User-Agent' => 'EcoHost-Master/1.0',
                    'Accept' => 'application/json',
                ];

                $resp = Http::timeout($timeout)->withoutVerifying()->withHeaders($headers)->get($url . '/api/health');
                if (!$resp->successful()) {
                    $resp = Http::timeout($timeout)->withoutVerifying()->withHeaders($headers)->get($url . '/health');
                }

                if ($resp->successful()) {
                    $isHealthy = true;
                    $probeData = $resp->json();
                }
            } catch (\Throwable $e) {
                // Ignore probe error, fallback to heartbeat check below
            }

            if (!$isHealthy && $node->isHeartbeatFresh($heartbeatTimeout)) {
                $isHealthy = true;
            }

            // If probe returned live metrics from the agent
            if ($probeData && is_array($probeData)) {
                $updates = [];
                if (isset($probeData['cpu']) && is_array($probeData['cpu'])) {
                    $node->cpu_usage = round((float) ($probeData['cpu']['usage_percent'] ?? $node->cpu_usage), 1);
                    $updates['cpu_usage'] = $node->cpu_usage;
                } elseif (isset($probeData['cpu_percent'])) {
                    $node->cpu_usage = round((float) $probeData['cpu_percent'], 1);
                    $updates['cpu_usage'] = $node->cpu_usage;
                }

                if (isset($probeData['ram']) && is_array($probeData['ram'])) {
                    $ram = $probeData['ram'];
                    if (isset($ram['total_bytes'])) {
                        $tot = round($ram['total_bytes'] / (1024 ** 3), 2);
                        $used = round(($ram['used_bytes'] ?? ($ram['total_bytes'] - ($ram['available_bytes'] ?? 0))) / (1024 ** 3), 2);
                        $node->ram_total = $tot;
                        $node->ram_used = $used;
                        $node->ram_usage = $tot > 0 ? round(($used / $tot) * 100, 1) : 0;
                    } else {
                        $node->ram_total = (float) ($ram['total_gb'] ?? $node->ram_total);
                        $node->ram_used = (float) ($ram['used_gb'] ?? $node->ram_used);
                        $node->ram_usage = (float) ($ram['percent'] ?? $node->ram_usage);
                    }
                    $updates['ram_total'] = $node->ram_total;
                    $updates['ram_used'] = $node->ram_used;
                    $updates['ram_usage'] = $node->ram_usage;
                }

                if (isset($probeData['storage']) && is_array($probeData['storage'])) {
                    $storage = $probeData['storage'];
                    if (isset($storage['total_bytes'])) {
                        $tot = round($storage['total_bytes'] / (1024 ** 3), 2);
                        $used = round(($storage['used_bytes'] ?? ($storage['total_bytes'] - ($storage['available_bytes'] ?? 0))) / (1024 ** 3), 2);
                        $node->disk_total = $tot;
                        $node->disk_used = $used;
                        $node->disk_usage = $tot > 0 ? round(($used / $tot) * 100, 1) : 0;
                    } else {
                        $node->disk_total = (float) ($storage['total_gb'] ?? $node->disk_total);
                        $node->disk_used = (float) ($storage['used_gb'] ?? $node->disk_used);
                        $node->disk_usage = (float) ($storage['percent'] ?? $node->disk_usage);
                    }
                    $updates['disk_total'] = $node->disk_total;
                    $updates['disk_used'] = $node->disk_used;
                    $updates['disk_usage'] = $node->disk_usage;
                }

                if (!empty($updates)) {
                    $updates['last_online_at'] = now();
                    $node->updateQuietly($updates);
                }
            }

            // Format dynamic RAM display (Available / Total)
            $ramTotal = $node->ram_total ? round($node->ram_total, 2) : null;
            $ramUsed = $node->ram_used ? round($node->ram_used, 2) : null;
            $ramAvailable = ($ramTotal !== null && $ramUsed !== null) ? max(0, round($ramTotal - $ramUsed, 2)) : null;
            $ramPercent = ($ramTotal > 0 && $ramUsed !== null) ? round(($ramUsed / $ramTotal) * 100, 1) : ($node->ram_usage ? round($node->ram_usage, 1) : 0);

            if ($ramTotal !== null && $ramAvailable !== null) {
                $ramDisplay = "{$ramAvailable} / {$ramTotal} GB";
            } elseif ($node->ram_usage) {
                $ramDisplay = "{$node->ram_usage}%";
            } else {
                $ramDisplay = "N/A";
            }

            // Format dynamic Storage display (Available / Total)
            $diskTotal = $node->disk_total ? round($node->disk_total, 2) : null;
            $diskUsed = $node->disk_used ? round($node->disk_used, 2) : null;
            $diskAvailable = ($diskTotal !== null && $diskUsed !== null) ? max(0, round($diskTotal - $diskUsed, 2)) : null;
            $diskPercent = ($diskTotal > 0 && $diskUsed !== null) ? round(($diskUsed / $diskTotal) * 100, 1) : ($node->disk_usage ? round($node->disk_usage, 1) : 0);

            if ($diskTotal !== null && $diskAvailable !== null) {
                $storageDisplay = "{$diskAvailable} / {$diskTotal} GB";
            } elseif ($node->disk_usage) {
                $storageDisplay = "{$node->disk_usage}%";
            } else {
                $storageDisplay = "N/A";
            }

            $healthStatus[$node->id] = [
                'healthy'          => $isHealthy,
                'status'           => $node->status,
                'cpu_usage'        => $node->cpu_usage !== null ? round($node->cpu_usage, 1) : 0,
                'ram_usage'        => $node->ram_usage !== null ? round($node->ram_usage, 1) : 0,
                'ram_percent'      => $ramPercent,
                'ram_total'        => $ramTotal,
                'ram_available'    => $ramAvailable,
                'ram_display'      => $ramDisplay,
                'disk_usage'       => $node->disk_usage !== null ? round($node->disk_usage, 1) : 0,
                'disk_percent'     => $diskPercent,
                'disk_total'       => $diskTotal,
                'disk_available'   => $diskAvailable,
                'storage_display'  => $storageDisplay,
                'last_heartbeat'   => $node->last_heartbeat_at ? $node->last_heartbeat_at->diffForHumans() : ($node->last_online_at ? $node->last_online_at->diffForHumans() : 'Just now'),
                'heartbeat_fresh'  => $node->isHeartbeatFresh($heartbeatTimeout),
            ];
        }

        return response()->json($healthStatus);
    }

    public function failoverLogs()
    {
        $logs = FailoverEventLog::with(['fromNode', 'toNode', 'website'])
            ->latest()
            ->paginate(30);

        return response()->json($logs);
    }

    public function triggerFailover(Node $node, FailoverService $failoverService)
    {
        $result = $failoverService->failoverNode($node, "Manual admin failover triggered via dashboard");

        if ($result['success'] ?? false) {
            $promoted = $result['promoted_node']->name ?? 'Standby Node';
            return redirect()->back()->with('success', "⚡ Failover executed! Node '{$node->name}' demoted, promoted '{$promoted}' to ACTIVE (Downtime: {$result['downtime_ms']}ms).");
        }

        return redirect()->back()->with('error', "Failover failed: " . ($result['error'] ?? 'No available standby nodes.'));
    }

    public function drainNode(Node $node, FailoverService $failoverService)
    {
        $result = $failoverService->drainNode($node);
        return redirect()->back()->with('success', "Node '{$node->name}' is now in DRAINING mode.");
    }

    public function recoverNode(Node $node, FailoverService $failoverService)
    {
        $failoverService->handleNodeRecovery($node);
        return redirect()->back()->with('success', "Node '{$node->name}' recovered! Re-synchronized and moved to AVAILABLE.");
    }

    public function promoteNode(Node $node)
    {
        Node::where('status', Node::STATUS_ACTIVE)->update(['status' => Node::STATUS_AVAILABLE]);
        $node->status = Node::STATUS_ACTIVE;
        $node->save();

        return redirect()->back()->with('success', "⚡ Node '{$node->name}' is now PROMOTED to Primary ACTIVE node.");
    }

    public function pauseNode(Node $node, FailoverService $failoverService)
    {
        $wasActive = ($node->status === Node::STATUS_ACTIVE);
        $node->status = Node::STATUS_PAUSED;
        $node->save();

        FailoverEventLog::create([
            'website_id'   => null,
            'from_node_id' => $node->id,
            'to_node_id'   => null,
            'event_type'   => 'pause',
            'reason'       => "Node '{$node->name}' paused by administrator for maintenance.",
            'status'       => 'completed',
        ]);

        $promotedMsg = '';
        if ($wasActive) {
            $promoted = $failoverService->ensureActiveNode();
            if ($promoted) {
                $promotedMsg = " Standby node '{$promoted->name}' was automatically promoted to ACTIVE.";
            }
        }

        return redirect()->back()->with('success', "⏸️ Node '{$node->name}' is now PAUSED for maintenance.{$promotedMsg}");
    }

    public function resumeNode(Node $node, FailoverService $failoverService)
    {
        $hasActive = Node::where('status', Node::STATUS_ACTIVE)->exists();

        if (!$hasActive) {
            $node->status = Node::STATUS_ACTIVE;
            $node->save();
            $msg = "⚡ Node '{$node->name}' resumed from maintenance and promoted to ACTIVE primary node.";
        } else {
            $node->status = Node::STATUS_AVAILABLE;
            $node->save();
            $msg = "✅ Node '{$node->name}' resumed from maintenance and returned to STANDBY (AVAILABLE) pool.";
        }

        FailoverEventLog::create([
            'website_id'   => null,
            'from_node_id' => $node->id,
            'to_node_id'   => null,
            'event_type'   => 'resume',
            'reason'       => "Node '{$node->name}' resumed from administrator maintenance.",
            'status'       => 'completed',
        ]);

        return redirect()->back()->with('success', $msg);
    }

    public function storeNode(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'base_url'    => 'required|url',
            'sshx_url'    => 'nullable|url',
            'ssh_command' => 'nullable|string|max:500',
            'status'      => 'required|in:active,available,backup',
        ]);

        $baseUrl = rtrim($validated['base_url'], '/');
        $sshxUrl = !empty($validated['sshx_url']) ? trim($validated['sshx_url']) : null;
        $sshCommand = !empty($validated['ssh_command']) ? trim($validated['ssh_command']) : null;

        // If newly added node is set to active, switch previous active nodes to available
        if ($validated['status'] === 'active') {
            Node::where('status', 'active')->update(['status' => Node::STATUS_AVAILABLE]);
        }

        $token = 'eco_node_' . bin2hex(random_bytes(24));

        $node = Node::create([
            'name'           => $validated['name'],
            'base_url'       => $baseUrl,
            'sshx_url'       => $sshxUrl,
            'ssh_command'    => $sshCommand,
            'auth_token'     => $token,
            'slug'           => Str::slug($validated['name']) . '-' . Str::random(4),
            'status'         => $validated['status'] === 'backup' ? Node::STATUS_AVAILABLE : $validated['status'],
            'last_online_at' => now(),
        ]);

        return redirect()->back()->with('success', "Node '{$node->name}' connected successfully! Auth Token: {$token}");
    }

    public function renameNode(Request $request, Node $node)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first('name') ?: 'The node name is required.',
                    'errors' => $validator->errors(),
                ], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $name = trim($request->input('name'));
        if (empty($name)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Node name cannot be empty.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Node name cannot be empty.');
        }

        $oldName = $node->name;
        $node->update([
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::random(4),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Node '{$oldName}' renamed to '{$node->name}' successfully.",
                'name' => $node->name,
                'node' => $node,
            ]);
        }

        return redirect()->back()->with('success', "Node '{$oldName}' renamed to '{$node->name}' successfully.");
    }

    public function updateEndpoint(Request $request, Node $node)
    {
        $rawUrl = trim((string) $request->input('base_url', ''));
        // Automatically normalize URL if scheme was omitted (e.g. *.trycloudflare.com or *.ngrok-free.app)
        if (!empty($rawUrl) && !preg_match('#^https?://#i', $rawUrl)) {
            $rawUrl = 'https://' . $rawUrl;
            $request->merge(['base_url' => $rawUrl]);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'base_url' => 'required|url|max:255',
        ], [
            'base_url.required' => 'The node endpoint URL is required.',
            'base_url.url'      => 'Please provide a valid HTTP or HTTPS endpoint URL.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $validator->errors()->first('base_url') ?: 'Please provide a valid endpoint URL.',
                    'errors'  => $validator->errors(),
                ], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $baseUrl = rtrim((string) $request->input('base_url'), '/');
        $oldUrl = $node->base_url;

        $node->update([
            'base_url'       => $baseUrl,
            'last_online_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status'   => 'success',
                'message'  => "Node '{$node->name}' endpoint updated successfully.",
                'base_url' => $node->base_url,
                'old_url'  => $oldUrl,
                'node'     => $node,
            ]);
        }

        return redirect()->back()->with('success', "Node '{$node->name}' endpoint updated successfully.");
    }

    public function deleteNode(Node $node, FailoverService $failoverService)
    {
        $nodeName = $node->name;
        $wasActive = ($node->status === Node::STATUS_ACTIVE);

        try {
            DB::beginTransaction();

            // 1. Detach from all deployments
            $node->deployments()->detach();

            // 2. Clean up foreign key references across sessions, tasks, and logs
            TerminalSession::where('active_node_id', $node->id)->update(['active_node_id' => null]);
            JobTask::where('node_id', $node->id)->update(['node_id' => null]);
            FailoverEventLog::where('from_node_id', $node->id)->update(['from_node_id' => null]);
            FailoverEventLog::where('to_node_id', $node->id)->update(['to_node_id' => null]);

            // 3. Permanently delete node
            $node->delete();

            // 4. Auto failover / promote standby if deleted node was active
            $promotedMsg = '';
            if ($wasActive) {
                $promoted = $failoverService->ensureActiveNode();
                if ($promoted) {
                    $promotedMsg = " Standby node '{$promoted->name}' was automatically promoted to ACTIVE.";
                }
            }

            DB::commit();

            return redirect()->back()->with('success', "Node '{$nodeName}' has been completely disconnected and removed from EcoHost.{$promotedMsg}");
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Failed to delete node {$nodeName}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            return redirect()->back()->with('error', "An error occurred while deleting the node: " . $e->getMessage());
        }
    }

    /**
     * Show AI Engine Configuration page.
     */
    public function aiSettings()
    {
        $setting = \App\Models\AiSetting::current();
        $terminalSessions = TerminalSession::with('node')->latest('last_active_at')->take(8)->get();
        $nodes = Node::orderBy('name')->get();

        return view('admin.ai_settings', compact('setting', 'terminalSessions', 'nodes'));
    }

    /**
     * Update AI Engine configuration.
     */
    public function updateAiSettings(Request $request)
    {
        $validated = $request->validate([
            'base_url'    => 'required|url',
            'api_key'     => 'nullable|string|max:500',
            'model'       => 'required|string|max:100',
            'is_enabled'  => 'nullable|boolean',
            'timeout'     => 'nullable|integer|min:5|max:120',
            'temperature' => 'nullable|numeric|min:0|max:2',
        ]);

        $setting = \App\Models\AiSetting::firstOrNew();
        $setting->fill([
            'base_url'    => rtrim($validated['base_url'], '/'),
            'api_key'     => $validated['api_key'] ? trim($validated['api_key']) : null,
            'model'       => trim($validated['model']),
            'is_enabled'  => $request->has('is_enabled'),
            'timeout'     => $validated['timeout'] ?? 30,
            'temperature' => $validated['temperature'] ?? 0.1,
        ]);
        $setting->save();

        return redirect()->route('admin.ai.settings')->with('success', 'AI Engine settings saved successfully!');
    }

    /**
     * Test connection to the OpenAI-compatible AI endpoint.
     */
    public function testAiConnection(Request $request)
    {
        $currentSetting = \App\Models\AiSetting::current();

        $validated = $request->validate([
            'base_url' => 'nullable|url',
            'api_key'  => 'nullable|string',
            'model'    => 'nullable|string',
            'timeout'  => 'nullable|integer|min:3|max:60',
        ]);

        $baseUrl = rtrim($validated['base_url'] ?? $currentSetting->base_url, '/');
        $apiKey  = $validated['api_key'] ?? $currentSetting->api_key;
        $model   = $validated['model'] ?? $currentSetting->model;
        $timeout = $validated['timeout'] ?? $currentSetting->timeout ?? 20;

        $endpoint = $baseUrl . '/chat/completions';

        $startTime = microtime(true);

        try {
            $headers = [
                'Content-Type'               => 'application/json',
                'User-Agent'                 => 'EcoHost-AI-Orchestrator/1.0',
                'ngrok-skip-browser-warning' => '69420',
            ];

            if (!empty($apiKey)) {
                $headers['Authorization'] = 'Bearer ' . $apiKey;
            }

            $response = Http::timeout($timeout)
                ->withoutVerifying()
                ->withHeaders($headers)
                ->post($endpoint, [
                    'model' => $model,
                    'stream' => false,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are an EcoHost assistant. Always respond in valid JSON.',
                        ],
                        [
                            'role' => 'user',
                            'content' => 'Respond with JSON: {"status": "ok", "message": "EcoHost AI connection verified"}',
                        ],
                    ],
                    'max_tokens' => 100,
                    'temperature' => 0.1,
                ]);

            $elapsedMs = round((microtime(true) - $startTime) * 1000);

            if ($response->successful()) {
                $data = $response->json();
                $reply = $data['choices'][0]['message']['content'] ?? '';

                // Handle SSE chunks if proxy streamed despite stream=false
                if (empty($reply) && str_contains($response->body(), 'data: {')) {
                    $collected = '';
                    foreach (explode("\n", $response->body()) as $line) {
                        $line = trim($line);
                        if (str_starts_with($line, 'data:') && !str_contains($line, '[DONE]')) {
                            $chunk = json_decode(trim(substr($line, 5)), true);
                            $collected .= $chunk['choices'][0]['delta']['content'] ?? '';
                        }
                    }
                    $reply = $collected ?: 'Streamed response received';
                }

                if (empty($reply)) {
                    $reply = 'Connected successfully (empty content)';
                }

                return response()->json([
                    'success'    => true,
                    'message'    => "Connected to {$model} in {$elapsedMs}ms!",
                    'latency_ms' => $elapsedMs,
                    'model'      => $model,
                    'response'   => $reply,
                ]);
            } else {
                return response()->json([
                    'success'    => false,
                    'message'    => "AI provider returned HTTP {$response->status()}: " . Str::limit($response->body(), 200),
                    'latency_ms' => $elapsedMs,
                    'status'     => $response->status(),
                ], 422);
            }
        } catch (\Throwable $e) {
            $elapsedMs = round((microtime(true) - $startTime) * 1000);

            return response()->json([
                'success'    => false,
                'message'    => "Connection failed ({$elapsedMs}ms): " . $e->getMessage(),
                'latency_ms' => $elapsedMs,
            ], 500);
        }
    }

    /**
     * Handle chat messages for the EcoHost AI Assistant.
     */
    public function chatAiAssistant(Request $request, AiAssistantService $aiService)
    {
        $validated = $request->validate([
            'message'           => 'required|string|max:5000',
            'history'           => 'nullable|array|max:20',
            'history.*.role'    => 'required_with:history|in:user,assistant',
            'history.*.content' => 'required_with:history|string|max:10000',
        ]);

        $result = $aiService->chat(
            $validated['message'],
            $validated['history'] ?? [],
            auth()->id()
        );

        $httpStatus = ($result['status'] ?? '') === 'error' ? 422 : 200;

        return response()->json($result, $httpStatus);
    }
}
