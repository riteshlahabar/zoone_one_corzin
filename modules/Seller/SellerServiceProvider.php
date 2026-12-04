<?php

declare(strict_types=1);

namespace Modules\Seller;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Seller\Http\Middleware\EnsureSellerApproved;
use Modules\Seller\Http\Middleware\EnsureSellerRole;
use Modules\Seller\Http\Middleware\ShareSellerMenu;

/**
 * Wires the seller panel: its middleware aliases, its routes and one view
 * namespace per sub-module. Presentation only — no domain binding lives here.
 */
final class SellerServiceProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $this->registerMiddleware($router);
        $this->registerViewNamespaces();
        $this->registerRoutes();
    }

    private function registerMiddleware(Router $router): void
    {
        $router->aliasMiddleware('seller.role', EnsureSellerRole::class);
        $router->aliasMiddleware('seller.approved', EnsureSellerApproved::class);
        $router->aliasMiddleware('seller.menu', ShareSellerMenu::class);
    }

    /**
     * Each sub-module owns its views under `<Module>/Views` and is reached as
     * `seller-<module>::<view>`, so two modules can both have a `list` view
     * without colliding and no new module needs a line added here.
     */
    private function registerViewNamespaces(): void
    {
        foreach (glob(__DIR__.'/*/Views') ?: [] as $path) {
            $module = strtolower(basename(dirname($path)));

            $this->loadViewsFrom($path, "seller-{$module}");
        }
    }

    private function registerRoutes(): void
    {
        Route::middleware('web')
            ->prefix('seller')
            ->name('seller.')
            ->group(__DIR__.'/Routes/web.php');
    }
}
