<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Repositories\Contracts\TableBookingSlotRepositoryContract;
use App\Support\IstDate;
use App\Support\SellerItemKinds;

/**
 * Whether customers may book a table at a store: a Food store that switched it
 * on and has at least one active table and one slot switched on from today.
 * openStore() adds that the store is publicly listed, which already means
 * that it may trade.
 */
final class TableBookingDoor
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly DiningTableRepositoryContract $tables,
        private readonly TableBookingSetupRepositoryContract $setup,
        private readonly TableBookingSlotRepositoryContract $slots,
    ) {}

    public function openStore(int $sellerId): ?Seller
    {
        $store = $this->sellers->findPubliclyListed($sellerId);

        return $store !== null && $this->isOpenAt($store) ? $store : null;
    }

    public function isOpenAt(Seller $store): bool
    {
        return SellerItemKinds::type($store) === BusinessType::Food && $this->missing((int) $store->id) === [];
    }

    /** @return list<string> what the seller still has to do before customers see it */
    public function missing(int $sellerId): array
    {
        return array_values(array_filter([
            $this->setup->settings($sellerId)->enabled ? null : 'Switch table booking on.',
            $this->tables->activeForSeller($sellerId)->isEmpty() ? 'Add at least one active table.' : null,
            $this->slots->hasActiveFrom($sellerId, IstDate::today()->format('Y-m-d')) ? null : 'Create the time slots in which you take bookings.',
        ]));
    }
}
