<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Contracts\AccountSessionRepositoryContract;
use App\Repositories\Contracts\AddressRepositoryContract;
use App\Repositories\Contracts\BannerLinkTargetRepositoryContract;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\BusinessSettingRepositoryContract;
use App\Repositories\Contracts\CartRepositoryContract;
use App\Repositories\Contracts\CartServiceRepositoryContract;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\CmsPageRepositoryContract;
use App\Repositories\Contracts\CommissionLedgerRepositoryContract;
use App\Repositories\Contracts\CommissionRepositoryContract;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Repositories\Contracts\CustomerRepositoryContract;
use App\Repositories\Contracts\CustomerReturnRepositoryContract;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Repositories\Contracts\EmailOtpRepositoryContract;
use App\Repositories\Contracts\EnquiryRepositoryContract;
use App\Repositories\Contracts\FavouriteStoreRepositoryContract;
use App\Repositories\Contracts\GstRateRepositoryContract;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\ItemVariantRepositoryContract;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use App\Repositories\Contracts\LodgingSettingRepositoryContract;
use App\Repositories\Contracts\LodgingWalkInRepositoryContract;
use App\Repositories\Contracts\MailSettingRepositoryContract;
use App\Repositories\Contracts\MarketplaceReportRepositoryContract;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\OfferRepositoryContract;
use App\Repositories\Contracts\OpenReviewRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use App\Repositories\Contracts\PageBannerRepositoryContract;
use App\Repositories\Contracts\PaymentRepositoryContract;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Repositories\Contracts\PopularItemRepositoryContract;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Repositories\Contracts\ProviderSlotRepositoryContract;
use App\Repositories\Contracts\PumpDetailRepositoryContract;
use App\Repositories\Contracts\PumpStationRepositoryContract;
use App\Repositories\Contracts\RecentlyViewedRepositoryContract;
use App\Repositories\Contracts\RefundRequestRepositoryContract;
use App\Repositories\Contracts\ReportRepositoryContract;
use App\Repositories\Contracts\ReviewPromptRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use App\Repositories\Contracts\ReviewSettingRepositoryContract;
use App\Repositories\Contracts\SellerAccountEventRepositoryContract;
use App\Repositories\Contracts\SellerActivityRepositoryContract;
use App\Repositories\Contracts\SellerBankAccountRepositoryContract;
use App\Repositories\Contracts\SellerBookingRuleRepositoryContract;
use App\Repositories\Contracts\SellerCoverageRepositoryContract;
use App\Repositories\Contracts\SellerDocumentRepositoryContract;
use App\Repositories\Contracts\SellerHolidayRepositoryContract;
use App\Repositories\Contracts\SellerLedgerRepositoryContract;
use App\Repositories\Contracts\SellerPasswordResetRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\SellerStaffRepositoryContract;
use App\Repositories\Contracts\SellingUnitRepositoryContract;
use App\Repositories\Contracts\SeoSettingRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Repositories\Contracts\ServiceWalkInRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Repositories\Contracts\StockRowRepositoryContract;
use App\Repositories\Contracts\StoredPictureRepositoryContract;
use App\Repositories\Contracts\StorefrontSearchRepositoryContract;
use App\Repositories\Contracts\StorePublishRepositoryContract;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use App\Repositories\Contracts\SubscriptionReportRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Repositories\Contracts\TableBookingSlotRepositoryContract;
use App\Repositories\Contracts\TableFoodMenuRepositoryContract;
use App\Repositories\Contracts\TableWalkInRepositoryContract;
use App\Repositories\Contracts\TopRatedStoreRepositoryContract;
use App\Repositories\Contracts\TraderDetailRepositoryContract;
use App\Repositories\Contracts\TraderListRepositoryContract;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Repositories\Contracts\UploadPathRepositoryContract;
use App\Repositories\Contracts\WishlistRepositoryContract;
use App\Repositories\Contracts\WithdrawalRepositoryContract;
use Illuminate\Support\ServiceProvider;

