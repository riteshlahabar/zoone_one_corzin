<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire;

use App\Enums\ItemKind;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\CustomerLocation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Customer\Cart\Livewire\Concerns\AddsFromCards;
use Modules\Customer\Service\Livewire\Concerns\AddsServicesAtTheirShop;

/**
 * "More from {store}" and "You may also like" under the item page, /i/{id}.
 *
 * A component of its own because its cards have buttons: their Add and Buy
 * Now have nothing to do with the page's own, which carry its quantity and
 * chosen option, and a tap here draws only these cards again.
 */
final class RelatedItems extends Component
{
    use AddsFromCards;
    use AddsServicesAtTheirShop;

    /** How many cards each strip has. */
    private const CARDS = 4;

    #[Locked]
    public int $itemId;

    /** The page's item, as the page read it; read again on a later request. */
    private ?Item $item = null;

    public function mount(Item $item): void
    {
        $this->item = $item;
        $this->itemId = (int) $item->id;
    }

    public function render(): View
    {
        $this->item ??= app(ItemRepositoryContract::class)->findForItemPage($this->itemId);
        $fromStore = $this->item === null ? new Collection : $this->moreFromStore($this->item);
        $related = $this->item === null ? new Collection : $this->related($this->item)->except($fromStore->modelKeys());
        $services = $fromStore->concat($related)->where('kind', ItemKind::Service);

        return view('customer::catalog.related-items', [
            'item' => $this->item,
            'fromStore' => $fromStore,
            'related' => $related,
            'inCart' => $this->cardQuantities(),
            'bookable' => $this->bookableAmong($services->pluck('id')->all()),
        ]);
    }

    /** Where a guest who pressed Add comes back to after signing in. */
    protected function signInReturnUrl(): string
    {
        return route('customer.item', ['id' => $this->itemId]);
    }

    /**
     * Other items the same store has on sale now, on the same public filter
     * as the store's own shelf, so no card here can 404.
     *
     * @return Collection<int, Item>
     */
    private function moreFromStore(Item $item): Collection
    {
        return app(ItemRepositoryContract::class)
            ->publicShelfForSeller((int) $item->seller_id)
            ->limit(self::CARDS + 1)
            ->get()
            ->except([$item->id])
            ->take(self::CARDS);
    }

    /** @return Collection<int, Item> */
    private function related(Item $item): Collection
    {
        return app(ItemRepositoryContract::class)
            ->relatedPubliclyListed($item, self::CARDS, app(CustomerLocation::class)->pincode());
    }
}
