<?php

declare(strict_types=1);

namespace Modules\Customer\Home\Composers;

use App\Enums\HomeBannerLinkType;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Support\BannerImagePath;
use Illuminate\View\View;

/**
 * Fills the hero's three image frames from Admin → Home banners: active
 * banners in sort order (phones get the mobile image when there is one). The design has three slides with their own
 * copy, so the first three banners are used; a slot with no banner keeps the
 * neutral placeholder.
 */
final class HeroBannerComposer
{
    public const SLOTS = 3;

    public function __construct(private readonly HomeBannerRepositoryContract $banners) {}

    public function compose(View $view): void
    {
        $banners = array_slice($this->banners->forHome(), 0, self::SLOTS);
        $slots = [];

        for ($i = 0; $i < self::SLOTS; $i++) {
            $slots[] = isset($banners[$i]) ? [...$this->slot($banners[$i]), 'first' => $i === 0] : null;
        }

        $view->with('heroBanners', $slots);
    }

    /**
     * @param  array<string, mixed>  $banner
     * @return array{src: string, small_src: ?string, mobile_src: ?string, href: ?string, external: bool}
     */
    private function slot(array $banner): array
    {
        $href = match (HomeBannerLinkType::tryFrom((string) $banner['link_type'])) {
            HomeBannerLinkType::Store => route('customer.store', ['id' => $banner['link_target_id']]),
            HomeBannerLinkType::Offer => route('customer.offer', ['id' => $banner['link_target_id']]),
            HomeBannerLinkType::Category => $banner['category_slug'] ? route('customer.catalog', ['category' => $banner['category_slug']]) : null,
            HomeBannerLinkType::Url => $banner['link_url'] ?: null,
            default => null,
        };

        $mobile = $banner['mobile_image_path'] ?? null;
        $small = BannerImagePath::smallUrl($banner['image_path']);

        return [
            'src' => BannerImagePath::urlOrPlaceholder((string) $banner['image_path']),
            'small_src' => $small,
            // A phone never needs the wide desktop file when there is a copy of either.
            'mobile_src' => BannerImagePath::isSafe($mobile)
                ? BannerImagePath::smallUrl($mobile) ?? BannerImagePath::urlOrPlaceholder($mobile)
                : $small,
            'href' => $href,
            'external' => $href !== null && preg_match('#^https?://#i', $href) === 1 && ! str_starts_with($href, url('/')),
        ];
    }
}
