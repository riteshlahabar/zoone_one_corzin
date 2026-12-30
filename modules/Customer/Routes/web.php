<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Customer\Http\Controllers\BrandLogoController;
use Modules\Customer\Http\Controllers\LogoutController;
use Modules\Customer\Http\Controllers\OrderInvoiceController;
use Modules\Customer\Http\Controllers\PayLinkController;
use Modules\Customer\Http\Controllers\StoreShopPhotoController;
use Modules\Customer\Http\Controllers\WishlistHeartController;

/*
 * The customer storefront. Mounted at the site root and named customer.* by
 * CustomerServiceProvider, which wraps the whole file in the `web` middleware
 * group — so every route below carries EncryptCookies, StartSession and
 * ValidateCsrfToken. CustomerShellSmokeTest proves it, because /admin shipped
 * without them.
 *
 * Screens are mounted by their registered Livewire ALIAS, not by their class:
 *   Route::livewire('cart', 'customer.cart.cart-page')
 * Laravel validates a class-string route action the moment the file is loaded,
 * so naming classes here would break the whole site until all sixteen screens
 * existed. The alias defers that to dispatch time, which is what lets nine
 * agents build nine screens in parallel against a routes file that is already
 * finished. Aliases are declared in CustomerServiceProvider::COMPONENTS.
 *
 * Two tiers, and the split is deliberate:
 *
 *   public   — browse. A guest must reach the home page, the categories, a
 *              listing, an item and a store without signing in, or the
 *              storefront cannot be indexed or shared.
 *   customer — anything that belongs to a person: the cart, checkout, orders
 *              and the account screens. EnsureCustomer refuses a guest and a
 *              non-customer account alike.
 *
 * Every screen in the manifest already has its route here. A page agent
 * creates the component class and its view and NOTHING in this file.
 */

/* ---------------------------------------------------------------- public */

Route::livewire('/', 'customer.home.storefront')->name('home');

Route::livewire('categories', 'customer.catalog.category-directory')->name('categories');

/*
 * `{category}` is a category slug, not an id — there is nothing to enumerate
 * and nothing to scope, so no whereNumber here. ItemListing resolves it
 * through CatalogRepository and 404s on anything unpublished.
 */
Route::livewire('c/{category}', 'customer.catalog.item-listing')->name('catalog');

/* Header search: `?q=` is the term, `?in=` one result group. Both are normalised by SearchCriteria. */
Route::livewire('search', 'customer.search.search-results')->name('search');

/*
 * `/i/{id}`, `/stores/{id}` and `/places/{id}` are the only public ids on the
 * storefront (`/places/{id}` is a seller id, through the same filter).
 * Both are numeric and both must be resolved through a repository method that
 * filters on publicly-listed status — a published item, an approved and
 * tradeable seller. An id that does not pass that filter is a 404, never a
 * record. See docs/rules/security.md.
 */
Route::livewire('i/{id}', 'customer.catalog.item-detail')->whereNumber('id')->name('item');

Route::livewire('stores', 'customer.store.store-directory')->name('stores');
Route::livewire('stores/{id}', 'customer.store.store-profile')->whereNumber('id')->name('store');
/*
 * Book a table: `{id}` is a store, opened only through TableBookingDoor. A
 * guest may fill the form in; Book holds the choices and asks them to sign
 * in (PendingBooking), and nothing is booked without a signed-in customer.
 */
Route::livewire('stores/{id}/table', 'customer.table-booking.book-table')->whereNumber('id')->name('table.book');
/*
 * Book rooms at a lodge: `{id}` is a store, opened only through LodgingDoor. A
 * guest may choose rooms; paying asks them to sign in and comes back here.
 */
Route::livewire('stores/{id}/rooms', 'customer.lodging.book-lodging')->whereNumber('id')->name('lodging.book');

Route::livewire('places', 'customer.place.nearby-places')->name('places');
Route::livewire('places/{id}', 'customer.place.place-details')->whereNumber('id')->name('place');
/*
 * A place the admin added: only an active one, else 404. Links from when the
 * list came from OpenStreetMap or Google go to the list; those ids mean nothing now.
 */
Route::livewire('places/listed/{id}', 'customer.place.listed-place-details')->whereNumber('id')->name('place.listed');
Route::get('places/{source}/{old?}', fn () => redirect()->route('customer.places', [], 301))
    ->whereIn('source', ['osm', 'public'])->where('old', '.*');
/*
 * Petrol pumps: the list holds approved stores and the admin's places of that
 * type. `/petrol-pumps/{id}` is a store and `/petrol-pumps/listed/{id}` a
 * place, each through the same public filter as `/places`; another type is a 404.
 */
