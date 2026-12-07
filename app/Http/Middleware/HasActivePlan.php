<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HasActivePlan
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->is_admin ?? false) {
            return $next($request);
        }

        if ($user->hasActivePlan()) {
            return $next($request);
        }

        $message = 'Choose a plan to unlock hosting - deploy, terminal and hosting creation need an active plan.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $message,
                'upgrade_url' => url('/#pricing'),
            ], 403);
        }

        return redirect()->to(url('/#pricing'))->with('error', $message);
    }
}
