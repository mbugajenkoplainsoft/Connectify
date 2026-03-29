<?php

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
        $middleware->trustHosts();
        $middleware->trustProxies(
            at: env('TRUSTED_PROXIES', '*'),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PREFIX
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\AddSecurityHeaders::class,
        ]);

        $middleware->alias([
            'auth'           => \Illuminate\Auth\Middleware\Authenticate::class,
            'auth.basic'     => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
            'auth.session'   => \Illuminate\Session\Middleware\AuthenticateSession::class,
            'cache.headers'  => \Illuminate\Http\Middleware\SetCacheHeaders::class,
            'can'            => \Illuminate\Auth\Middleware\Authorize::class,
            'guest'          => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
            'precognitive'   => \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
            'signed'         => \Illuminate\Routing\Middleware\ValidateSignature::class,
            'throttle'       => \Illuminate\Routing\Middleware\ThrottleRequests::class,
            'verified'       => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            'admin'          => \App\Http\Middleware\AdminMiddleware::class,
            'not.restricted' => \App\Http\Middleware\CheckNotRestricted::class,
            'onboarding'     => \App\Http\Middleware\EnsureOnboardingComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
