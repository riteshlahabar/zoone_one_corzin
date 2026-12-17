<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

/**
 * The storefront shell: its middleware stack and its one layout.
 *
 * Page components do not exist yet, so nothing here renders a screen. What it
 * does prove is the thing the admin module got wrong — AdminServiceProvider
 * loads its routes with `loadRoutesFrom()` and no middleware group, so all 16
 * /admin routes run without StartSession, EncryptCookies and
 * ValidateCsrfToken. CustomerServiceProvider uses `Route::middleware('web')`
 * and this test is the guard that keeps it that way.
 *
 *   php artisan test --filter=CustomerShellSmokeTest
 */
final class CustomerShellSmokeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every single customer route carries the whole web group. Not a sample —
     * all of them, so a route added outside the group is a failing build.
     */
    public function test_every_customer_route_runs_through_the_web_middleware_group(): void
    {
        $routes = $this->customerRoutes();

        // A silently empty filter would make every assertion below vacuous.
        $this->assertGreaterThanOrEqual(17, count($routes));

        foreach ($routes as $route) {
            $resolved = Router::getFacadeRoot()->gatherRouteMiddleware($route);
            $where = $route->getName().' ('.$route->uri().')';

            $this->assertContains('web', $route->middleware(), "{$where} is not in the web group");
            $this->assertContains(StartSession::class, $resolved, "{$where} has no StartSession");
            $this->assertContains(EncryptCookies::class, $resolved, "{$where} has no EncryptCookies");
            $this->assertContains(PreventRequestForgery::class, $resolved, "{$where} has no CSRF check");
        }
    }

    /** Browsing needs no account; anything that belongs to a person does. */
    public function test_the_account_gate_is_on_the_private_screens_and_off_the_public_ones(): void
    {
        $private = [
            'customer.logout', 'customer.cart', 'customer.checkout',
            'customer.orders', 'customer.order', 'customer.order.confirmation',
            'customer.order.tracking', 'customer.account',
            'customer.account.dashboard', 'customer.account.addresses',
        ];

        $public = [
            'customer.home', 'customer.categories', 'customer.catalog',
            'customer.item', 'customer.stores', 'customer.store', 'customer.login',
        ];

        foreach ($private as $name) {
            $this->assertContains('customer', $this->routeNamed($name)->middleware(), "{$name} is ungated");
        }

        foreach ($public as $name) {
            $this->assertNotContains('customer', $this->routeNamed($name)->middleware(), "{$name} is gated");
        }
    }

    /**
     * The end-to-end proof that the session really is running on a customer
     * route, not just listed in the stack. EnsureCustomer writes
     * `url.intended` before it redirects a guest, and that write throws
     * outright without StartSession — which is exactly what /admin would do.
     *
     * POST /logout is the one private route whose action class already exists,
     * so it is the only one that can be driven end to end before the sixteen
     * page components are built.
     */
    public function test_the_session_is_live_and_a_guest_is_sent_to_the_customer_login_url(): void
    {
        $this->post(route('customer.logout'))
            ->assertRedirect(route('customer.login'));

        $this->assertSame(route('customer.logout'), session('url.intended'));
    }

    /** A seller password must not open the customer area. */
    public function test_a_seller_account_cannot_use_the_customer_area(): void
    {
        $seller = User::query()->create([
            'name' => 'Smoke Shell Seller',
            'email' => 'smoke-shell-seller@zooneone.test',
            'password' => 'password',
            'role' => UserRole::Seller,
            'is_active' => true,
        ]);

        $this->actingAs($seller)
            ->post(route('customer.logout'))
            ->assertRedirect(route('customer.login'));

        $this->assertGuest();
    }

    /**
     * The one layout renders, with the canonical header and the canonical
     * footer around the page's slot — and with neither of the two things the
     * design folder must never contribute: index-01.html's "CLIENT
     * PRESENTATION DEMO" chrome and its floating demo-pages navigator.
     */
    public function test_the_storefront_layout_renders(): void
    {
        $html = view('customer::layouts.app', [
            'slot' => new HtmlString('<main id="smoke">shell smoke</main>'),
            'title' => 'Shell smoke',
        ])->render();

        $this->assertStringContainsString('<title>Shell smoke | ZOONE ONE</title>', $html);

        // Chrome, from zoone_one_homepage_logo_slider.html and nowhere else.
        $this->assertStringContainsString('class="announcement"', $html);
        $this->assertStringContainsString('<header class="header">', $html);
        $this->assertStringContainsString('<footer class="footer">', $html);
        $this->assertStringContainsString('assets/customer/zoone-one-logo.webp', $html);

        // Tokens before chrome, and nothing else global.
        $this->assertStringContainsString('assets/customer/tokens.css', $html);
        $this->assertStringContainsString('assets/customer/chrome.css', $html);
        $this->assertTrue(
            mb_strpos($html, 'tokens.css') < mb_strpos($html, 'chrome.css'),
            'tokens.css must be linked before chrome.css'
        );

        // The page's own content, and the shared toast the shell owns.
        $this->assertStringContainsString('<main id="smoke">shell smoke</main>', $html);
        $this->assertStringContainsString('id="toast"', $html);

        $this->assertStringNotContainsString('CLIENT PRESENTATION DEMO', $html);
        $this->assertStringNotContainsString('zoone-demo-nav', $html);
    }

    /** Phones show the search button as an icon only, so its name must not depend on the visible word. */
    public function test_the_header_search_button_is_named_without_its_visible_word(): void
    {
        $html = (string) $this->get(route('customer.home'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<button type="submit" class="[^"]*searchgo[^"]*" aria-label="Search">\s*<svg[^>]*aria-hidden="true"/',
            $html,
        );
        $this->assertStringContainsString('<label class="sr-only" for="searchType">Search in</label>', $html);
    }

    /** The shell's three files exist where the layout says they do. */
    public function test_the_shell_assets_are_published(): void
    {
        foreach (['tokens.css', 'chrome.css', 'chrome.js', 'zoone-one-logo.webp'] as $file) {
            $this->assertFileExists(public_path("assets/customer/{$file}"));
        }
    }

    /** The three brand colours are fixed and live in exactly one file. */
    public function test_the_brand_colours_are_defined_once_and_unchanged(): void
    {
        $tokens = (string) file_get_contents(public_path('assets/customer/tokens.css'));

        $this->assertStringContainsString('--purple: #40218F;', $tokens);
        $this->assertStringContainsString('--orange: #F58200;', $tokens);
        $this->assertStringContainsString('--navy: #111B50;', $tokens);

        $chrome = (string) file_get_contents(public_path('assets/customer/chrome.css'));

        $this->assertStringNotContainsString(':root', $chrome, 'tokens.css is the only place tokens are defined');
    }

    /** @return list<Route> */
    private function customerRoutes(): array
    {
        return array_values(array_filter(
            Router::getRoutes()->getRoutes(),
            fn (Route $route): bool => str_starts_with((string) $route->getName(), 'customer.'),
        ));
    }

    private function routeNamed(string $name): Route
    {
        $route = Router::getRoutes()->getByName($name);

        $this->assertNotNull($route, "Route {$name} is not registered");

        return $route;
    }

    public function test_pages_carry_the_browser_hardening_headers(): void
    {
        $this->get(route('customer.login'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get(str_replace('http://', 'https://', route('admin.login')))
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Strict-Transport-Security');
    }
}
