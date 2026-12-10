<?php

declare(strict_types=1);

namespace Modules\Customer\Home\Composers;

use App\Enums\HomeBannerLinkType;
use App\Repositories\Contracts\HomeBannerRepositoryContract;
use App\Support\IstDate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Fills the hero's three image frames from Admin → Home banners: active,
 * in-date banners in sort order. The design has three slides with their own
 * copy, so the first three banners are used; a slot with no banner keeps the
 * neutral placeholder.
 */
final class HeroBannerComposer
{
    public const SLOTS = 3;

    public function __construct(private readonly HomeBannerRepositoryContract $banners) {}

    public function compose(View $view): void
    {
        $banners = array_slice($this->banners->forHome(IstDate::now()), 0, self::SLOTS);
        $slots = [];

        for ($i = 0; $i < self::SLOTS; $i++) {
            $slots[] = isset($banners[$i]) ? $this->slot($banners[$i]) : null;
        }

        $view->with('heroBanners', $slots);
    }

    /**
     * @param  array<string, mixed>  $banner
     * @return array{src: string, alt: ?string, href: ?string, external: bool}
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

        return [
            'src' => Storage::disk('public')->url((string) $banner['image_path']),
            'alt' => $banner['title'] ?: null,
            'href' => $href,
            'external' => $href !== null && preg_match('#^https?://#i', $href) === 1 && ! str_starts_with($href, url('/')),
        ];
    }
}
