<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Admin\Attribute\Livewire\AttributeForm;
use Modules\Admin\Attribute\Livewire\AttributeList;
use Modules\Admin\Auth\Http\Controllers\LogoutController;
use Modules\Admin\Auth\Livewire\LoginForm;
use Modules\Admin\Booking\Livewire\BookingDetail;
use Modules\Admin\Booking\Livewire\BookingList;
use Modules\Admin\BookingQuestion\Livewire\BookingQuestions;
use Modules\Admin\Category\CategoryLevel;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\Category\Livewire\CategoryList;
use Modules\Admin\Cms\Livewire\CmsPageForm;
use Modules\Admin\Cms\Livewire\CmsPageList;
use Modules\Admin\Commission\Livewire\CommissionSlabForm;
use Modules\Admin\Commission\Livewire\CommissionSlabList;
use Modules\Admin\Coupon\Livewire\SellerCouponList;
use Modules\Admin\Coupon\Livewire\StoreCouponForm;
use Modules\Admin\Customer\Livewire\CustomerDetail;
use Modules\Admin\Customer\Livewire\CustomerList;
use Modules\Admin\Dashboard\Livewire\Dashboard;
use Modules\Admin\Gst\Livewire\GstRateForm;
use Modules\Admin\Gst\Livewire\GstRateList;
use Modules\Admin\Http\Controllers\OrderInvoiceController;
use Modules\Admin\Http\Middleware\EnsureAdmin;
use Modules\Admin\Http\Middleware\ShareAdminNavigation;
use Modules\Admin\Order\Livewire\OrderDetail;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Payout\Livewire\PayoutLedger;
use Modules\Admin\Payout\Livewire\PayoutStatement;
use Modules\Admin\Payout\Livewire\SettlementRun;
use Modules\Admin\Pincode\Livewire\PincodeList;
use Modules\Admin\Refund\Http\Controllers\RefundPhotoController;
use Modules\Admin\Refund\Livewire\RefundRequestList;
use Modules\Admin\Refund\Livewire\RefundRequestReview;
use Modules\Admin\Report\Livewire\BookingReport;
use Modules\Admin\Report\Livewire\CategorySalesReport;
use Modules\Admin\Report\Livewire\CommissionReport;
use Modules\Admin\Report\Livewire\CustomerReport;
use Modules\Admin\Report\Livewire\ProductReport;
use Modules\Admin\Report\Livewire\RefundReport;
use Modules\Admin\Report\Livewire\ReportsOverview;
use Modules\Admin\Report\Livewire\SalesReport;
use Modules\Admin\Report\Livewire\SellerReport;
use Modules\Admin\Report\Livewire\SettlementReport;
use Modules\Admin\Report\Livewire\SubscriptionReport;
use Modules\Admin\Review\Livewire\ReviewList;
use Modules\Admin\Review\Livewire\ReviewModeration;
use Modules\Admin\Seller\Http\Controllers\SellerDocumentController;
use Modules\Admin\Seller\Livewire\InactiveSellerList;
use Modules\Admin\Seller\Livewire\SellerCategoryForm;
use Modules\Admin\Seller\Livewire\SellerCommissionForm;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Admin\Seller\Livewire\SellerListingDetail;
use Modules\Admin\Seller\Livewire\SellerListings;
use Modules\Admin\Seller\Livewire\SellerReview;
use Modules\Admin\Seller\Livewire\SellerZoneForm;
use Modules\Admin\Seller\Livewire\StoreRevenueForm;
use Modules\Admin\Setting\Livewire\BusinessSettingsForm;
use Modules\Admin\Setting\Livewire\MailSettingsForm;
use Modules\Admin\Setting\Livewire\ReviewSettingsForm;
use Modules\Admin\Setting\Livewire\SystemSettings;
use Modules\Admin\Subscription\Livewire\PlanCouponForm;
use Modules\Admin\Subscription\Livewire\PlanCouponList;
use Modules\Admin\Subscription\Livewire\PlanCouponUses;
use Modules\Admin\Subscription\Livewire\SellerSubscriptionList;
use Modules\Admin\Subscription\Livewire\SellerSubscriptionReview;
use Modules\Admin\Subscription\Livewire\SubscriptionPlanForm;
use Modules\Admin\Subscription\Livewire\SubscriptionPlanList;
use Modules\Admin\Support\Livewire\TicketDetail;
use Modules\Admin\Support\Livewire\TicketList;
use Modules\Admin\TableBooking\Livewire\TableBookingDetail;
use Modules\Admin\TableBooking\Livewire\TableBookingList;
// Disabled 16-12-2026 at the owner's request (Add Vendor):
// use Modules\Admin\Vendor\Livewire\VendorCreateForm;
use Modules\Admin\Vendor\Livewire\VendorList;
use Modules\Admin\Vendor\Livewire\VendorListings;
use Modules\Admin\Vendor\Livewire\VendorReview;
use Modules\Admin\Wallet\Livewire\AdjustmentForm;
use Modules\Admin\Wallet\Livewire\BankAccountList;
use Modules\Admin\Wallet\Livewire\LedgerList;
use Modules\Admin\Wallet\Livewire\WithdrawalQueue;
use Modules\Admin\WhatsApp\Livewire\WhatsAppPage;

