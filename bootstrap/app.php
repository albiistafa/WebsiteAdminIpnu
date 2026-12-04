<?php

use App\Http\Middleware\EnforceSessionLifetime;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\RequirePrivilegedMfa;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottlePasswordReset;
use App\Models\SecurityEvent;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([RequestId::class, ThrottlePasswordReset::class, SecurityHeaders::class]);
        $middleware->alias([
            'active' => EnsureActiveAccount::class,
            'session.lifetime' => EnforceSessionLifetime::class,
            'privileged.mfa' => RequirePrivilegedMfa::class,
        ]);
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request): void {
            if ($exception->getStatusCode() !== 403) {
                return;
            }
            try {
                SecurityEvent::create([
                    'user_id' => $request->user()?->id, 'event_type' => 'authorization_denied', 'severity' => 'warning',
                    'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(),
                    'context' => ['route' => $request->route()?->getName()], 'created_at' => now(),
                ]);
            } catch (Throwable) {
                // Authorization remains denied if security logging is unavailable.
            }
        });
        $exceptions->respond(fn ($response) => SecurityHeaders::apply($response, request()->isSecure()));
    })->create();
