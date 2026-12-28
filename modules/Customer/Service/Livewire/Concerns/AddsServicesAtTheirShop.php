<?php

declare(strict_types=1);

namespace Modules\Customer\Service\Livewire\Concerns;

use App\Repositories\Contracts\ServiceRepositoryContract;
use Modules\Customer\Service\Support\PickedServices;

/**
 * Add and Book Now of a service on every page but its shop's own
 * (customer::service.card-buttons). One booking is always with one shop, so
 * Add opens that shop's page with the service in its list, where more can be
 * added and all are booked together (Store\Livewire\Concerns\AddsServicesFromCards).
 * A guest adds too; the booking page asks them to sign in.
 *
 * ONLY AN ITEM ID crosses this boundary. It is re-read through the public
 * lookup, and the shop is the service's own, never one the browser names.
 * The screen includes customer::shell.notify-script for the message.
 */
trait AddsServicesAtTheirShop
{
    public function addServiceAtShop(int $itemId): mixed
    {
        $shopId = app(PickedServices::class)->addAtItsShop($itemId);

        return $shopId === null
            ? $this->serviceIsGone()
            : $this->redirectRoute('customer.store', ['id' => $shopId], navigate: true);
    }

    /** This service only; what is added at its shop stays there. */
    public function bookServiceAlone(int $itemId): mixed
    {
        $picked = app(PickedServices::class);
        $shopId = $picked->shopOf($itemId);

        if ($shopId === null) {
            return $this->serviceIsGone();
        }

        $picked->openAlone($shopId, $itemId);

        return $this->redirectRoute('customer.services.show', ['id' => $itemId], navigate: true);
    }

    /**
     * Which of these services have buttons: a booking of the others cannot
     * start. One query for the whole page of cards, and none without services.
     *
     * @param  list<int>  $serviceIds
     * @return list<int>
     */
    private function bookableAmong(array $serviceIds): array
    {
        return app(ServiceRepositoryContract::class)->bookableAmong($serviceIds);
    }

    private function serviceIsGone(): null
    {
        $this->dispatch('cart-notify', message: PickedServices::GONE);

        return null;
    }
}
