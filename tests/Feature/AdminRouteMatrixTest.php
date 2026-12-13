<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminRouteMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['guest', 'user', 'editor', 'admin', 'banned', 'banned_admin'];

    /** "METHOD uri" => roles allowed through. Everyone else must be denied. */
    private const ACCESS = [
        'GET admin/dashboard'                    => ['editor', 'admin'],
        'GET admin/audit-log'                    => ['admin'],
        'GET admin/reports'                      => ['admin'],
        'POST admin/reports/{report}/dismiss'    => ['admin'],
        'POST admin/reports/{report}/remove'     => ['admin'],
        'POST admin/reports/{report}/ban-author' => ['admin'],
        'DELETE admin/users/{user}/ban'          => ['admin'],
    ];

    public function test_every_admin_route_is_in_the_matrix(): void
    {
        $actual = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'admin'))
            ->map(fn ($r) => $r->methods()[0].' '.$r->uri())
            ->values()->all();

        $this->assertEqualsCanonicalizing(
            $actual,
            array_keys(self::ACCESS),
            'Admin routes and the access matrix are out of sync'
        );
    }

    #[DataProvider('cases')]
    public function test_role_access(string $key, string $role, bool $allowed): void
    {
        [$method, $uri] = explode(' ', $key, 2);

        $report = Report::factory()->create();
        $target = User::factory()->create();

        $url = '/'.str_replace(['{report}', '{user}'], [$report->id, $target->id], $uri);

        $this->actingAsRole($role);
        $response = $this->call($method, $url);

        if ($allowed) {
            $this->assertNotContains($response->status(), [401, 403, 404], "$role blocked on $key");
            $this->assertFalse($response->isRedirect(route('login')), "$role sent to login on $key");
        } elseif (in_array($role, ['banned', 'banned_admin'], true)) {
            $response->assertRedirect();
            $response->assertSessionHasErrors();
        } elseif ($role === 'guest') {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertForbidden();
        }
    }

    public static function cases(): array
    {
        $rows = [];
        foreach (self::ACCESS as $key => $allowedRoles) {
            foreach (self::ROLES as $role) {
                $rows["$key as $role"] = [$key, $role, in_array($role, $allowedRoles, true)];
            }
        }
        return $rows;
    }

    private function actingAsRole(string $role): void
    {
        $user = match ($role) {
            'guest'        => null,
            'user'         => User::factory()->create(),
            'editor'       => User::factory()->editor()->create(),
            'admin'        => User::factory()->admin()->create(),
            'banned'       => User::factory()->banned()->create(),
            'banned_admin' => User::factory()->admin()->banned()->create(),
        };

        if ($user) {
            $this->actingAs($user);
        }
    }
}