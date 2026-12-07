<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Services\CoCalcReceiverService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    public function __construct(
        private CoCalcReceiverService $cocalcService
    ) {}

    /**
     * Display the Settings & System Configuration page.
     */
    public function index()
    {
        $user = Auth::user();

        $activeNode = \App\Models\Node::where('status', 'active')->first();
        $nodeHealth = $this->cocalcService->healthCheck($activeNode);

        // Never display any part of the cluster secret, not even masked.
        $nodeInfo = [
            'url'           => $activeNode ? $activeNode->base_url : 'None',
            'online'        => $nodeHealth['online'],
            'storage_limit' => '500 MB extracted per ZIP',
            'max_files'     => '10,000 files per archive',
            'environment'   => 'EcoHost 24/7 Cloud Engine',
            'token_masked'  => config('ecohost.cluster_token') ? 'Configured' : 'Not configured — set COCALC_SECRET_KEY',
        ];

        return view('settings.index', compact('user', 'nodeInfo'));
    }

    /**
     * Update user profile information (Name, Email).
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile information updated successfully!');
    }

    /**
     * Update user password. Rule (Aarush's decision, 2026-12-05):
     * minimum 6 numeric digits — same rule as registration and
     * reset. This replaces Password::defaults() (min 8) and the old
     * 12-character minimum (see §35).
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'regex:/^\d{6,}$/', 'confirmed'],
        ], [
            'password.regex' => 'Password must be at least 6 digits.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password updated successfully!');
    }

    /**
     * Update the EcoHost Cloud Node Receiver URL (admin only — see routes).
     *
     * SECURITY: this used to rewrite the live .env file, which let any
     * authenticated user redirect the whole cluster. It now only updates
     * the active node's base_url in the database. The .env file is never
     * written by the application.
     */
    public function updateNodeUrl(Request $request)
    {
        $validated = $request->validate([
            'receiver_url' => ['required', 'url'],
        ]);

        $url = rtrim($validated['receiver_url'], '/');

        $node = Node::where('status', 'active')->first()
            ?? Node::whereIn('status', ['available', 'backup'])->first();

        if (!$node) {
            return back()->with('error', 'No node found to update. Add a node first from /admin/nodes.');
        }

        $node->update(['base_url' => $url]);

        return back()->with('success', 'EcoHost Cloud Engine Node URL updated successfully to: ' . $url);
    }

    /**
     * Node auto-registration endpoint, called by a receiver agent when it
     * boots with a new public URL.
     *
     * SECURITY: authenticates with the configured cluster secret (fail
     * closed when unset) and updates ONLY the matching node's base_url in
     * the database. It never writes .env. The caller identifies its node
     * with node_token (preferred), node_id or node_slug.
     */
    public function registerNode(Request $request)
    {
        $secret = $request->input('secret');
        $expectedSecret = config('ecohost.cluster_token');

        if (!$expectedSecret || !$secret || !hash_equals((string) $expectedSecret, (string) $secret)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid secret key'], 401);
        }

        $url = rtrim($request->input('url', ''), '/');
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid URL provided'], 422);
        }

        $node = null;
        if ($request->filled('node_token')) {
            $node = Node::where('auth_token', $request->input('node_token'))->first();
        } elseif ($request->filled('node_id')) {
            $node = Node::find($request->input('node_id'));
        } elseif ($request->filled('node_slug')) {
            $node = Node::where('slug', $request->input('node_slug'))->first();
        }

        if (!$node) {
            return response()->json(['status' => 'error', 'message' => 'Node not found. Provide node_token, node_id or node_slug of a registered node.'], 404);
        }

        $node->update(['base_url' => $url]);

        return response()->json([
            'status'  => 'success',
            'message' => 'EcoHost Node URL registered successfully',
            'node_id' => $node->id,
            'url'     => $url
        ]);
    }
}
