<?php

use App\Http\Middleware\IdentifyClinic;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only reachable through our own Caddy, so the forwarded client IP / scheme can be trusted
        // (needed for per-IP rate limits and https:// URLs behind the proxy).
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [IdentifyClinic::class]);
        // The tenant must be known before route-model binding resolves {patient}, {appointment}...
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: IdentifyClinic::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('app.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
