<?php

declare(strict_types=1);

namespace Tests\Smoke;

use App\Support\PanelBackLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The Back button of both panels: where it leads without browser history, and
 * that the shared title strip shows it with and without a page title.
 *
 *   php artisan test --filter=PanelBackButtonSmokeTest
 */
final class PanelBackButtonSmokeTest extends TestCase
{
    /** @param  array<string, string>  $parameters */
    #[DataProvider('screens')]
    public function test_the_fallback_is_the_sections_list_or_the_home(string $route, array $parameters, string $home, ?string $expected): void
    {
        $url = app(PanelBackLink::class)->url($route, $parameters, $home);

        $this->assertSame($expected, $url === null ? null : (string) parse_url($url, PHP_URL_PATH));
    }

    /** @return array<string, array{0: string, 1: array<string, string>, 2: string, 3: ?string}> */
    public static function screens(): array
    {
        return [
            'admin home' => ['admin.dashboard', [], 'admin.dashboard', null],
            'list' => ['admin.gst.index', [], 'admin.dashboard', '/admin'],
            'create' => ['admin.gst.create', [], 'admin.dashboard', '/admin/gst-rates'],
            'edit' => ['admin.gst.edit', ['id' => '7'], 'admin.dashboard', '/admin/gst-rates'],
            'nested section' => ['admin.subscription.plan.edit', ['id' => '7'], 'admin.dashboard', '/admin/subscriptions/plans'],
            'report' => ['admin.report.sales', [], 'admin.dashboard', '/admin/reports'],
            'listing keeps its store' => ['admin.seller.listing', ['id' => '7', 'itemId' => '9'], 'admin.dashboard', '/admin/sellers/7/listings'],
            'wallet adjustment' => ['admin.wallet.adjust', [], 'admin.dashboard', '/admin/wallets'],
            'seller home' => ['seller.dashboard', [], 'seller.dashboard', null],
            'seller order' => ['seller.order.show', ['id' => '7'], 'seller.dashboard', '/seller/orders/incoming'],
            'withdrawal request' => ['seller.wallet.withdraw', [], 'seller.dashboard', '/seller/wallet/withdrawals'],
            'waiting seller, KYC' => ['seller.kyc', [], 'seller.status', '/seller/status'],
            'waiting seller, status' => ['seller.status', [], 'seller.status', null],
        ];
    }

    public function test_the_strip_shows_the_button_with_or_without_a_title(): void
    {
        foreach ([[], ['pageTitle' => 'GST rates']] as $data) {
            $html = $this->strip('/admin/gst-rates/create', $data);

            $this->assertSame(1, substr_count($html, 'data-zo-back="/admin"'));
            $this->assertStringContainsString('href="'.route('admin.gst.index').'"', $html);
        }
    }

    public function test_the_dashboard_has_no_button(): void
    {
        $this->assertStringNotContainsString('data-zo-back', $this->strip('/admin', ['pageTitle' => 'Dashboard']));
    }

    /** @param  array<string, mixed>  $data */
    private function strip(string $uri, array $data): string
    {
        $request = Request::create($uri);
        $route = Route::getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);
        $this->app->instance('request', $request);
        View::share('panelHome', 'admin.dashboard');

        return view('cuba.layouts.breadcrumb', $data)->render();
    }
}
