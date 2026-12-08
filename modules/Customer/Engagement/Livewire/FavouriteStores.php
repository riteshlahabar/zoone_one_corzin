<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Actions\Engagement\UnfavouriteStoreAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Models\FavouriteStore;
use App\Repositories\Contracts\FavouriteStoreRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Account → Favourite Stores (`zoone_one_customer_favourite_stores.html`).
 *
 * Rows from FavouriteStoreRepository::listQuery(Auth::id()). The rating on
 * each card is the live store average, read for the whole page in one query
 * through ReviewRepository::ratingsForSellers().
 *
 * Not built from the design: cover photos and logos (no image column on
 * sellers), distance (that needs the customer's location; the store directory
 * already shows it), and the store-type filter.
 */
#[Layout('customer::layouts.app')]
#[Title('Favourite Stores — ZOONE ONE')]
final class FavouriteStores extends Component
{
    use Concerns\ListsSavedRows;
    use Concerns\OwnsTheAccount;
    use WithPagination;

    public function render(): View
    {
        $config = $this->listConfig();
        $rows = $this->pagedRows($config);

        $sellerIds = collect($rows->items())
            ->map(fn (FavouriteStore $row): int => (int) $row->seller_id)
            ->all();

        return view('customer::engagement.favourite-stores', [
            'customer' => $this->customer(),
            'rows' => $rows,
            'ratings' => app(ReviewRepositoryContract::class)->ratingsForSellers($sellerIds),
            'total' => app(FavouriteStoreRepositoryContract::class)->countForCustomer($this->customerId()),
            'sorts' => $this->sortOptions($config, 'Recently added'),
        ]);
    }

    public function remove(int $sellerId): void
    {
        app(UnfavouriteStoreAction::class)->handle($this->customer(), $sellerId);

        $this->js("notify('Removed from your favourite stores.')");
    }

    protected function baseQuery(): Builder
    {
        return app(FavouriteStoreRepositoryContract::class)->listQuery($this->customerId());
    }

    protected function searchColumn(): string
    {
        return 'sellers.store_name';
    }

    protected function listConfig(): TableConfig
    {
        return TableConfig::make('Favourite stores')
            ->columns([
                Column::text('store_name', 'Store')->sortable('sellers.store_name'),
                Column::text('seller.city', 'City'),
                Column::text('seller.superCategory.name', 'Category'),
                Column::dateTime('created_at', 'Added on'),
            ])
            ->perPage($this->perPage)
            ->exportAs('favourite-stores');
    }
}
