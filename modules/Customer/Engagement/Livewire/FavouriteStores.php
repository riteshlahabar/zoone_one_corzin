<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Livewire;

use App\Actions\Engagement\UnfavouritePlaceAction;
use App\Actions\Engagement\UnfavouriteStoreAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\TableConfig;
use App\Models\FavouriteStore;
use App\Repositories\Contracts\FavouriteStoreRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Account → Favourite Stores (`zoone_one_customer_favourite_stores.html`).
 *
 * Rows from FavouriteStoreRepository::listQuery(Auth::id()). The rating on
 * each card is the live store average, read for the whole page in one query
 * through ReviewRepository::ratingsForSellers(). A row may also be a petrol pump
 * or trader the admin added as a nearby place.
 *
 * Not built from the design: cover photos and logos (no image column on
 * sellers), distance (that needs the customer's location; the store directory
 * already shows it), and the store-type filter.
 */
#[Layout('customer::layouts.app')]
#[Title('Favourite Stores')]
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
            ->whereNotNull('seller_id')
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

    public function removePlace(int $placeId): void
    {
        app(UnfavouritePlaceAction::class)->handle($this->customer(), $placeId);

        $this->js("notify('Removed from your favourite stores.')");
    }

    protected function baseQuery(): Builder
    {
        return app(FavouriteStoreRepositoryContract::class)->listQuery($this->customerId());
    }

    protected function searchColumn(): Expression
    {
        return DB::raw(FavouriteStoreRepositoryContract::NAME);
    }

    protected function listConfig(): TableConfig
    {
        return TableConfig::make('Favourite stores')
            ->columns([
                Column::text('store_name', 'Store')->sortable(),
                Column::text('target.city', 'City'),
                Column::text('target.category.name', 'Category'),
                Column::dateTime('created_at', 'Added on'),
            ])
            ->perPage($this->perPage)
            ->exportAs('favourite-stores');
    }
}
