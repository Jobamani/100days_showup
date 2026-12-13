<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BannedUserRouteCoverageTest extends TestCase
{
    public function test_every_authenticated_route_also_runs_the_ban_check(): void
    {
        $exempt = ['logout']; // a banned user must still be able to log out

        $missing = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => $route->getActionName() === 'Closure'
                || str_starts_with($route->getActionName(), 'App\\'))
            ->filter(fn ($route) => ! in_array($route->uri(), $exempt, true))
            ->filter(function ($route) {
                $middleware = $route->gatherMiddleware();
                $needsLogin = collect($middleware)->contains(
                    fn ($m) => is_string($m) && str_starts_with($m, 'auth')
                );

                return $needsLogin && ! in_array('not-banned', $middleware, true);
            })
            ->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri())
            ->values()
            ->all();

        $this->assertSame([], $missing, 'Authenticated routes missing not-banned');
    }
}