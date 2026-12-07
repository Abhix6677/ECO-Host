<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecureHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            str_starts_with((string) config('app.url'), 'https://')
            && $request->headers->get('X-Forwarded-Proto') === 'http'
        ) {
            $httpsUrl = preg_replace('#^http://#', 'https://', $request->fullUrl(), 1);

            return redirect()->to($httpsUrl, 301);
        }

        $response = $next($request);

        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
