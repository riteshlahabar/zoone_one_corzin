<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Seller\Account\Http\Controllers\KycDocumentController;
use Modules\Seller\Account\Http\Controllers\ShopQrDownloadController;
use Modules\Seller\Account\Livewire\ChangePasswordForm;
use Modules\Seller\Account\Livewire\KycDocuments;
use Modules\Seller\Account\Livewire\ShopQrCode;
use Modules\Seller\Auth\Livewire\ApprovalStatus;
use Modules\Seller\Auth\Livewire\ForgotPassword;
use Modules\Seller\Auth\Livewire\Login;
use Modules\Seller\Auth\Livewire\Register;
use Modules\Seller\Booking\Livewire\BookingDetail;
use Modules\Seller\Booking\Livewire\BookingQueue;
use Modules\Seller\Booking\Livewire\BookingRulesForm;
use Modules\Seller\Booking\Livewire\EnquiryInbox;
use Modules\Seller\Booking\Livewire\EnquiryReply;
use Modules\Seller\Booking\Livewire\SlotSchedule;
use Modules\Seller\Catalog\Livewire\ItemForm;
use Modules\Seller\Catalog\Livewire\ItemList;
use Modules\Seller\Catalog\Livewire\ServiceForm;
use Modules\Seller\Catalog\Livewire\ServiceList;
use Modules\Seller\Catalog\Livewire\StockBoard;
use Modules\Seller\Http\Controllers\LogoutController;
use Modules\Seller\Http\Controllers\NoAccessController;
use Modules\Seller\Http\Controllers\OrderInvoiceController;
use Modules\Seller\Http\Controllers\RazorpayWebhookController;
use Modules\Seller\Http\Controllers\RefundPhotoController;
use Modules\Seller\Marketing\Livewire\CouponForm;
use Modules\Seller\Marketing\Livewire\CouponList;
use Modules\Seller\Order\Livewire\ActiveOrders;
use Modules\Seller\Order\Livewire\CompletedOrders;
use Modules\Seller\Order\Livewire\IncomingOrders;
use Modules\Seller\Order\Livewire\OrderDetail;
use Modules\Seller\Order\Livewire\RefundRequests;
use Modules\Seller\Payout\Livewire\EarningsStatement;
use Modules\Seller\Payout\Livewire\EarningsSummary;
use Modules\Seller\Review\Livewire\ReviewList;
use Modules\Seller\Shell\Livewire\Dashboard;
use Modules\Seller\Staff\Livewire\StaffForm;
use Modules\Seller\Staff\Livewire\StaffList;
use Modules\Seller\Store\Livewire\SalesCoverage;
use Modules\Seller\Store\Livewire\StoreCreateForm;
use Modules\Seller\Store\Livewire\StoreList;
use Modules\Seller\Store\Livewire\StoreProfileForm;
use Modules\Seller\Store\Livewire\StoreStorefrontForm;
use Modules\Seller\Store\Livewire\StoreTimingsForm;
use Modules\Seller\Store\Livewire\StoreView;
use Modules\Seller\Subscription\Livewire\SubscriptionPlans;
use Modules\Seller\Support\Livewire\SupportTickets;
use Modules\Seller\TableBooking\Livewire\DiningTableForm;
use Modules\Seller\TableBooking\Livewire\DiningTableList;
use Modules\Seller\TableBooking\Livewire\TableBookingDetail;
use Modules\Seller\TableBooking\Livewire\TableBookingQueue;
use Modules\Seller\TableBooking\Livewire\TableBookingSetup;
use Modules\Seller\TableBooking\Livewire\TableView;
use Modules\Seller\Wallet\Livewire\WalletLedger;
use Modules\Seller\Wallet\Livewire\WithdrawalForm;
use Modules\Seller\Wallet\Livewire\WithdrawalList;

/*
 * Seller panel. Prefixed /seller and named seller.* by SellerServiceProvider.
 *
 * Four layers of gate, outside in:
 *   guest        — login, registration and password reset
 *   seller.role  — a signed-in, active seller account or staff user
 *   seller.area     — the owner, or a staff user with the route's permission
 *   seller.approved — a store that may actually trade
 *
 * Which permission a route needs is declared in Modules\Seller\Access\RouteAreas.
 * A new route is the owner's alone until it is listed there.
 *
 * seller.activity is not a gate: it stamps last_active_at so the nightly
 * inactivity sweep can tell a working store from an abandoned one.
 *
 * Screens still to come are deliberately absent rather than stubbed; the
 * sidebar drops any menu item whose route is not registered yet.
 */

/*
 * All three are `guest`-only: a signed-in seller has no business on any,
 * and the middleware sends them to the panel instead.
 *
 * Register creates the account at UserRole::Seller with the store Pending, so
 * the owner lands on /seller/status inside the `seller.role` gate below and
 * outside `seller.approved` — the two KYC screens are reachable, the rest of
 * the panel is not. That is the whole approval flow, and it was built before
 * anything could create a seller to walk it.
 */

