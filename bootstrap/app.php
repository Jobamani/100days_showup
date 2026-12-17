<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
   ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'not-banned' => \App\Http\Middleware\EnsureUserIsNotBanned::class,
            'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'ability'   => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
            'content-visible' => \App\Http\Middleware\EnsureContentIsVisible::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\EnsureUserIsNotBanned::class,
        ]);
        
        $middleware->append(\App\Http\Middleware\ServerTiming::class);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