/**
 * Binds every repository interface to its implementation. Nothing outside this
 * file may name a concrete repository class.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    private array $repositories = [
        AccountSessionRepositoryContract::class => AccountSessionRepository::class,
        AddressRepositoryContract::class => AddressRepository::class,
        BookingRepositoryContract::class => BookingRepository::class,
        BusinessSettingRepositoryContract::class => BusinessSettingRepository::class,
        CartRepositoryContract::class => CartRepository::class,
        CartServiceRepositoryContract::class => CartServiceRepository::class,
        CmsPageRepositoryContract::class => CmsPageRepository::class,
        DashboardRepositoryContract::class => DashboardRepository::class,
        CatalogRepositoryContract::class => CatalogRepository::class,
        CommissionLedgerRepositoryContract::class => CommissionLedgerRepository::class,
        CommissionRepositoryContract::class => CommissionRepository::class,
        CouponRepositoryContract::class => CouponRepository::class,
        CustomerRepositoryContract::class => CustomerRepository::class,
        CustomerReturnRepositoryContract::class => CustomerReturnRepository::class,
        DiningTableRepositoryContract::class => DiningTableRepository::class,
        EmailOtpRepositoryContract::class => EmailOtpRepository::class,
        EnquiryRepositoryContract::class => EnquiryRepository::class,
        FavouriteStoreRepositoryContract::class => FavouriteStoreRepository::class,
        ItemRepositoryContract::class => ItemRepository::class,
        ItemVariantRepositoryContract::class => ItemVariantRepository::class,
        LodgingBookingRepositoryContract::class => LodgingBookingRepository::class,
        LodgingRoomRepositoryContract::class => LodgingRoomRepository::class,
        LodgingRoomTypeRepositoryContract::class => LodgingRoomTypeRepository::class,
        LodgingSettingRepositoryContract::class => LodgingSettingRepository::class,
        LodgingWalkInRepositoryContract::class => LodgingWalkInRepository::class,
        MailSettingRepositoryContract::class => MailSettingRepository::class,
        GstRateRepositoryContract::class => GstRateRepository::class,
        ReviewSettingRepositoryContract::class => ReviewSettingRepository::class,
        SeoSettingRepositoryContract::class => SeoSettingRepository::class,
        TableBookingRepositoryContract::class => TableBookingRepository::class,
        TableBookingSetupRepositoryContract::class => TableBookingSetupRepository::class,
        TableBookingSlotRepositoryContract::class => TableBookingSlotRepository::class,
        TableFoodMenuRepositoryContract::class => TableFoodMenuRepository::class,
        TableWalkInRepositoryContract::class => TableWalkInRepository::class,
        TopRatedStoreRepositoryContract::class => TopRatedStoreRepository::class,
        MarketplaceReportRepositoryContract::class => MarketplaceReportRepository::class,
        NearbyPlaceRepositoryContract::class => NearbyPlaceRepository::class,
        OfferRepositoryContract::class => OfferRepository::class,
        OrderRepositoryContract::class => OrderRepository::class,
        PaymentRepositoryContract::class => PaymentRepository::class,
        PayoutRepositoryContract::class => PayoutRepository::class,
        PincodeRepositoryContract::class => PincodeRepository::class,
        PopularItemRepositoryContract::class => PopularItemRepository::class,
        PlaceRepositoryContract::class => PlaceRepository::class,
        PumpDetailRepositoryContract::class => PumpDetailRepository::class,
        PumpStationRepositoryContract::class => PumpStationRepository::class,
        ProductApprovalRepositoryContract::class => ProductApprovalRepository::class,
        ProviderSlotRepositoryContract::class => ProviderSlotRepository::class,
        RecentlyViewedRepositoryContract::class => RecentlyViewedRepository::class,
        RefundRequestRepositoryContract::class => RefundRequestRepository::class,
        ReportRepositoryContract::class => ReportRepository::class,
        ReviewPromptRepositoryContract::class => ReviewPromptRepository::class,
        ReviewRepositoryContract::class => ReviewRepository::class,
        OpenReviewRepositoryContract::class => OpenReviewRepository::class,
        SellerActivityRepositoryContract::class => SellerActivityRepository::class,
        SellerCoverageRepositoryContract::class => SellerCoverageRepository::class,
        SellerBookingRuleRepositoryContract::class => SellerBookingRuleRepository::class,
        SellerHolidayRepositoryContract::class => SellerHolidayRepository::class,
        SellerPasswordResetRepositoryContract::class => SellerPasswordResetRepository::class,
        SellerStaffRepositoryContract::class => SellerStaffRepository::class,
        SellerRepositoryContract::class => SellerRepository::class,
        SellingUnitRepositoryContract::class => SellingUnitRepository::class,
        ServiceRepositoryContract::class => ServiceRepository::class,
        ServiceWalkInRepositoryContract::class => ServiceWalkInRepository::class,
        ServingStoreRepositoryContract::class => ServingStoreRepository::class,
        StorefrontSearchRepositoryContract::class => StorefrontSearchRepository::class,
        StorePublishRepositoryContract::class => StorePublishRepository::class,
        SubscriptionRepositoryContract::class => SubscriptionRepository::class,
        SubscriptionCouponRepositoryContract::class => SubscriptionCouponRepository::class,
        SubscriptionReportRepositoryContract::class => SubscriptionReportRepository::class,
        TraderDetailRepositoryContract::class => TraderDetailRepository::class,
        TraderListRepositoryContract::class => TraderListRepository::class,
        TraderProductRepositoryContract::class => TraderProductRepository::class,
        WishlistRepositoryContract::class => WishlistRepository::class,
        SellerLedgerRepositoryContract::class => SellerLedgerRepository::class,
        WithdrawalRepositoryContract::class => WithdrawalRepository::class,
        SellerBankAccountRepositoryContract::class => SellerBankAccountRepository::class,
        SellerAccountEventRepositoryContract::class => SellerAccountEventRepository::class,
        SellerDocumentRepositoryContract::class => SellerDocumentRepository::class,
        HomeBannerRepositoryContract::class => HomeBannerRepository::class,
        BannerLinkTargetRepositoryContract::class => BannerLinkTargetRepository::class,
        PageBannerRepositoryContract::class => PageBannerRepository::class,
        UploadPathRepositoryContract::class => UploadPathRepository::class,
        StockRowRepositoryContract::class => StockRowRepository::class,
        StoredPictureRepositoryContract::class => StoredPictureRepository::class,
    ];

    /** Repositories that remember what one page read: a new one each time, so a memo never outlives its page. */
    private const PER_USE = [StorefrontSearchRepositoryContract::class];

    public function register(): void
    {
        foreach ($this->repositories as $contract => $implementation) {
            in_array($contract, self::PER_USE, true)
                ? $this->app->bind($contract, $implementation)
                : $this->app->singleton($contract, $implementation);
        }
    }

    /** @return list<class-string> */
    public function provides(): array
    {
        return array_keys($this->repositories);
    }
}
