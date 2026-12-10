<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\HomeBannerLinkType;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Seller;
use App\Repositories\Contracts\BannerLinkTargetRepositoryContract;
use App\Support\IstDate;

/**
 * Stores are approved sellers, categories are active categories, offers are
 * active, unblocked coupons that have not ended. Memoised per type, so the
 * admin list's link column costs one query per type, not one per row.
 */
final class BannerLinkTargetRepository implements BannerLinkTargetRepositoryContract
{
    /** @var array<string, array<int, string>> */
    private array $memo = [];

    public function options(HomeBannerLinkType $type): array
    {
        return $this->memo[$type->value] ??= match ($type) {
            HomeBannerLinkType::Store => $this->stores(),
            HomeBannerLinkType::Category => $this->categories(),
            HomeBannerLinkType::Offer => $this->offers(),
            default => [],
        };
    }

    public function label(HomeBannerLinkType $type, int $id): ?string
    {
        return $this->options($type)[$id] ?? null;
    }

    /** @return array<int, string> */
    private function stores(): array
    {
        return Seller::query()->approved()->orderBy('store_name')->pluck('store_name', 'id')->all();
    }

    /** @return array<int, string> */
    private function categories(): array
    {
        return Category::query()
            ->active()
            ->with('superCategory:id,name')
            ->orderBy('super_category_id')->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name', 'super_category_id'])
            ->mapWithKeys(fn (Category $c): array => [$c->id => trim(($c->superCategory?->name ?? '').' › '.$c->name, ' ›')])
            ->all();
    }

    /** @return array<int, string> */
    private function offers(): array
    {
        return Coupon::query()
            ->where('is_active', true)
            ->whereNull('blocked_at')
            ->where('ends_at', '>', IstDate::now()->format('Y-m-d H:i:s'))
            ->with('seller:id,store_name')
            ->orderBy('ends_at')
            ->get(['id', 'seller_id', 'code', 'title'])
            ->mapWithKeys(fn (Coupon $c): array => [$c->id => ($c->seller?->store_name ?? 'Store').' — '.$c->code.' ('.$c->title.')'])
            ->all();
    }
}
