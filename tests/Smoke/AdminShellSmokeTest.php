<?php

declare(strict_types=1);

namespace Tests\Smoke;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route as Router;
use Modules\Admin\Http\Middleware\EnsureAdmin;
use Tests\TestCase;

/**
 * The admin panel's middleware stack — the gap CustomerShellSmokeTest called
 * out and this test closes.
 *
 * AdminServiceProvider used `loadRoutesFrom()`, which mounts a routes file
 * with no middleware group at all, so every /admin route ran without
 * StartSession, EncryptCookies and ValidateCsrfToken. It is now
 * `Route::middleware('web')->group()`, the same as the seller and customer
 * providers, and this test is the guard that keeps it that way.
 *
 * Why no existing panel test caught it: AdminPanelSmokeTest and the menu
 * tests all sign in with `actingAs()`, which sets the user on the guard
 * directly and never touches the session — so the panel passed its whole
 * suite while being unusable from a real browser.
 *
 *   php artisan test --filter=AdminShellSmokeTest
 */
final class AdminShellSmokeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every admin route, not a sample — a route mounted outside the group is
     * a failing build.
     */
    public function test_every_admin_route_runs_through_the_web_middleware_group(): void
    {
        $routes = $this->adminRoutes();

        // A silently empty filter would make every assertion below vacuous.
        $this->assertGreaterThanOrEqual(28, count($routes));

        foreach ($routes as $route) {
            $resolved = Router::getFacadeRoot()->gatherRouteMiddleware($route);
            $where = $route->getName().' ('.$route->uri().')';

            $this->assertContains('web', $route->middleware(), "{$where} is not in the web group");
            $this->assertContains(StartSession::class, $resolved, "{$where} has no StartSession");
            $this->assertContains(EncryptCookies::class, $resolved, "{$where} has no EncryptCookies");
            $this->assertContains(PreventRequestForgery::class, $resolved, "{$where} has no CSRF check");
        }
    }

    /**
     * `EnsureAdmin` refuses a guest with `redirect()->guest()`, which writes
     * `url.intended` so the panel returns to the screen that was asked for.
     *
     * Note what this does **not** prove: it passes with `loadRoutesFrom()`
     * too. The test harness binds a session store whether or not the route
     * carries StartSession, so no in-process request can feel the missing
     * middleware — which is precisely why the route-table assertions above
     * are the real guard, and why the bug survived a green suite for a week.
     */
    public function test_the_session_is_live_and_a_guest_is_sent_to_the_admin_login_url(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->assertSame(route('admin.dashboard'), session('url.intended'));
    }

    /**
     * The CSRF middleware skips itself while unit tests run, so no test can
     * post an invalid token and watch it fail. What is assertable is that the
     * logout route carries the check at all — it is the panel's one POST, and
     * the route it was missing for.
     */
    public function test_the_logout_post_carries_the_csrf_check(): void
    {
        $resolved = Router::getFacadeRoot()
            ->gatherRouteMiddleware($this->routeNamed('admin.logout'));

        $this->assertContains(PreventRequestForgery::class, $resolved);
    }

    /** Sign-in is the only admin screen a guest may reach. */
    public function test_the_login_screen_is_the_only_ungated_admin_screen(): void
    {
        foreach ($this->adminRoutes() as $route) {
            $name = (string) $route->getName();

            if ($name === 'admin.login' || $name === 'admin.logout') {
                continue;
            }

            $this->assertContains(
                EnsureAdmin::class,
                $route->middleware(),
                "{$name} is not behind EnsureAdmin",
            );
        }
    }

    /** @return list<Route> */
    private function adminRoutes(): array
    {
        return array_values(array_filter(
            Router::getRoutes()->getRoutes(),
            fn (Route $route): bool => str_starts_with((string) $route->getName(), 'admin.'),
        ));
    }

    private function routeNamed(string $name): Route
    {
        $route = Router::getRoutes()->getByName($name);

        $this->assertNotNull($route, "Route {$name} is not registered");

        return $route;
    }
}
