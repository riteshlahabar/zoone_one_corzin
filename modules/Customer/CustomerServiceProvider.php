<?php

declare(strict_types=1);

namespace Modules\Customer;

use App\Enums\UserRole;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Customer\Engagement\Support\CardHearts;
use Modules\Customer\Home\Composers\HeroBannerComposer;
use Modules\Customer\Http\Middleware\EnsureCustomer;
use Modules\Customer\Http\Middleware\ShowMaintenancePage;
use Modules\Customer\Search\Composers\SearchBoxComposer;
use Modules\Customer\Shell\Composers\PageBannerComposer;
use Modules\Customer\Shell\Composers\StorefrontChromeComposer;

/**
 * Wires the customer storefront: its middleware alias, its one view
 * namespace, its Livewire component names and its routes.
 *
 * Presentation only — no domain binding lives here. The screen list below is
 * the whole storefront: a page agent adds the class and the view the alias
 * already names, and never edits this file or Routes/web.php.
 *
 * One entry in it is not a screen. `customer.shell.location-picker` is nested
 * in the layout header and has no route of its own, because the location it
 * sets is the thing every screen's listing filters on.
 */
final class CustomerServiceProvider extends ServiceProvider
{
    /**
     * alias => component class. Every screen is named here, not only the
     * nested ones, so nine agents building in parallel each know the exact
     * class they owe without opening the routes file.
     *
     * @var array<string, string>
     */
    private const COMPONENTS = [
        // Shell — nested in the layout, not routed. On every storefront screen.
        'customer.shell.location-picker' => 'Modules\Customer\Shell\Livewire\LocationPicker',
        'customer.shell.coverage-notice' => 'Modules\Customer\Shell\Livewire\CoverageNotice',
        'customer.shell.cart-link' => 'Modules\Customer\Shell\Livewire\CartLink',

        // Home
        'customer.home.storefront' => 'Modules\Customer\Home\Livewire\Storefront',
        'customer.home.popular-products' => 'Modules\Customer\Home\Livewire\PopularProducts',

        // Content pages — admin-written, /page/{slug}
        'customer.page.cms-page' => 'Modules\Customer\Page\Livewire\CmsPageView',

        // Catalog
        'customer.catalog.category-directory' => 'Modules\Customer\Catalog\Livewire\CategoryDirectory',
        'customer.catalog.item-listing' => 'Modules\Customer\Catalog\Livewire\ItemListing',
        'customer.catalog.item-detail' => 'Modules\Customer\Catalog\Livewire\ItemDetail',
        // Nested on the item page: "More from this store" and "You may also like".
        'customer.catalog.related-items' => 'Modules\Customer\Catalog\Livewire\RelatedItems',

        // Search — the header's search box lands here
        'customer.search.search-results' => 'Modules\Customer\Search\Livewire\SearchResults',

        // Cart and checkout
        'customer.cart.cart-page' => 'Modules\Customer\Cart\Livewire\CartPage',
        'customer.checkout.checkout-page' => 'Modules\Customer\Checkout\Livewire\CheckoutPage',
        // Nested: the Pay now button on an unpaid order's or booking's own page.
        'customer.payment.pay-now' => 'Modules\Customer\Payment\Livewire\PayNow',
        'customer.support.support-tickets' => 'Modules\Customer\Support\Livewire\SupportTickets',

        // Orders
        'customer.order.order-history' => 'Modules\Customer\Order\Livewire\OrderHistory',
        'customer.order.order-detail' => 'Modules\Customer\Order\Livewire\OrderDetail',
        'customer.order.order-confirmation' => 'Modules\Customer\Order\Livewire\OrderConfirmation',
        'customer.order.order-tracking' => 'Modules\Customer\Order\Livewire\OrderTracking',
        'customer.order.order-returns' => 'Modules\Customer\Order\Livewire\OrderReturns',

        // Stores
        'customer.store.store-directory' => 'Modules\Customer\Store\Livewire\StoreDirectory',
        'customer.store.store-profile' => 'Modules\Customer\Store\Livewire\StoreProfile',
        'customer.store.store-offers' => 'Modules\Customer\Store\Livewire\StoreOffers',

        // Offers & Deals — live seller coupons
        'customer.offer.offer-list' => 'Modules\Customer\Offer\Livewire\OfferList',
        'customer.offer.offer-details' => 'Modules\Customer\Offer\Livewire\OfferDetails',

        // Nearby places — the admin's places, and an approved store seen as a place to visit
        'customer.place.nearby-places' => 'Modules\Customer\Place\Livewire\NearbyPlaces',
        'customer.place.place-details' => 'Modules\Customer\Place\Livewire\PlaceDetails',
        'customer.place.listed-place-details' => 'Modules\Customer\Place\Livewire\ListedPlaceDetails',

        // Petrol pumps — approved stores and the admin's places of that type
        'customer.pump.pump-list' => 'Modules\Customer\Pump\Livewire\PumpList',
        'customer.pump.pump-details' => 'Modules\Customer\Pump\Livewire\PumpDetails',
        'customer.pump.listed-pump-details' => 'Modules\Customer\Pump\Livewire\ListedPumpDetails',

        // Market yard — traders and suppliers, stores and the admin's places alike
        'customer.market-yard.trader-list' => 'Modules\Customer\MarketYard\Livewire\TraderList',
        'customer.market-yard.trader-page' => 'Modules\Customer\MarketYard\Livewire\TraderPage',

        // Account
        'customer.account.login-register' => 'Modules\Customer\Account\Livewire\LoginRegister',
        'customer.account.otp-login' => 'Modules\Customer\Account\Livewire\OtpLogin',
        'customer.account.mobile-code-sign-in' => 'Modules\Customer\Account\Livewire\MobileCodeSignIn',
        'customer.account.account-profile' => 'Modules\Customer\Account\Livewire\AccountProfile',
        'customer.account.address-book' => 'Modules\Customer\Account\Livewire\AddressBook',
        'customer.account.account-dashboard' => 'Modules\Customer\Account\Livewire\AccountDashboard',
        'customer.account.account-security' => 'Modules\Customer\Account\Livewire\AccountSecurity',

        // Engagement — lane B. The two buttons are nested on the item and store
        // pages and have no route; the four lists are account screens.
        'customer.engagement.wishlist-button' => 'Modules\Customer\Engagement\Livewire\WishlistButton',
        'customer.engagement.favourite-entry-button' => 'Modules\Customer\Engagement\Livewire\FavouriteEntryButton',
        'customer.engagement.favourite-store-button' => 'Modules\Customer\Engagement\Livewire\FavouriteStoreButton',
        'customer.engagement.wishlist' => 'Modules\Customer\Engagement\Livewire\Wishlist',
        'customer.engagement.favourite-stores' => 'Modules\Customer\Engagement\Livewire\FavouriteStores',
        'customer.engagement.recently-viewed' => 'Modules\Customer\Engagement\Livewire\RecentlyViewed',
        // Nested in the layout: the popup after an order arrives, and the form behind every Rate & Review button.
        'customer.engagement.review-popup' => 'Modules\Customer\Engagement\Livewire\ReviewPopup',
        'customer.engagement.reviews-ratings' => 'Modules\Customer\Engagement\Livewire\ReviewsRatings',
        // Nested in the page of a petrol pump or a market yard trader.
        'customer.engagement.open-reviews' => 'Modules\Customer\Engagement\Livewire\OpenReviews',

        // Support — lane B
        'customer.support.help-support' => 'Modules\Customer\Support\Livewire\HelpSupport',

        // Services and bookings — lane C
        'customer.service.service-directory' => 'Modules\Customer\Service\Livewire\ServiceDirectory',
        'customer.service.provider-selection' => 'Modules\Customer\Service\Livewire\ProviderSelection',
        'customer.service.service-detail' => 'Modules\Customer\Service\Livewire\ServiceDetail',
        'customer.service.booking-form' => 'Modules\Customer\Service\Livewire\BookingForm',
        'customer.service.booking-slot' => 'Modules\Customer\Service\Livewire\BookingSlot',
        'customer.service.booking-checkout' => 'Modules\Customer\Service\Livewire\BookingCheckout',
        'customer.service.booking-confirmation' => 'Modules\Customer\Service\Livewire\BookingConfirmation',
        'customer.service.booking-detail' => 'Modules\Customer\Service\Livewire\BookingDetail',
        'customer.service.booking-tracking' => 'Modules\Customer\Service\Livewire\BookingTracking',
        'customer.service.manage-booking' => 'Modules\Customer\Service\Livewire\ManageBooking',
        'customer.service.my-bookings' => 'Modules\Customer\Service\Livewire\MyBookings',
        'customer.table-booking.book-table' => 'Modules\Customer\TableBooking\Livewire\BookTable',
        'customer.table-booking.table-booking-page' => 'Modules\Customer\TableBooking\Livewire\TableBookingPage',
        'customer.table-booking.my-table-bookings' => 'Modules\Customer\TableBooking\Livewire\MyTableBookings',
        'customer.lodging.book-lodging' => 'Modules\Customer\Lodging\Livewire\BookLodging',
        'customer.lodging.lodging-booking-page' => 'Modules\Customer\Lodging\Livewire\LodgingBookingPage',
        'customer.lodging.my-lodging-bookings' => 'Modules\Customer\Lodging\Livewire\MyLodgingBookings',
    ];

