<?php

namespace App\Http\Controllers;

use App\Models\Deployment;
use App\Models\Website;
use App\Models\Node;
use App\Models\AiSetting;
use App\Services\CloudflareTunnelService;
use App\Services\DeploymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeploymentController extends Controller
{
    public function __construct(
        private DeploymentService $deploymentService,
        private CloudflareTunnelService $tunnelService,
        private \App\Services\CoCalcReceiverService $cocalcService,
    ) {}

    /**
     * Show all deployments for the authenticated user.
     */
    public function index()
    {
        $deployments = Auth::user()
            ->deployments()
            ->with('website')
            ->latest()
            ->paginate(15);

        $nodeHealth = $this->cocalcService->healthCheck();
        $isTunnelConfigured = $nodeHealth['online'];

        $nodes = Node::orderBy('status', 'asc')->get();
        $activeNode = $nodes->firstWhere('status', Node::STATUS_ACTIVE) ?? $nodes->first();
        $websites = Auth::user()->websites()->latest()->get();
        $aiSetting = AiSetting::current();

        return view('deployments.index', compact(
            'deployments',
            'isTunnelConfigured',
            'nodes',
            'activeNode',
            'websites',
            'aiSetting'
        ));
    }

    /**
     * Trigger deployment (or re-deployment) for a website.
     * Handles both initial deploy and redeploy.
     */
    public function deploy(Website $website)
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        // Authorize: only the owner can deploy their site
        if ($website->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // Reject if a deployment is already in progress
        if ($website->status === 'deploying') {
            return back()->with('error', 'A deployment is already in progress for this website. Please wait.');
        }

        // Reject if the website has never been uploaded (no storage path and not on CoCalc)
        $hasLocalFiles  = $website->storage_path && is_dir(storage_path('app/' . $website->storage_path));
        $hasCoCalcFiles = str_starts_with($website->public_path ?? '', 'cocalc://');

        if (!$hasLocalFiles && !$hasCoCalcFiles) {
            return back()->with('error', 'Website source files are missing. Please re-upload the website.');
        }

        $deployment = $this->deploymentService->deploy($website);

        if ($deployment->status === 'live') {
            return redirect()
                ->route('websites.index')
                ->with('success', "🚀 \"{$website->name}\" is now live! <a href=\"{$deployment->live_url}\" target=\"_blank\" class=\"underline font-bold\">Open Live URL →</a>");
        }

        if ($deployment->status === 'deployed') {
            return redirect()
                ->route('websites.show', $website)
                ->with('warning', "📦 \"{$website->name}\" was deployed to CoCalc Ubuntu but no Cloudflare tunnel is active yet. Start cloudflared on CoCalc and redeploy.");
        }

        return redirect()
            ->route('websites.show', $website)
            ->with('error', "❌ Deployment failed for \"{$website->name}\". Check the deployment logs for details.");
    }

    /**
     * Roll back the website to a previous deployment release with SHA-256 parity verification.
     */
    public function rollback(Website $website, Deployment $deployment, \App\Services\RollbackService $rollbackService)
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        if ($website->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        if ($deployment->website_id !== $website->id) {
            abort(400, 'Deployment does not belong to this website.');
        }

        try {
            $newDeployment = $rollbackService->rollback($website, $deployment);

            return redirect()
                ->route('websites.show', $website)
                ->with('success', "🛡️ Successfully rolled back to release " . substr($deployment->uuid, 0, 8) . "! <a href=\"{$newDeployment->live_url}\" target=\"_blank\" class=\"underline font-bold\">Open Live Site →</a>");
        } catch (\Throwable $e) {
            return redirect()
                ->route('websites.show', $website)
                ->with('error', "Rollback failed: " . $e->getMessage());
        }
    }
}