Route::livewire('petrol-pumps', 'customer.pump.pump-list')->name('pumps');
Route::livewire('petrol-pumps/{id}', 'customer.pump.pump-details')->whereNumber('id')->name('pump');
Route::livewire('petrol-pumps/listed/{id}', 'customer.pump.listed-pump-details')->whereNumber('id')->name('pump.listed');
/*
 * Market yard traders, the same way: `/market-yard/{id}` is a store and
 * `/market-yard/listed/{id}` a place the admin added. One page shows both.
 */
Route::livewire('market-yard', 'customer.market-yard.trader-list')->name('traders');
Route::livewire('market-yard/{id}', 'customer.market-yard.trader-page')->whereNumber('id')->name('trader');
Route::livewire('market-yard/listed/{id}', 'customer.market-yard.trader-page')->whereNumber('id')->defaults('listed', true)->name('trader.listed');
/*
 * Services (lane C). `{id}` is a service — a top-level items row — and is
 * resolved through ServiceRepository::findPublicService(), so a package id,
 * an unpublished service or a withdrawn provider is a 404.
 */
Route::livewire('services', 'customer.service.service-directory')->name('services');
Route::livewire('services/category/{category}', 'customer.service.provider-selection')->name('services.category');
Route::livewire('services/{id}', 'customer.service.service-detail')->whereNumber('id')->name('services.show');

/*
 * Offers & Deals. `{id}` is a coupon id, resolved through
 * OfferRepository::findLiveOffer() — an expired, blocked or used-up coupon, or
 * one whose store does not trade, is a 404.
 */
Route::livewire('offers', 'customer.offer.offer-list')->name('offers');
Route::livewire('offers/{id}', 'customer.offer.offer-details')->whereNumber('id')->name('offer');

/*
 * Admin-written content pages (terms, privacy…). `{slug}` resolves through
 * CmsPageRepository::findPublishedBySlug — an unpublished page is a 404.
 * `brand/*` streams the logo, the footer's own logo and the favicon from
 * Admin → Business settings;
 * `favicon.ico` is what a browser asks for when a page names no icon.
 */
Route::livewire('page/{slug}', 'customer.page.cms-page')->where('slug', '[a-z0-9-]+')->name('page');
Route::get('brand/logo', BrandLogoController::class)->name('brand.logo');
Route::get('brand/footer-logo', [BrandLogoController::class, 'footerLogo'])->name('brand.footer-logo');
Route::get('brand/favicon', [BrandLogoController::class, 'favicon'])->name('brand.favicon');
Route::get('favicon.ico', [BrandLogoController::class, 'rootFavicon'])->name('brand.root-favicon');
// A store with no cover shows its KYC shop photograph (see StoreShopPhotoController).
Route::get('stores/{id}/photo', StoreShopPhotoController::class)->whereNumber('id')->name('store.photo');
/*
 * The heart on every product card. Public so a guest's tap can send them to
 * sign in; the controller saves only for the signed-in customer and re-loads
 * the item through findForItemPage(). CSRF from `web`, plus a rate limit.
 */
Route::post('wishlist/items/{id}', WishlistHeartController::class)
    ->whereNumber('id')->middleware('throttle:60,1')->name('wishlist.heart');

/*
 * Sign in and register are one screen, as the design has them. `guest` keeps
 * a signed-in customer out of it; LoginRegister itself does the throttling
 * and the session regeneration.
 */
Route::middleware('guest')->group(function (): void {
    Route::livewire('login', 'customer.account.login-register')->name('login');

    // Both codes are asked for on the Sign in tab itself now: by email
    // (OtpLogin) and for the mobile number (MobileCodeSignIn). The old
    // addresses stay so links to them still work.
    Route::redirect('login/code', '/login?via=email')->name('login.code');
    Route::redirect('login/whatsapp', '/login')->name('login.whatsapp');
});

/* -------------------------------------------------------------- customer */

/*
 * No `auth` here on purpose — it would redirect a guest to the framework's
 * default route('login'), which this app does not define. EnsureCustomer
 * refuses the guest itself and sends it to /login, the same way
 * EnsureSellerRole guards /seller.
 */