/*
 * The admin panel. Sign-in is always /admin/login; every other route sits
 * behind EnsureAdmin, so no panel screen is reachable unauthenticated.
 */
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', LoginForm::class)->name('login');
    });

    Route::post('logout', LogoutController::class)
        ->middleware('auth')
        ->name('logout');

    Route::middleware([EnsureAdmin::class, ShareAdminNavigation::class])->group(function (): void {
        Route::get('/', Dashboard::class)->name('dashboard');
        require __DIR__.'/product-approvals.php';
        require __DIR__.'/selling-units.php';

        // Menu 2 — marketplace categories and subcategories: the same two
        // screens, with the level fixed by the route.
        foreach (CategoryLevel::cases() as $level) {
            Route::prefix($level->path())->name($level->routeName(''))->group(function () use ($level): void {
                Route::get('/', CategoryList::class)->defaults('level', $level->value)->name('index');
                Route::get('create', CategoryForm::class)->defaults('level', $level->value)->name('create');
                Route::get('{id}/edit', CategoryForm::class)->defaults('level', $level->value)->whereNumber('id')->name('edit');
            });
        }

        // Dynamic attributes of subcategories (points 14, 49).
        Route::prefix('attributes')->name('attribute.')->group(function (): void {
            Route::get('/', AttributeList::class)->name('index');
            Route::get('create', AttributeForm::class)->name('create');
            Route::get('{id}/edit', AttributeForm::class)->whereNumber('id')->name('edit');
        });

        // Vendor Management (points 61–64, multiple stores): seller accounts.
        Route::prefix('vendors')->name('vendor.')->group(function (): void {
            Route::get('/', VendorList::class)->name('index');
            // Disabled 16-12-2026 at the owner's request (Add Vendor):
            // Route::get('create', VendorCreateForm::class)->name('create');
            Route::get('{id}', VendorReview::class)->whereNumber('id')->name('review');
            // Points 69, 99: Vendor Details → Vendor Listings.
            Route::get('{id}/listings', VendorListings::class)->whereNumber('id')->name('listings');
            Route::get('{account}/documents/{document}', [SellerDocumentController::class, 'forAccount'])
                ->whereNumber(['account', 'document'])->name('document');
        });

        // Menu 3 — sellers
        // Services vertical (lane C): the questions a category asks at booking.
        Route::get('booking-questions', BookingQuestions::class)->name('booking-question.index');

        Route::prefix('sellers')->name('seller.')->group(function (): void {
            Route::get('/', SellerList::class)->name('index');
            // Stores the inactivity sweep deactivated, and those it reaches next.
            Route::get('inactive', InactiveSellerList::class)->name('inactive');
            Route::get('{id}', SellerReview::class)->whereNumber('id')->name('review');
            Route::get('{id}/zone', SellerZoneForm::class)->whereNumber('id')->name('zone');
            Route::get('{id}/category', SellerCategoryForm::class)->whereNumber('id')->name('category');
            // Vendor Listings: read-only; listings are managed in the Seller Panel.
            Route::get('{id}/listings', SellerListings::class)->whereNumber('id')->name('listings');
            Route::get('{id}/listings/{itemId}', SellerListingDetail::class)->whereNumber(['id', 'itemId'])->name('listing');
            // Requirements 6.2–6.8: revenue model, assign subscription, manual payment.
            Route::get('{id}/revenue', StoreRevenueForm::class)->whereNumber('id')->name('revenue');
            Route::get('{id}/commission', SellerCommissionForm::class)
                ->whereNumber('id')
                ->name('commission');
            Route::get('{seller}/documents/{document}', SellerDocumentController::class)
                ->whereNumber(['seller', 'document'])
                ->name('document');
        });

        // Menu 6 — shared commission slabs. A per-seller override is edited at
        // admin.seller.commission, which closes the outgoing row as it opens
        // the new one; this group only ever writes shared slabs.
        Route::prefix('commission')->name('commission.')->group(function (): void {
            Route::get('/', CommissionSlabList::class)->name('index');
            Route::get('create', CommissionSlabForm::class)->name('create');
            Route::get('{id}/edit', CommissionSlabForm::class)->whereNumber('id')->name('edit');
        });

        // Menu 7 — orders across every store. Unscoped by design: the console
        // reaches every order, and EnsureAdmin above is what makes that safe.
        Route::prefix('orders')->name('order.')->group(function (): void {
            Route::get('/', OrderList::class)->name('index');
            Route::get('{id}', OrderDetail::class)->whereNumber('id')->name('show');
            Route::get('{id}/invoice', OrderInvoiceController::class)->whereNumber('id')->name('invoice');
        });

        // Customer refund / return requests on delivered orders, and the decision.
        Route::prefix('refunds')->name('refund.')->group(function (): void {
            Route::get('/', RefundRequestList::class)->name('index');
            Route::get('{id}', RefundRequestReview::class)->whereNumber('id')->name('show');
            Route::get('{id}/photo', RefundPhotoController::class)->whereNumber('id')->name('photo');
        });

        // Menu 8 — settlement. `run` is declared before `{id}` so the literal
        // segment is never swallowed by the numeric one.
        Route::prefix('settlements')->name('payout.')->group(function (): void {
            Route::get('/', PayoutLedger::class)->name('index');
            Route::get('run', SettlementRun::class)->name('run');
            Route::get('{id}', PayoutStatement::class)->whereNumber('id')->name('show');
        });

        // Seller wallets: ledger, adjustments, withdrawal decisions, bank
        // verification. No {id} routes — rows are picked inside the screens.
        Route::prefix('wallets')->name('wallet.')->group(function (): void {
            Route::get('/', LedgerList::class)->name('ledger');
            Route::get('adjust', AdjustmentForm::class)->name('adjust');
            Route::get('withdrawals', WithdrawalQueue::class)->name('withdrawals');
            Route::get('bank-accounts', BankAccountList::class)->name('bank');
        });

        // Menu 9 — customer accounts. The id is scoped to UserRole::Customer in
        // the repository, so a seller's or an admin's id here is a 404 and not
        // an account this screen could block.
        Route::prefix('customers')->name('customer.')->group(function (): void {
            Route::get('/', CustomerList::class)->name('index');
            Route::get('{id}', CustomerDetail::class)->whereNumber('id')->name('show');
        });

        // Reports — a menu of their own. What is earned is delivered orders
        // and completed bookings, the same rule settlement uses, and is reachable only through
        // EnsureAdmin above.
        Route::prefix('reports')->name('report.')->group(function (): void {
            Route::get('/', ReportsOverview::class)->name('overview');
            Route::get('sales', SalesReport::class)->name('sales');
            Route::get('commission', CommissionReport::class)->name('commission');
            Route::get('subscriptions', SubscriptionReport::class)->name('subscriptions');
            Route::get('sellers', SellerReport::class)->name('sellers');
            Route::get('customers', CustomerReport::class)->name('customers');
            Route::get('products', ProductReport::class)->name('products');
            Route::get('category-sales', CategorySalesReport::class)->name('category-sales');
            Route::get('bookings', BookingReport::class)->name('bookings');
            Route::get('refunds', RefundReport::class)->name('refunds');
            Route::get('settlements', SettlementReport::class)->name('settlements');
        });

        // Requirement 10.4: support tickets from customers and sellers.
        Route::prefix('support')->name('support.')->group(function (): void {
            Route::get('/', TicketList::class)->name('index');
            Route::get('{id}', TicketDetail::class)->whereNumber('id')->name('show');
        });

        // Point 80 / requirement 13: service and table bookings — view and cancel with a reason.
        Route::prefix('bookings')->name('booking.')->group(function (): void {
            Route::get('/', BookingList::class)->name('index');
            Route::get('{id}', BookingDetail::class)->whereNumber('id')->name('show');
        });
        Route::prefix('table-bookings')->name('table-booking.')->group(function (): void {
            Route::get('/', TableBookingList::class)->name('index');
            Route::get('{id}', TableBookingDetail::class)->whereNumber('id')->name('show');
        });

        // Subscription plans sellers buy beside commission, and the stores'
        // requests on them. `plans` is declared before `{id}`.
        Route::prefix('subscriptions')->name('subscription.')->group(function (): void {
            Route::get('/', SellerSubscriptionList::class)->name('index');
            Route::get('plans', SubscriptionPlanList::class)->name('plan.index');
            Route::get('plans/create', SubscriptionPlanForm::class)->name('plan.create');
            Route::get('plans/{id}/edit', SubscriptionPlanForm::class)->whereNumber('id')->name('plan.edit');
            // ZooneOne's own discounts for sellers on those plans (not store coupons).
            Route::get('plan-coupons', PlanCouponList::class)->name('coupon.index');
            Route::get('plan-coupons/create', PlanCouponForm::class)->name('coupon.create');
            Route::get('plan-coupons/{id}/edit', PlanCouponForm::class)->whereNumber('id')->name('coupon.edit');
            Route::get('plan-coupons/{id}/uses', PlanCouponUses::class)->whereNumber('id')->name('coupon.uses');
            Route::get('{id}', SellerSubscriptionReview::class)->whereNumber('id')->name('show');
        });

        // GST slabs sellers pick per product.
        Route::prefix('gst-rates')->name('gst.')->group(function (): void {
            Route::get('/', GstRateList::class)->name('index');
            Route::get('create', GstRateForm::class)->name('create');
            Route::get('{id}/edit', GstRateForm::class)->whereNumber('id')->name('edit');
        });
        // The India pincode master, read-only (loaded by pincodes:import).
        Route::prefix('pincodes')->name('pincode.')->group(function (): void {
            Route::get('/', PincodeList::class)->name('index');
        });
        // Content pages shown on the storefront at /page/{slug}.
        Route::prefix('pages')->name('cms.')->group(function (): void {
            Route::get('/', CmsPageList::class)->name('index');
            Route::get('create', CmsPageForm::class)->name('create');
            Route::get('{id}/edit', CmsPageForm::class)->whereNumber('id')->name('edit');
        });
        require __DIR__.'/banners.php';
        require __DIR__.'/places.php';
        // Store coupons: list, export, deactivate for abuse, create for a store. No {id} route.
        Route::get('coupons', SellerCouponList::class)->name('coupon.index');
        Route::get('coupons/create', StoreCouponForm::class)->name('coupon.create');

        // Customer reviews: 1–3★ wait here for a decision; hidden only for a listed reason.
        Route::prefix('reviews')->name('review.')->group(function (): void {
            Route::get('/', ReviewList::class)->name('index');
            Route::get('{id}', ReviewModeration::class)->whereNumber('id')->name('show');
        });

        // Menu 11 — where each operational setting lives, read-only. No
        // settings table: three of the four already have an owner and the
        // fourth, tax, has no column to configure.
        //
        // Mail is the exception that writes: the SMTP account is an operations
        // detail that carries no money, and login codes ride on it, so an
        // operator owns it from here rather than over SSH. Why that is a
        // different answer from the gateway keys is argued in the
        // create_mail_settings_table migration.
        Route::prefix('settings')->name('setting.')->group(function (): void {
            Route::get('/', SystemSettings::class)->name('index');
            Route::get('mail', MailSettingsForm::class)->name('mail');
            Route::get('reviews', ReviewSettingsForm::class)->name('reviews');
            Route::get('business', BusinessSettingsForm::class)->name('business');
            // Engine address and key come from .env only; this page never edits them.
            Route::get('whatsapp', WhatsAppPage::class)->name('whatsapp');
        });
    });
});
