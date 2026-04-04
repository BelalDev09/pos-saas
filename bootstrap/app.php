<?php

use App\Http\Middleware\CheckStoreAccess;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\ScopeTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'tenant'        => IdentifyTenant::class,
            'scope.tenant'  => ScopeTenant::class,
            'check.store'   => CheckStoreAccess::class,
            'log.activity'  => LogActivity::class,
        ]);

        // Rate limiters
        $middleware->throttleWithRedis();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
