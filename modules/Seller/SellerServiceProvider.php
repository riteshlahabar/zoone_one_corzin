<?php

declare(strict_types=1);

namespace Modules\Seller;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Seller\Access\PanelGate;
use Modules\Seller\Account\Livewire\BankDetailsForm;
use Modules\Seller\Account\Livewire\OwnDetailsForm;
use Modules\Seller\Auth\Livewire\EmailCodeSignIn;
use Modules\Seller\Auth\Livewire\MobileCodeSignIn;
use Modules\Seller\Booking\Livewire\ServicePackages;
use Modules\Seller\Catalog\Livewire\ItemVariants;
use Modules\Seller\Http\Middleware\EnsureSellerApproved;
use Modules\Seller\Http\Middleware\EnsureSellerArea;
use Modules\Seller\Http\Middleware\EnsureSellerRole;
use Modules\Seller\Http\Middleware\ShareSellerMenu;
use Modules\Seller\Http\Middleware\TouchSellerActivity;
use Modules\Seller\Marketing\Livewire\AddOfferPopup;
use Modules\Seller\Shell\Livewire\LiveCounts;
use Modules\Seller\Store\Livewire\StoreHolidays;
use Modules\Seller\Store\Livewire\StoreShutter;
use Modules\Seller\Subscription\Livewire\PublishStorePopup;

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
        $this->registerComponents();
        $this->registerRoutes();

        // @sellerMay('seller.order.incoming') … @endsellerMay: may the signed-in user open that screen.
        Blade::if('sellerMay', fn (string $route): bool => app(PanelGate::class)->mayOpen($route));
    }

    /**
     * Only a **nested** Livewire component needs a name here. A full-page one
     * is already named by the class its route points at, which is why this
     * list stays short no matter how many screens the panel grows.
     */
    private function registerComponents(): void
    {
        // Re-run the seller gates on every Livewire action call too, so a
        // store that is suspended or no longer verified, or a staff user whose
        // permission was taken away, cannot keep pressing buttons from a page
        // it loaded before.
        Livewire::addPersistentMiddleware([EnsureSellerRole::class, EnsureSellerArea::class, EnsureSellerApproved::class]);

        Livewire::component('seller.store.shutter', StoreShutter::class);
        Livewire::component('seller.store.holidays', StoreHolidays::class);
        Livewire::component('seller.catalog.item-variants', ItemVariants::class);
        Livewire::component('seller.booking.service-packages', ServicePackages::class);
        Livewire::component('seller.shell.live-counts', LiveCounts::class);
        Livewire::component('seller.subscription.publish-popup', PublishStorePopup::class);
        Livewire::component('seller.marketing.add-offer-popup', AddOfferPopup::class);
        Livewire::component('seller.account.bank-details', BankDetailsForm::class);
        Livewire::component('seller.account.own-details', OwnDetailsForm::class);
        Livewire::component('seller.auth.mobile-code-sign-in', MobileCodeSignIn::class);
        Livewire::component('seller.auth.email-code-sign-in', EmailCodeSignIn::class);
    }

    private function registerMiddleware(Router $router): void
    {
        $router->aliasMiddleware('seller.role', EnsureSellerRole::class);
        $router->aliasMiddleware('seller.approved', EnsureSellerApproved::class);
        $router->aliasMiddleware('seller.area', EnsureSellerArea::class);
        $router->aliasMiddleware('seller.menu', ShareSellerMenu::class);
        $router->aliasMiddleware('seller.activity', TouchSellerActivity::class);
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