    public function register(): void
    {
        // One wishlist read per request for every product-card heart on the page.
        $this->app->scoped(CardHearts::class);
    }

    public function boot(Router $router): void
    {
        $this->registerMiddleware($router);
        $this->registerViewNamespace();
        // The storefront treats only a customer as signed in. Sellers and admins
        // share the session guard but have their own panels, so on this site
        // they see the guest header and keep their panel session.
        Blade::if('customer', fn (): bool => Auth::user()?->role === UserRole::Customer);
        $this->registerComponents();
        $this->registerRoutes();
        View::composer(
            ['customer::layouts.partials.header', 'customer::layouts.partials.footer', 'customer::home._seller-banner'],
            StorefrontChromeComposer::class,
        );
        View::composer('customer::layouts.partials.header', SearchBoxComposer::class);
        View::composer('customer::home._hero', HeroBannerComposer::class);
        View::composer(array_keys(PageBannerComposer::VIEWS), PageBannerComposer::class);
    }

    private function registerMiddleware(Router $router): void
    {
        $router->aliasMiddleware('customer', EnsureCustomer::class);
    }

    /**
     * One `customer::` namespace over every sub-module's `Views` directory, as
     * the admin panel does. `Shell/Views/layouts/app.blade.php` is therefore
     * `customer::layouts.app`, and `Catalog/Views/catalog/listing.blade.php`
     * is `customer::catalog.listing` — the module folder inside `Views` is
     * what keeps two modules' `listing` views apart.
     */
    private function registerViewNamespace(): void
    {
        $this->loadViewsFrom($this->viewPaths(), 'customer');
    }

