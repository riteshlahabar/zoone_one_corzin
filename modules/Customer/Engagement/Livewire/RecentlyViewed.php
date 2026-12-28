<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Actions\Engagement\ClearRecentlyViewedAction;
use App\Actions\Engagement\RemoveFromWishlistAction;
use App\Actions\Engagement\SaveToWishlistAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Models\RecentlyViewedItem;
use App\Repositories\Contracts\RecentlyViewedRepositoryContract;
use App\Repositories\Contracts\WishlistRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Engagement\Support\SavableItems;

/**
 * Account → Recently Viewed (`zoone_one_customer_recently_viewed.html`).
 *
 * The item page records a view for a signed-in customer through
 * RecordItemViewAction; this screen lists them, newest first, from
 * RecentlyViewedRepository::listQuery(Auth::id()).
 *
 * The heart saves to the wishlist through the same Actions as the item page,
 * and the item is re-loaded through SavableItems before it is saved.
 * Add, Buy Now and a service's Add and Book Now are those of every card.
 */
#[Layout('customer::layouts.app')]
#[Title('Recently Viewed')]
final class RecentlyViewed extends Component
{
    use Concerns\BuysSavedItems;
    use Concerns\ListsSavedRows;
    use Concerns\OwnsTheAccount;
    use WithPagination;

    public function render(): View
    {
        $config = $this->listConfig();
        $rows = $this->pagedRows($config);

        $itemIds = collect($rows->items())
            ->map(fn (RecentlyViewedItem $row): int => (int) $row->item_id)
            ->all();

        return view('customer::engagement.recently-viewed', [
            'customer' => $this->customer(),
            'rows' => $rows,
            ...$this->cardData($rows),
            'saved' => app(WishlistRepositoryContract::class)->savedAmong($this->customerId(), $itemIds),
            'total' => app(RecentlyViewedRepositoryContract::class)->countForCustomer($this->customerId()),
            'sorts' => $this->sortOptions($config, 'Recently viewed'),
        ]);
    }

    public function toggleSave(int $itemId): void
    {
        $customer = $this->customer();

        if (app(WishlistRepositoryContract::class)->has($this->customerId(), $itemId)) {
            app(RemoveFromWishlistAction::class)->handle($customer, $itemId);
            $this->js("notify('Removed from your wishlist.')");

            return;
        }

        $item = app(SavableItems::class)->find($itemId);

        if ($item === null) {
            $this->js("notify('That item is not available any more.')");

            return;
        }

        app(SaveToWishlistAction::class)->handle($customer, $item);
        $this->js("notify('Saved to your wishlist.')");
    }

    public function clearHistory(): void
    {
        app(ClearRecentlyViewedAction::class)->handle($this->customer());
        $this->resetPage();

        $this->js("notify('Your viewing history was cleared.')");
    }

    protected function signInReturnUrl(): string
    {
        return route('customer.account.recently-viewed');
    }

    protected function baseQuery(): Builder
    {
        return app(RecentlyViewedRepositoryContract::class)->listQuery($this->customerId());
    }

    protected function searchColumn(): string
    {
        return 'items.name';
    }

    protected function listConfig(): TableConfig
    {
        return TableConfig::make('Recently viewed')
            ->columns([
                Column::text('item_name', 'Item')->sortable('items.name'),
                Column::text('item.seller.store_name', 'Store'),
                Column::money('item_price_paise', 'Price')->sortable('items.selling_price'),
                Column::dateTime('viewed_at', 'Viewed'),
            ])
            ->perPage($this->perPage)
            ->exportAs('recently-viewed');
    }
}
