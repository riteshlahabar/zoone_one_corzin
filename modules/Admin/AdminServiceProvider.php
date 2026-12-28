<?php

declare(strict_types=1);

namespace Modules\Admin;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Admin\Attribute\Livewire\AttributeForm;
use Modules\Admin\Attribute\Livewire\AttributeList;
use Modules\Admin\Auth\Livewire\LoginForm;
use Modules\Admin\Banner\Livewire\HomeBannerForm;
use Modules\Admin\Banner\Livewire\HomeBannerList;
use Modules\Admin\Banner\Livewire\PageBannerForm;
use Modules\Admin\Banner\Livewire\PageBannerList;
use Modules\Admin\Booking\Livewire\BookingDetail;
use Modules\Admin\Booking\Livewire\BookingList;
use Modules\Admin\Category\Livewire\CategoryForm;
use Modules\Admin\Category\Livewire\CategoryList;
use Modules\Admin\Cms\Livewire\CmsPageForm;
use Modules\Admin\Cms\Livewire\CmsPageList;
use Modules\Admin\Commission\Livewire\CommissionSlabForm;
use Modules\Admin\Commission\Livewire\CommissionSlabList;
use Modules\Admin\Coupon\Livewire\StoreCouponForm;
use Modules\Admin\Customer\Livewire\CustomerDetail;
use Modules\Admin\Customer\Livewire\CustomerList;
use Modules\Admin\Dashboard\Livewire\Dashboard;
use Modules\Admin\Gst\Livewire\GstRateForm;
use Modules\Admin\Gst\Livewire\GstRateList;
use Modules\Admin\Http\Middleware\EnsureAdmin;
use Modules\Admin\Order\Livewire\OrderDetail;
use Modules\Admin\Order\Livewire\OrderList;
use Modules\Admin\Payout\Livewire\PayoutLedger;
use Modules\Admin\Payout\Livewire\PayoutStatement;
use Modules\Admin\Payout\Livewire\SettlementRun;
use Modules\Admin\Pincode\Livewire\PincodeList;
use Modules\Admin\Place\Livewire\PlaceForm;
use Modules\Admin\Place\Livewire\PlaceList;
use Modules\Admin\ProductApproval\Livewire\ProductApprovalList;
use Modules\Admin\ProductApproval\Livewire\ProductApprovalReview;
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
use Modules\Admin\Seller\Livewire\InactiveSellerList;
use Modules\Admin\Seller\Livewire\SellerAccountHistory;
use Modules\Admin\Seller\Livewire\SellerCategoryForm;
use Modules\Admin\Seller\Livewire\SellerCommissionForm;
use Modules\Admin\Seller\Livewire\SellerList;
use Modules\Admin\Seller\Livewire\SellerListingDetail;
use Modules\Admin\Seller\Livewire\SellerListings;
use Modules\Admin\Seller\Livewire\SellerReview;
use Modules\Admin\Seller\Livewire\SellerZoneForm;
use Modules\Admin\Seller\Livewire\StoreRevenueForm;
use Modules\Admin\SellingUnit\Livewire\SellingUnitForm;
use Modules\Admin\SellingUnit\Livewire\SellingUnitList;
use Modules\Admin\Setting\Livewire\BusinessSettingsForm;
use Modules\Admin\Setting\Livewire\MailSettingsForm;
use Modules\Admin\Setting\Livewire\ReviewSettingsForm;
use Modules\Admin\Setting\Livewire\SeoSettingsForm;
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
use Modules\Admin\Vendor\Livewire\VendorCreateForm;
use Modules\Admin\Vendor\Livewire\VendorList;
use Modules\Admin\Vendor\Livewire\VendorListings;
use Modules\Admin\Vendor\Livewire\VendorReview;
use Modules\Admin\WhatsApp\Livewire\WhatsAppConnection;
use Modules\Admin\WhatsApp\Livewire\WhatsAppLog;
use Modules\Admin\WhatsApp\Livewire\WhatsAppMessages;
use Modules\Admin\WhatsApp\Livewire\WhatsAppPage;
use Modules\Admin\WhatsApp\Livewire\WhatsAppTestMessage;

/**
 * One provider for the Admin module. Presentation only — it registers routes,
 * views and Livewire components, and knows nothing about the other modules.
 */