Route::middleware('customer')->group(function (): void {
    Route::post('logout', LogoutController::class)->name('logout');

    /*
     * Cart and checkout. Neither carries an id: the basket is always the
     * signed-in customer's own, resolved from the authenticated user, so
     * there is no identifier anybody could swap. Quantity is the only number
     * the client may send — AddToCartAction and CartPricer own every price.
     */
    Route::livewire('cart', 'customer.cart.cart-page')->name('cart');
    Route::livewire('checkout', 'customer.checkout.checkout-page')->name('checkout');
    // The old payment page. Razorpay opens on the page itself now; its links go to the order or booking.
    Route::get('pay/{reference}', PayLinkController::class)
        ->where('reference', '[A-Za-z0-9\-]{6,32}')
        ->name('pay');

    /*
     * Orders. One list and the per-order screens. Every `{id}` below must be
     * loaded through OrderRepository's customer-scoped lookup, so another
     * customer's order id is a 404 rather than a leak — and it is checked on
     * every render, not only on mount.
     */
    Route::livewire('orders', 'customer.order.order-history')->name('orders');
    Route::livewire('orders/{id}', 'customer.order.order-detail')
        ->whereNumber('id')
        ->name('order');
    Route::get('orders/{id}/invoice', OrderInvoiceController::class)
        ->whereNumber('id')
        ->name('order.invoice');
    Route::livewire('orders/{id}/confirmation', 'customer.order.order-confirmation')
        ->whereNumber('id')
        ->name('order.confirmation');
    Route::livewire('orders/{id}/tracking', 'customer.order.order-tracking')
        ->whereNumber('id')
        ->name('order.tracking');
    Route::livewire('orders/{id}/returns', 'customer.order.order-returns')
        ->whereNumber('id')
        ->name('order.returns');

    /*
     * The account. None of these carries an id either: the record is always
     * the signed-in account's own. An address id appears only as a Livewire
     * action argument on the address book, where AddressRepository scopes it
     * to the authenticated customer.
     */
    Route::livewire('account', 'customer.account.account-profile')->name('account');
    Route::livewire('account/dashboard', 'customer.account.account-dashboard')->name('account.dashboard');
    Route::livewire('account/addresses', 'customer.account.address-book')->name('account.addresses');
    // Requirement 10.1: support tickets.
    Route::livewire('account/support', 'customer.support.support-tickets')->name('account.support');
    Route::livewire('account/security', 'customer.account.account-security')->name('account.security');

    /*
     * Engagement and support (lane B). No ids in these URLs either: every list
     * is read through a repository with Auth::id(), and an item, store, order
     * or review id appears only as a Livewire action argument that the screen
     * re-resolves inside the account.
     */
    Route::livewire('account/wishlist', 'customer.engagement.wishlist')->name('account.wishlist');
    Route::livewire('account/favourite-stores', 'customer.engagement.favourite-stores')
        ->name('account.favourite-stores');
    Route::livewire('account/recently-viewed', 'customer.engagement.recently-viewed')
        ->name('account.recently-viewed');
    Route::livewire('account/reviews', 'customer.engagement.reviews-ratings')->name('account.reviews');
    Route::livewire('account/help', 'customer.support.help-support')->name('account.help');

    /*
     * Bookings (lane C). The three `book/{id}` steps carry a SERVICE id and
     * keep the choices in the session; nothing is written until the last
     * step's PlaceBookingAction. Every `bookings/{id}` is loaded through
     * BookingRepository::findForCustomer(), so another customer's booking is
     * a 404 on every render.
     */
    Route::livewire('book/{id}', 'customer.service.booking-form')->whereNumber('id')->name('book');

    // A restaurant table booking of this customer (the form is public, above).
    Route::livewire('table-bookings/{id}', 'customer.table-booking.table-booking-page')->whereNumber('id')->name('table.show');
    // A stay at a lodge of this customer (the form is public, above).
    Route::livewire('lodging-bookings/{id}', 'customer.lodging.lodging-booking-page')->whereNumber('id')->name('lodging.show');
    Route::livewire('book/{id}/time', 'customer.service.booking-slot')->whereNumber('id')->name('book.time');
    Route::livewire('book/{id}/review', 'customer.service.booking-checkout')->whereNumber('id')->name('book.review');
    Route::livewire('account/bookings', 'customer.service.my-bookings')->name('bookings');
    Route::livewire('bookings/{id}', 'customer.service.booking-detail')->whereNumber('id')->name('booking');
    Route::livewire('bookings/{id}/confirmation', 'customer.service.booking-confirmation')
        ->whereNumber('id')
        ->name('booking.confirmation');
    Route::livewire('bookings/{id}/tracking', 'customer.service.booking-tracking')
        ->whereNumber('id')
        ->name('booking.tracking');
    Route::livewire('bookings/{id}/manage', 'customer.service.manage-booking')
        ->whereNumber('id')
        ->name('booking.manage');
});