/*
 * Razorpay's webhook. Outside every panel gate because Razorpay, not a
 * person, calls it; the controller refuses anything whose HMAC signature does
 * not verify. CSRF is exempted for this one path in bootstrap/app.php.
 */
Route::post('razorpay/webhook', RazorpayWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('razorpay.webhook');
Route::middleware('guest')->group(function (): void {
    Route::get('login', Login::class)->name('login');
    Route::get('register', Register::class)->name('register');
    Route::get('forgot-password', ForgotPassword::class)->name('password.forgot');
});

/*
 * No `auth` here on purpose. It would run ahead of EnsureSellerRole and send a
 * guest to the framework's default route('login'), which this app does not
 * define — a 500 instead of a redirect. EnsureSellerRole already refuses a
 * guest and sends it to /seller/login, exactly as EnsureAdmin does for /admin.
 */
Route::middleware(['seller.role', 'seller.activity', 'seller.menu', 'seller.area'])->group(function (): void {
    Route::post('logout', LogoutController::class)->name('logout');

    // Reachable at any status — this is where a pending store is sent.
    Route::get('status', ApprovalStatus::class)->name('status');

    /*
     * Account. Outside the `seller.approved` gate on purpose: these two
     * screens are what a pending or rejected store is here to use. KYC is
     * how it gets approved, and a password can need changing at any time.
     * The seller's own name, email and mobile are on My store > Profile, and
     * on the status screen above until that opens.
     *
     * The document route carries an id, like the order and item routes do.
     * KycDocumentController scopes the lookup to CurrentStore, so another
     * store's document id is a 404 rather than a download.
     */
    Route::get('kyc', KycDocuments::class)->name('kyc');
    Route::get('kyc/{document}', KycDocumentController::class)
        ->whereNumber('document')
        ->name('kyc.document');

    Route::get('account', ChangePasswordForm::class)->name('account');

    // Staff users: the owner's screens. Every {id} is scoped by findForAccount().
    Route::prefix('staff')->name('staff.')->group(function (): void {
        Route::get('/', StaffList::class)->name('index');
        Route::get('create', StaffForm::class)->name('create');
        Route::get('{id}/edit', StaffForm::class)->whereNumber('id')->name('edit');
    });

    // What a staff user sees when no shop is open to it.
    Route::get('no-access', NoAccessController::class)->name('no-access');

    // Requirement 10.2: support tickets, at any account status.
    Route::get('support', SupportTickets::class)->name('support');

    // Store Management (multiple stores): open at every account status, so the
    // KYC message and the disabled Add Store are what a not-yet-approved
    // seller sees. Every screen resolves stores through the signed-in account.
    Route::prefix('stores')->name('stores.')->group(function (): void {
        Route::get('/', StoreList::class)->name('index');
        Route::get('create', StoreCreateForm::class)->name('create');
        Route::get('{id}', StoreView::class)->whereNumber('id')->name('show');
    });

    Route::middleware('seller.approved')->group(function (): void {
        Route::get('/', Dashboard::class)->name('dashboard');

        /*
         * Orders. Three queues and one detail screen, because the three tabs
         * are three jobs — decide, work, look up — and only the detail screen
         * changes a status.
         *
         * `{id}` here is scoped by OrderRepository::findForSeller(), so another
         * store's order id is a 404 rather than a leak. It is the only id in
         * the Order routes, and it is checked on every load, not just on mount.
         */
        Route::prefix('orders')->name('order.')->group(function (): void {
            Route::get('incoming', IncomingOrders::class)->name('incoming');
            Route::get('active', ActiveOrders::class)->name('active');
            Route::get('completed', CompletedOrders::class)->name('completed');
            // Scoped by RefundRequestRepository::sellerQuery() / findForSeller().
            Route::get('refunds', RefundRequests::class)->name('refunds');
            Route::get('refunds/{id}/photo', RefundPhotoController::class)->whereNumber('id')->name('refund-photo');
            Route::get('{id}', OrderDetail::class)->whereNumber('id')->name('show');
            Route::get('{id}/invoice', OrderInvoiceController::class)->whereNumber('id')->name('invoice');
        });

        /*
         * Catalog. The list and the stock board both start from
         * ItemRepository::queryForSeller(), and the edit form loads through
         * findForSeller(), so no catalog screen can reach another store's rows.
         */
        Route::prefix('items')->name('item.')->group(function (): void {
            Route::get('/', ItemList::class)->name('index');
            Route::get('create', ItemForm::class)->name('create');
            Route::get('stock', StockBoard::class)->name('stock');
            Route::get('{id}/edit', ItemForm::class)->whereNumber('id')->name('edit');
        });

        // Services: the list narrows OwnCatalogTable to kind = service; the form's
        // {id} is scoped by findOwnedService().
        Route::prefix('services')->name('service.')->group(function (): void {
            Route::get('/', ServiceList::class)->name('index');
            Route::get('create', ServiceForm::class)->name('create');
            Route::get('{id}/edit', ServiceForm::class)->whereNumber('id')->name('edit');
        });

        /*
         * Earnings. Read-only, and derived: both screens sum the commission
         * and payout snapshots the orders already carry, so nothing here
         * computes money and nothing here writes it.
         *
         * Named payout.* because that is what the menu and the settlement
         * domain call it; the actual transfer records are not built yet, so
         * these two screens answer "what have I earned", not "what has been
         * paid". No {id}: the store comes from CurrentStore.
         */
        // Services vertical (lane C). Every id is re-scoped to the signed-in store.
        Route::prefix('bookings')->name('booking.')->group(function (): void {
            Route::get('/', BookingQueue::class)->name('index');
            Route::get('slots', SlotSchedule::class)->name('slots');
            Route::get('rules', BookingRulesForm::class)->name('rules');
            Route::get('{id}', BookingDetail::class)->whereNumber('id')->name('show');
        });

        // Restaurant tables, for Food stores only (OpensFoodStore). Every id is
        // looked up inside the open store.
        Route::prefix('table-bookings')->name('table-booking.')->group(function (): void {
            Route::get('/', TableBookingQueue::class)->name('index');
            Route::get('view', TableView::class)->name('view');
            Route::get('tables', DiningTableList::class)->name('tables');
            Route::get('tables/create', DiningTableForm::class)->name('tables.create');
            Route::get('tables/{id}/edit', DiningTableForm::class)->whereNumber('id')->name('tables.edit');
            Route::get('setup', TableBookingSetup::class)->name('setup');
            Route::get('{id}', TableBookingDetail::class)->whereNumber('id')->name('show');
        });

        // A lodge's rooms and bookings, for Lodging stores only (OpensLodgingStore).
        Route::prefix('lodging')->name('lodging.')->group(__DIR__.'/lodging.php');
        Route::prefix('petrol-pump')->name('pump.')->group(__DIR__.'/pump.php');

        // A trader's details and products, for Market Yard stores only (OpensTraderStore).
        Route::prefix('trader')->name('trader.')->group(__DIR__.'/trader.php');

        Route::prefix('enquiries')->name('enquiry.')->group(function (): void {
            Route::get('/', EnquiryInbox::class)->name('index');
            Route::get('{id}', EnquiryReply::class)->whereNumber('id')->name('show');
        });

        // Marketing → Coupons. The {id} is scoped by CouponRepository::findForSeller().
        Route::prefix('coupons')->name('coupon.')->group(function (): void {
            Route::get('/', CouponList::class)->name('index');
            Route::get('create', CouponForm::class)->name('create');
            Route::get('{id}/edit', CouponForm::class)->whereNumber('id')->name('edit');
        });

        // Published reviews of the signed-in store, read-only. No {id}.
        Route::get('reviews', ReviewList::class)->name('review.index');

        // Account → Shop QR Code. No {id}: the page and both files are CurrentStore's.
        Route::get('shop-qr', ShopQrCode::class)->name('shop-qr');
        Route::get('shop-qr/png', [ShopQrDownloadController::class, 'png'])->name('shop-qr.png');
        Route::get('shop-qr/pdf', [ShopQrDownloadController::class, 'pdf'])->name('shop-qr.pdf');

        // The store's plan. No {id}: the store is CurrentStore, and a picked
        // plan is re-read as an active plan before anything is written.
        Route::get('subscription', SubscriptionPlans::class)->name('subscription.index');

        Route::prefix('earnings')->name('payout.')->group(function (): void {
            Route::get('/', EarningsSummary::class)->name('index');
            Route::get('statement', EarningsStatement::class)->name('statements');
        });

        // Wallet: ledger, withdrawals, bank details. No {id} anywhere — the
        // store is CurrentStore and every query is scoped to it.
        Route::prefix('wallet')->name('wallet.')->group(function (): void {
            Route::get('/', WalletLedger::class)->name('index');
            Route::get('withdrawals', WithdrawalList::class)->name('withdrawals');
            Route::get('withdrawals/request', WithdrawalForm::class)->name('withdraw');
            // Bank details live on the KYC screen — one source of truth.
            Route::redirect('bank', '/seller/kyc#bank-details')->name('bank');
        });

        /*
         * The store's own settings. None of these carries an {id}: the record
         * is always the signed-in account's own, resolved by CurrentStore, so
         * there is no identifier a seller could swap for someone else's.
         *
         * The open/closed shutter has no route — it is an inline Livewire
         * switch on the dashboard, because a seller flips it all day.
         */
        Route::prefix('store')->name('store.')->group(function (): void {
            Route::get('profile', StoreProfileForm::class)->name('profile');
            Route::get('storefront', StoreStorefrontForm::class)->name('storefront');
            Route::get('timings', StoreTimingsForm::class)->name('timings');
            // The shop location and fulfilment moved into the profile; old bookmarks still work.
            Route::redirect('zone', '/seller/store/profile')->name('zone');
            // Delivery / Service Areas: always the signed-in store's own, never an id.
            Route::get('coverage', SalesCoverage::class)->name('coverage');
        });
    });
});
