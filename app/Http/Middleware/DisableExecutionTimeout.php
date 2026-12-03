<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DisableExecutionTimeout
{
    /**
     * Handle an incoming request.
     * Completely eliminate max_execution_time limits across the entire request lifecycle.
     */
    public function handle(Request $request, Closure $next): Response
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        return $next($request);
    }
}