class AdminServiceProvider extends ServiceProvider
{
    /** @var array<string, class-string> alias => component */
    private const COMPONENTS = [
        'admin.whatsapp-page' => WhatsAppPage::class,
        'admin.whatsapp-connection' => WhatsAppConnection::class,
        'admin.whatsapp-test-message' => WhatsAppTestMessage::class,
        'admin.whatsapp-messages' => WhatsAppMessages::class,
        'admin.whatsapp-log' => WhatsAppLog::class,
        'admin.login-form' => LoginForm::class,
        'admin.dashboard' => Dashboard::class,
        'admin.category-list' => CategoryList::class,
        'admin.category-form' => CategoryForm::class,
        'admin.attribute-list' => AttributeList::class,
        'admin.attribute-form' => AttributeForm::class,
        'admin.selling-unit-list' => SellingUnitList::class,
        'admin.selling-unit-form' => SellingUnitForm::class,
        'admin.product-approval-list' => ProductApprovalList::class,
        'admin.product-approval-review' => ProductApprovalReview::class,
        'admin.seller-list' => SellerList::class,
        'admin.inactive-seller-list' => InactiveSellerList::class,
        'admin.seller-review' => SellerReview::class,
        'admin.seller-account-history' => SellerAccountHistory::class,
        'admin.seller-zone-form' => SellerZoneForm::class,
        'admin.seller-category-form' => SellerCategoryForm::class,
        'admin.seller-listings' => SellerListings::class,
        'admin.vendor-listings' => VendorListings::class,
        'admin.vendor-list' => VendorList::class,
        'admin.vendor-review' => VendorReview::class,
        'admin.vendor-create-form' => VendorCreateForm::class,
        'admin.seller-listing-detail' => SellerListingDetail::class,
        'admin.seller-commission-form' => SellerCommissionForm::class,
        'admin.commission-slab-list' => CommissionSlabList::class,
        'admin.commission-slab-form' => CommissionSlabForm::class,
        'admin.order-list' => OrderList::class,
        'admin.order-detail' => OrderDetail::class,
        'admin.payout-ledger' => PayoutLedger::class,
        'admin.settlement-run' => SettlementRun::class,
        'admin.payout-statement' => PayoutStatement::class,
        'admin.customer-list' => CustomerList::class,
        'admin.customer-detail' => CustomerDetail::class,
        'admin.reports-overview' => ReportsOverview::class,
        'admin.sales-report' => SalesReport::class,
        'admin.commission-report' => CommissionReport::class,
        'admin.subscription-report' => SubscriptionReport::class,
        'admin.seller-report' => SellerReport::class,
        'admin.customer-report' => CustomerReport::class,
        'admin.product-report' => ProductReport::class,
        'admin.subscription-plan-list' => SubscriptionPlanList::class,
        'admin.subscription-plan-form' => SubscriptionPlanForm::class,
        'admin.plan-coupon-list' => PlanCouponList::class,
        'admin.plan-coupon-form' => PlanCouponForm::class,
        'admin.plan-coupon-uses' => PlanCouponUses::class,
        'admin.store-coupon-form' => StoreCouponForm::class,
        'admin.seller-subscription-list' => SellerSubscriptionList::class,
        'admin.seller-subscription-review' => SellerSubscriptionReview::class,
        'admin.store-revenue-form' => StoreRevenueForm::class,
        'admin.category-sales-report' => CategorySalesReport::class,
        'admin.booking-report' => BookingReport::class,
        'admin.refund-report' => RefundReport::class,
        'admin.settlement-report' => SettlementReport::class,
        'admin.ticket-list' => TicketList::class,
        'admin.ticket-detail' => TicketDetail::class,
        'admin.booking-list' => BookingList::class,
        'admin.booking-detail' => BookingDetail::class,
        'admin.table-booking-list' => TableBookingList::class,
        'admin.table-booking-detail' => TableBookingDetail::class,
        'admin.system-settings' => SystemSettings::class,
        'admin.mail-settings-form' => MailSettingsForm::class,
        'admin.review-settings-form' => ReviewSettingsForm::class,
        'admin.review-list' => ReviewList::class,
        'admin.pincode-list' => PincodeList::class,
        'admin.gst-rate-list' => GstRateList::class,
        'admin.gst-rate-form' => GstRateForm::class,
        'admin.review-moderation' => ReviewModeration::class,
        'admin.cms-page-list' => CmsPageList::class,
        'admin.cms-page-form' => CmsPageForm::class,
        'admin.business-settings-form' => BusinessSettingsForm::class,
        'admin.seo-settings-form' => SeoSettingsForm::class,
        'admin.refund-request-list' => RefundRequestList::class,
        'admin.refund-request-review' => RefundRequestReview::class,
        'admin.home-banner-list' => HomeBannerList::class,
        'admin.home-banner-form' => HomeBannerForm::class,
        'admin.page-banner-list' => PageBannerList::class,
        'admin.page-banner-form' => PageBannerForm::class,
        'admin.place-list' => PlaceList::class,
        'admin.place-form' => PlaceForm::class,
    ];

    public function boot(): void
    {
        $this->registerRoutes();

        // One admin:: namespace across every module folder's Views directory.
        $this->loadViewsFrom($this->viewPaths(), 'admin');

        foreach (self::COMPONENTS as $alias => $component) {
            Livewire::component($alias, $component);
        }

        // Livewire action calls (/livewire/update) do not pass through the
        // route group again; this re-runs the admin gate on every one of them,
        // so a button on an admin screen cannot be pressed by a non-admin who
        // replays its snapshot.
        Livewire::addPersistentMiddleware([EnsureAdmin::class]);
    }

    /**
     * `Route::middleware('web')` is the whole point of this method, and the
     * reason the panel does not use `loadRoutesFrom()` any more: that helper
     * mounts a file with no middleware group at all, so every `/admin/*`
     * route ran without `StartSession`, `EncryptCookies` and
     * `ValidateCsrfToken`. That is not only a missing CSRF check on
     * `POST /admin/logout` — without a session the login form cannot sign
     * anybody in from a real browser either. `SellerServiceProvider` and
     * `CustomerServiceProvider` both already registered their routes this way.
     *
     * `prefix` and `name` stay inside the routes file, where they already
     * were, so no URL and no route name changes here. AdminShellSmokeTest
     * asserts the three classes are on the stack — note `actingAs()` fakes
     * the user without touching the session, so no existing panel test could
     * have caught this.
     */
    private function registerRoutes(): void
    {
        Route::middleware('web')->group(__DIR__.'/Routes/web.php');
    }

    /** @return list<string> */
    private function viewPaths(): array
    {
        $paths = glob(__DIR__.'/*/Views', GLOB_ONLYDIR);

        return $paths === false ? [] : $paths;
    }
}
