<?php

// Completely eliminate maximum execution time limits across web, CLI, queue, and background workers
@ini_set('max_execution_time', '0');
@set_time_limit(0);
@ini_set('memory_limit', '1024M');

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: ['127.0.0.1']);
        $middleware->prepend(\App\Http\Middleware\DisableExecutionTimeout::class);
        $middleware->prepend(\App\Http\Middleware\CustomDomainIngressMiddleware::class);
        $middleware->prepend(\App\Http\Middleware\SecureHeaders::class);
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'plan' => \App\Http\Middleware\HasActivePlan::class,
            'no.cache' => \App\Http\Middleware\NoCacheHeaders::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'live/*',
            // Razorpay calls this server-to-server with its own
            // signature header; CSRF cannot apply. The controller
            // rejects anything without a valid X-Razorpay-Signature.
            'webhooks/razorpay',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            return redirect()
                ->route('websites.create', ['error' => 'post_too_large'])
                ->with('error', '❌ Upload failed: The uploaded file is too large. Maximum allowed ZIP upload size is 512 MB.');
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
