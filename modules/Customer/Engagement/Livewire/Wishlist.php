<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Actions\Engagement\RemoveFromWishlistAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Repositories\Contracts\WishlistRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Account → My Wishlist (`zoone_one_customer_wishlist.html`).
 *
 * Rows come from WishlistRepository::listQuery(Auth::id()), so another
 * customer's saves are never in the query. Remove takes an item id and the
 * Action scopes the delete to this account.
 *
 * Not built from the design: the category filter (a seller's own category
 * tree is not a customer-facing taxonomy here), the strike-through MRP and
 * "% off" (no MRP column), and the tag ribbons. The cards have the buttons of
 * every product card, and Remove, which the heart does too.
 */
#[Layout('customer::layouts.app')]
#[Title('My Wishlist')]
final class Wishlist extends Component
{
    use Concerns\BuysSavedItems;
    use Concerns\ListsSavedRows;
    use Concerns\OwnsTheAccount;
    use WithPagination;

    public function render(): View
    {
        $config = $this->listConfig();
        $rows = $this->pagedRows($config);

        return view('customer::engagement.wishlist', [
            'customer' => $this->customer(),
            'rows' => $rows,
            ...$this->cardData($rows),
            'total' => app(WishlistRepositoryContract::class)->countForCustomer($this->customerId()),
            'sorts' => $this->sortOptions($config, 'Recently added'),
        ]);
    }

    public function remove(int $itemId): void
    {
        app(RemoveFromWishlistAction::class)->handle($this->customer(), $itemId);

        $this->js("notify('Removed from your wishlist.')");
    }

    protected function signInReturnUrl(): string
    {
        return route('customer.account.wishlist');
    }

    protected function baseQuery(): Builder
    {
        return app(WishlistRepositoryContract::class)->listQuery($this->customerId());
    }

    protected function searchColumn(): string
    {
        return 'items.name';
    }

    protected function listConfig(): TableConfig
    {
        return TableConfig::make('My wishlist')
            ->columns([
                Column::text('item_name', 'Item')->sortable('items.name'),
                Column::text('item.seller.store_name', 'Store'),
                Column::money('item_price_paise', 'Price')->sortable('items.selling_price'),
                Column::dateTime('created_at', 'Saved on'),
            ])
            ->perPage($this->perPage)
            ->exportAs('my-wishlist');
    }
}
