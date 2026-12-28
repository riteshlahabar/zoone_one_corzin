<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire\Concerns;

use App\Enums\ItemKind;
use App\Models\Item;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Customer\Cart\Livewire\Concerns\AddsFromCards;
use Modules\Customer\Service\Livewire\Concerns\AddsServicesAtTheirShop;

/**
 * The buttons of every item card on My Wishlist and Recently Viewed, Add and
 * Buy Now, and for a service Add and Book Now; and why a card has none.
 */
trait BuysSavedItems
{
    use AddsFromCards;
    use AddsServicesAtTheirShop;

    /**
     * What the cards read, once for the page of rows. `offSale` is item id =>
     * why it cannot be bought or booked now, null when it can.
     *
     * @return array{inCart: array<int, int>, bookable: list<int>, offSale: array<int, ?string>}
     */
    private function cardData(LengthAwarePaginator $rows): array
    {
        $items = collect($rows->items())->pluck('item', 'item_id');
        $bookable = $this->bookableAmong($items->where('kind', ItemKind::Service)->pluck('id')->all());

        return [
            'inCart' => $this->cardQuantities(),
            'bookable' => $bookable,
            'offSale' => $items->map(fn (?Item $item, int $id): ?string => $item?->kind === ItemKind::Service
                ? $this->serviceOffSale($item, in_array($id, $bookable, true))
                : $item?->offSaleReason() ?? ($item?->seller?->status?->canTrade() ? null : 'Store not trading'))->all(),
        ];
    }

    /** A service has no stock to run out of: it is bookable, or it is not. */
    private function serviceOffSale(Item $service, bool $bookable): ?string
    {
        return match (true) {
            $bookable => null,
            ! $service->seller?->status?->canTrade() => 'Store not trading',
            $service->is_in_stock => $service->unavailableReason() ?? 'Not available to book',
            default => 'Not available to book',
        };
    }
}
