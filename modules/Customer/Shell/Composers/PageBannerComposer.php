<?php

declare(strict_types=1);

namespace Modules\Customer\Shell\Composers;

use App\Enums\PageBannerPage;
use App\Repositories\Contracts\PageBannerRepositoryContract;
use App\Support\BannerImagePath;
use Illuminate\View\View;

/**
 * Hands each landing page its top banner from Admin → Page Banners as
 * `$pageBanner` (null: the hero keeps its own colours). The page's hero puts
 * `has-page-banner` on itself and includes `customer::shell.page-banner`.
 */
final class PageBannerComposer
{
    /** The landing page each view is. */
    public const VIEWS = [
        'customer::catalog.categories' => PageBannerPage::Categories,
        'customer::store.directory' => PageBannerPage::Stores,
        'customer::place.nearby' => PageBannerPage::NearbyPlaces,
        'customer::service.directory' => PageBannerPage::Services,
        'customer::offer.list' => PageBannerPage::Offers,
    ];

    public function __construct(private readonly PageBannerRepositoryContract $banners) {}

    public function compose(View $view): void
    {
        $banner = $this->banners->activeFor(self::VIEWS[$view->name()]);

        // A path our own upload did not write shows no banner, not a placeholder.
        $view->with('pageBanner', BannerImagePath::isSafe($banner['image_path'] ?? null) ? [
            'src' => BannerImagePath::urlOrPlaceholder($banner['image_path']),
            // Phones get a small copy: of the mobile picture, or of the desktop one.
            'mobile_src' => BannerImagePath::isSafe($banner['mobile_image_path'])
                ? BannerImagePath::smallUrl($banner['mobile_image_path']) ?? BannerImagePath::urlOrPlaceholder($banner['mobile_image_path'])
                : BannerImagePath::smallUrl($banner['image_path']),
            // The mobile picture is square; the small desktop copy keeps the desktop proportions.
            'own_mobile' => BannerImagePath::isSafe($banner['mobile_image_path']),
        ] : null);
    }
}
