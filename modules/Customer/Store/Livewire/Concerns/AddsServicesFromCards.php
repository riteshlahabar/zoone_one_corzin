<?php

declare(strict_types=1);

namespace Modules\Customer\Store\Livewire\Concerns;

use App\Booking\ServiceBundle;
use App\Models\Item;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Modules\Customer\Service\Livewire\Concerns\BooksAddedServices;
use Modules\Customer\Service\Support\PickedServices;
use Modules\Customer\Service\Support\ShopPicks;

/**
 * Add and Book Now on the service cards of /stores/{id}, and the bar that
 * books everything added in one visit; a customer has the same list on /cart.
 * A guest adds too; the booking page asks them to sign in.
 *
 * ONLY AN ITEM ID crosses this boundary: it is re-read through the public
 * lookup of this shop's services, and names, times and prices are the server's.
 *
 * Requires the host to provide $storeId, notice() and recountHeader():
 * StoreProfile, through AddsFromCards, does.
 */
trait AddsServicesFromCards
{
    use BooksAddedServices;

    /** @var ?array{services: list<Item>, said: list<string>} read once per request */
    private ?array $added = null;

    /** Pressed twice, it stays added: taking it out is dropService(). */
    public function addService(int $itemId): void
    {
        $this->added = app(PickedServices::class)->read($this->storeId, $itemId);
        $this->recountHeader();
    }

    public function dropService(int $itemId): void
    {
        app(ShopPicks::class)->takeOut($this->storeId, [$itemId]);
        $this->recountHeader();
    }

    /** Book Now on a card: this service only, whatever else is added. */
    public function bookOnly(int $itemId): mixed
    {
        $service = app(ServiceRepositoryContract::class)->findInShop($this->storeId, [$itemId])->get($itemId);

        if ($service === null) {
            $this->notice(PickedServices::GONE);

            return null;
        }

        app(PickedServices::class)->openAlone($this->storeId, (int) $service->id);

        return $this->redirect($service->publicUrl(), navigate: true);
    }

    /** Book Now in the bar: the booking page, with everything added already ticked. */
    public function bookAdded(): mixed
    {
        return $this->bookAll($this->storeId, $this->readAdded());
    }

    /**
     * What the cards and the bar show, or null when nothing is added. What
     * the customer has to be told is in the bar, or in the toast without one.
     *
     * @return ?array{ids: list<int>, bundle: ServiceBundle, from: bool, note: string}
     */
    private function addedServices(): ?array
    {
        ['services' => $services, 'said' => $said] = $this->readAdded();
        $note = implode(' ', $said);

        if ($note !== '') {
            // What was taken out has left the icon's number too.
            $this->recountHeader();
        }

        if ($services === []) {
            if ($note !== '') {
                $this->notice($note);
            }

            return null;
        }

        return [
            'ids' => array_map(fn (Item $service): int => (int) $service->id, $services),
            'bundle' => app(PickedServices::class)->bundle($services),
            'from' => collect($services)->contains(app(PickedServices::class)->startsFrom(...)),
            'note' => $note,
        ];
    }

    /** @return array{services: list<Item>, said: list<string>} */
    private function readAdded(): array
    {
        if ($this->added === null) {
            $this->added = app(PickedServices::class)->read($this->storeId);
            // Add was pressed on another page, and this one opened to show it.
            array_unshift($this->added['said'], ...app(ShopPicks::class)->takeNote($this->storeId));
        }

        return $this->added;
    }
}
