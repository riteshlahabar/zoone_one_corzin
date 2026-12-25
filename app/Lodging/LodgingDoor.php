<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use App\Repositories\Contracts\LodgingSettingRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\SellerItemKinds;

/**
 * Whether customers may book at a store: a Lodging store that saved its
 * settings and has at least one active room type. openStore() adds that the
 * store is publicly listed, which already means that it may trade.
 */
final class LodgingDoor
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly LodgingSettingRepositoryContract $settings,
        private readonly LodgingRoomTypeRepositoryContract $types,
    ) {}

    public function openStore(int $sellerId): ?Seller
    {
        $store = $this->sellers->findPubliclyListed($sellerId);

        return $store !== null && $this->isOpenAt($store) ? $store : null;
    }

    public function isOpenAt(Seller $store): bool
    {
        return SellerItemKinds::type($store) === BusinessType::Lodging && $this->missing((int) $store->id) === [];
    }

    /** @return list<string> what the seller still has to do before customers can book */
    public function missing(int $sellerId): array
    {
        return array_values(array_filter([
            $this->settings->forSeller($sellerId) === null ? 'Save your check-in time, check-out time and cancel window.' : null,
            $this->types->activeForSeller($sellerId)->isEmpty() ? 'Add at least one active room type.' : null,
        ]));
    }
}
