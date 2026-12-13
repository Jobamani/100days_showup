<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteInventoryTest extends TestCase
{
    /** Routes that are open to anyone on purpose. Adding one here is a decision. */
    private const PUBLIC_ROUTES = [
        'GET|HEAD /',
        'GET|HEAD about',
        'GET|HEAD search',
        'GET|HEAD tags/{tag}',
        'GET|HEAD users/{user}/{slug?}',
        'GET|HEAD posts/{id}',
        'GET|HEAD questions/{question}/{slug?}',
        'GET|HEAD api/v1/feed',
        'GET|HEAD api/v1/posts',
        'GET|HEAD api/v1/posts/{id}',
        'POST api/v1/login',
        'GET|HEAD up', // framework health check
    ];

    public function test_every_route_is_public_on_purpose_or_requires_login(): void
    {
        $unclassified = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => $route->getActionName() === 'Closure'
                || str_starts_with($route->getActionName(), 'App\\'))
            ->filter(function ($route) {
                $key = implode('|', $route->methods()).' '.$route->uri();

                if (in_array($key, self::PUBLIC_ROUTES, true)) {
                    return false;
                }

                $guarded = collect($route->gatherMiddleware())->contains(
                    fn ($m) => is_string($m) && (str_starts_with($m, 'auth') || $m === 'guest')
                );

                return ! $guarded;
            })
            ->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri())
            ->values()
            ->all();

        $this->assertSame([], $unclassified, 'Routes that are neither allowlisted nor behind auth/guest');
    }

    public function test_allowlist_has_no_stale_entries(): void
    {
        $existing = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri())
            ->all();

        $stale = array_values(array_diff(self::PUBLIC_ROUTES, $existing));

        // 'up' only exists when the health route is enabled
        $stale = array_values(array_diff($stale, ['GET|HEAD up']));

        $this->assertSame([], $stale, 'Allowlist entries that no longer match a route');
    }
}