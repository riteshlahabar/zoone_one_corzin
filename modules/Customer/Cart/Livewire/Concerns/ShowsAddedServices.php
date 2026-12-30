<?php

declare(strict_types=1);

namespace Modules\Customer\Cart\Livewire\Concerns;

use App\Booking\BundledService;
use App\Models\Item;
use App\Models\Seller;
use Modules\Customer\Service\Livewire\Concerns\BooksAddedServices;
use Modules\Customer\Service\Support\PickedServices;
use Modules\Customer\Service\Support\ShopPicks;

/**
 * The Services part of the cart: what the customer added at each shop, the
 * same list as the bar on that shop's page. Services are booked with a date
 * and time, so they are in no basket, total or checkout.
 *
 * ONLY IDS come from the browser, and both are looked up in the signed-in
 * customer's own list (ShopPicks); an id that is not in it changes nothing.
 *
 * Requires the host component to provide toast() and recountHeader():
 * CartPage, through EditsCartLines, does.
 */
trait ShowsAddedServices
{
    use BooksAddedServices;

    /** @var array<int, array{services: list<Item>, said: list<string>}> by shop id, each read once per request */
    private array $addedAt = [];

    /**
     * Book Now leaves this page in place, so Back can show services booked or
     * unticked since. chrome.js then sends `cart-changed` and the list is read again.
     *
     * @return array<string, string>
     */
    protected function getListeners(): array
    {
        return ['cart-changed' => '$refresh'];
    }

    public function removeService(int $shopId, int $serviceId): void
    {
        $picks = app(ShopPicks::class);
        $name = $picks->of($shopId)[$serviceId] ?? null;

        if ($name === null) {
            // Already taken out, by a second tap or on another tab.
            return;
        }

        $picks->takeOut($shopId, [$serviceId]);
        $this->recountHeader();
        $this->toast("{$name} removed from your cart.");
    }

    /** Book Now of one shop: the booking page, with its added services already ticked. */
    public function bookServices(int $shopId): mixed
    {
        return $this->bookAll($shopId, $this->readAddedAt($shopId));
    }

    /**
     * Per shop with added services, the one added to last first. What the
     * customer has to be told is on the shop's card, or in the toast when
     * nothing of that shop is left.
     *
     * @return list<array{seller: Seller, services: list<array{booked: BundledService, from: bool}>, note: string}>
     */
    private function addedServices(): array
    {
        $picked = app(PickedServices::class);
        $shops = [];
        $goneNotes = [];

        // A shop whose last service went while booking is no longer in the list, but still has its message.
        foreach (array_keys(app(ShopPicks::class)->all() + $this->addedAt) as $shopId) {
            ['services' => $services, 'said' => $said] = $this->readAddedAt($shopId);
            $note = implode(' ', $said);

            if ($note !== '') {
                $this->recountHeader();
            }

            if ($services === []) {
                $goneNotes[] = $note;

                continue;
            }

            $shops[] = [
                'seller' => $services[0]->seller,
                'services' => array_map(fn (BundledService $booked): array => [
                    'booked' => $booked,
                    'from' => $picked->startsFrom($booked->service),
                ], $picked->bundle($services)->services),
                'note' => $note,
            ];
        }

        if (array_filter($goneNotes) !== []) {
            $this->toast(implode(' ', array_filter($goneNotes)));
        }

        return $shops;
    }

    /** @return array{services: list<Item>, said: list<string>} */
    private function readAddedAt(int $shopId): array
    {
        return $this->addedAt[$shopId] ??= app(PickedServices::class)->read($shopId);
    }
}