    /** @return list<string> */
    private function viewPaths(): array
    {
        $paths = glob(__DIR__.'/*/Views', GLOB_ONLYDIR);

        return $paths === false ? [] : $paths;
    }

    private function registerComponents(): void
    {
        foreach (self::COMPONENTS as $alias => $component) {
            Livewire::component($alias, $component);
        }
    }

    /**
     * The storefront sits at the site root, so there is no URL prefix — only
     * a `customer.` name prefix.
     *
     * `Route::middleware('web')` is the whole point of this method. The admin
     * module loads its routes with `loadRoutesFrom()` and no middleware group,
     * which leaves all 16 /admin routes without StartSession, EncryptCookies
     * or ValidateCsrfToken. The storefront takes the seller module's shape
     * instead, and CustomerShellSmokeTest fails the build if it ever drifts.
     */
    private function registerRoutes(): void
    {
        // ShowMaintenancePage sits on this group only, so the admin and seller
        // panels never see the storefront maintenance switch. It is also made
        // persistent so a Livewire action from an already-open storefront page
        // is refused the same way. EnsureCustomer is persistent for the same
        // reason: a button pressed on an account page after the customer was
        // signed out or blocked is refused, not just scoped to nobody.
        Livewire::addPersistentMiddleware([ShowMaintenancePage::class, EnsureCustomer::class]);

        Route::middleware(['web', ShowMaintenancePage::class])
            ->name('customer.')
            ->group(__DIR__.'/Routes/web.php');
    }
}
