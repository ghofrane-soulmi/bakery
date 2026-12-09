<?php

use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The back-office (same domain) can call /api with its session cookie.
        $middleware->statefulApi();

        // Behind a hosting proxy that terminates HTTPS (Render): TRUSTED_PROXIES=* so URLs and signatures use https.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every /api error goes through the ApiResponse envelope.
        $isApi = fn (Request $request) => $request->is('api/*');

        $exceptions->render(fn (ValidationException $e, Request $r) => $isApi($r) ? ApiResponse::validation($e->errors()) : null);
        $exceptions->render(fn (AuthenticationException $e, Request $r) => $isApi($r) ? ApiResponse::error('Authentification requise.', 401) : null);
        $exceptions->render(fn (AccessDeniedHttpException $e, Request $r) => $isApi($r) ? ApiResponse::error('Action non autorisée.', 403) : null);
        $exceptions->render(fn (NotFoundHttpException $e, Request $r) => $isApi($r) ? ApiResponse::error('Ressource introuvable.', 404) : null);
        $exceptions->render(fn (DomainException $e, Request $r) => $isApi($r) ? ApiResponse::error($e->getMessage(), 422) : null);
    })->create();
